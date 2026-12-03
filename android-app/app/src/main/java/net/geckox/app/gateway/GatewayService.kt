package net.geckox.app.gateway

import android.Manifest
import android.app.AlarmManager
import android.app.Notification
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.content.pm.ServiceInfo
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import android.os.BatteryManager
import android.os.Build
import android.os.IBinder
import android.os.PowerManager
import android.os.SystemClock
import androidx.core.app.NotificationCompat
import androidx.core.app.ServiceCompat
import androidx.core.content.ContextCompat
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.cancel
import kotlinx.coroutines.channels.Channel
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.combine
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock
import kotlinx.coroutines.withTimeoutOrNull
import net.geckox.app.BuildConfig
import net.geckox.app.GxApp
import net.geckox.app.R
import net.geckox.app.data.ApiException
import net.geckox.app.data.Pairing
import net.geckox.app.data.SimLink
import net.geckox.app.data.Site
import net.geckox.app.data.SmsApi
import net.geckox.app.data.Store
import net.geckox.app.data.tr
import net.geckox.app.ui.MainActivity
import org.json.JSONObject

/**
 * The SMS gateway: one loop per (website, SIM). Each SIM is its own sender on the website with its own daily limit, so
 * when one SIM is full the website gives the queue to the others.
 *
 * Battery and heat: the phone is not kept awake. Each check holds a short wake lock and then sleeps; quiet queues are
 * checked less and less often (up to 3 minutes on battery). An inexact alarm wakes the next check in Doze. Only while
 * charging (and if allowed in settings) does it stay awake for instant sending. Sending pauses when the battery is hot
 * or low; heartbeats keep going so the website knows why.
 */
class GatewayService : Service() {
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.Default)
    private val loops = mutableMapOf<String, Job>()
    private val wakeups = mutableMapOf<String, Channel<Unit>>()
    private val sendLock = Mutex()
    private var steadyLock: PowerManager.WakeLock? = null
    private var lastNotification = ""
    @Volatile private var hotPause = false

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onCreate() {
        super.onCreate()
        Store.init(this)
        startInForeground()
        running = this
        scope.launch {
            Store.sites.combine(Store.prefs) { sites, prefs -> sites to prefs }.collect { (sites, prefs) ->
                reconcile(sites.flatMap { s -> s.sims.map { s.id + "|" + it.id } }.toSet(), prefs.gatewayOn)
                updateNotification()
            }
        }
        scope.launch {
            while (isActive) {
                Attention.check(this@GatewayService)
                delay(15 * 60_000L)
            }
        }
        scope.launch {
            // Re-checks the charger once a minute: steady wake lock only while charging.
            while (isActive) {
                updateSteadyLock()
                delay(60_000L)
            }
        }
    }

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        startInForeground()
        pokeAll()
        return START_STICKY
    }

    override fun onDestroy() {
        running = null
        scope.cancel()
        steadyLock?.let { if (it.isHeld) it.release() }
        super.onDestroy()
    }

    private fun startInForeground() {
        val type = if (Build.VERSION.SDK_INT >= 34) ServiceInfo.FOREGROUND_SERVICE_TYPE_SPECIAL_USE else 0
        ServiceCompat.startForeground(this, NOTIFICATION_ID, notification(), type)
    }

    private fun reconcile(keys: Set<String>, on: Boolean) = synchronized(loops) {
        val want = if (on) keys else emptySet()
        (loops.keys - want).forEach { loops.remove(it)?.cancel(); wakeups.remove(it) }
        (want - loops.keys).forEach { key ->
            wakeups[key] = Channel(Channel.CONFLATED)
            loops[key] = scope.launch { loop(key.substringBefore('|'), key.substringAfter('|')) }
        }
        if (want.isEmpty() && Store.sites.value.none { it.hasAdmin }) stopSelf()
    }

    fun pokeAll() = synchronized(loops) { wakeups.values.forEach { it.trySend(Unit) } }

    // ------------------------------------------------------------------ power

    private data class Power(val level: Int, val charging: Boolean, val tempC: Float)

    private fun power(): Power {
        val i = registerReceiver(null, IntentFilter(Intent.ACTION_BATTERY_CHANGED))
        val level = i?.let { val l = it.getIntExtra(BatteryManager.EXTRA_LEVEL, -1); val s = it.getIntExtra(BatteryManager.EXTRA_SCALE, 100); if (l < 0) 100 else l * 100 / maxOf(1, s) } ?: 100
        val plugged = (i?.getIntExtra(BatteryManager.EXTRA_PLUGGED, 0) ?: 0) != 0
        val temp = (i?.getIntExtra(BatteryManager.EXTRA_TEMPERATURE, 0) ?: 0) / 10f
        return Power(level, plugged, temp)
    }

    /** Why sending should wait right now, or null. Hysteresis on heat so it does not flip every check. */
    private fun holdReason(p: Power): String? {
        hotPause = if (hotPause) p.tempC >= HOT_RESUME else p.tempC >= HOT_STOP
        return when {
            hotPause -> tr("ফোন গরম (${p.tempC.toInt()}°C) — ঠান্ডা হলে আবার পাঠাবে", "Phone is hot (${p.tempC.toInt()}°C), resumes when it cools")
            !p.charging && p.level <= LOW_BATTERY -> tr("চার্জ কম (${p.level}%) — চার্জে দিলে পাঠাবে", "Battery low (${p.level}%), resumes on charge")
            else -> null
        }
    }

    private fun updateSteadyLock() {
        val want = Store.prefs.value.fastWhenCharging && Store.prefs.value.gatewayOn && power().charging &&
            Store.sites.value.any { it.hasSms }
        val pm = getSystemService(Context.POWER_SERVICE) as PowerManager
        if (want) {
            val l = steadyLock ?: pm.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "GeckoX:charging").apply { setReferenceCounted(false) }.also { steadyLock = it }
            if (!l.isHeld) l.acquire(10 * 60_000L)
            else l.acquire(10 * 60_000L) // renews the timeout
        } else {
            steadyLock?.let { if (it.isHeld) it.release() }
        }
    }

    /** Holds the CPU only for one check (with a hard timeout so a stuck network call never drains the battery). */
    private suspend fun <T> awake(block: suspend () -> T): T {
        val l = (getSystemService(Context.POWER_SERVICE) as PowerManager).newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "GeckoX:check")
        l.setReferenceCounted(false)
        l.acquire(90_000L)
        try {
            return block()
        } finally {
            if (l.isHeld) l.release()
        }
    }

    /** Next check while the screen is off: inexact, Doze-friendly alarm (Android batches it with other apps). */
    private fun scheduleAlarm(seconds: Int) {
        try {
            val am = getSystemService(Context.ALARM_SERVICE) as AlarmManager
            val pi = PendingIntent.getBroadcast(this, 0, Intent(this, WakeReceiver::class.java),
                PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT)
            val at = SystemClock.elapsedRealtime() + seconds * 1000L
            if (Build.VERSION.SDK_INT >= 23) am.setAndAllowWhileIdle(AlarmManager.ELAPSED_REALTIME_WAKEUP, at, pi)
            else am.set(AlarmManager.ELAPSED_REALTIME_WAKEUP, at, pi)
        } catch (_: Exception) {
        }
    }

    // ------------------------------------------------------------------ the loop

    private suspend fun loop(siteId: String, simId: String) {
        val key = "$siteId|$simId"
        var lastHeartbeat = 0L
        var failures = 0
        var idle = 0
        while (scope.isActive) {
            val site = Store.site(siteId) ?: return
            val sim = site.sim(simId) ?: return
            val p = power()
            var sleepSeconds = sim.pollSeconds
            var gotMessages = false
            try {
                awake {
                    flush(siteId, simId)
                    if (System.currentTimeMillis() - lastHeartbeat > sim.heartbeatSeconds * 1000L) {
                        val r = SmsApi.heartbeat(site, sim, status(sim.subscriptionId, p))
                        Store.updateSim(siteId, simId) { Pairing.applySmsConfig(it, r) }
                        r.optJSONObject("site")?.optString("name")?.takeIf { it.isNotBlank() }?.let { n ->
                            if (n != site.name) Store.update(siteId) { it.copy(name = n) }
                        }
                        lastHeartbeat = System.currentTimeMillis()
                    }
                    val s = Store.site(siteId) ?: return@awake
                    val link = s.sim(simId) ?: return@awake
                    val canSend = Sims.has(this, Manifest.permission.SEND_SMS)
                    var problem: String? = if (!canSend) tr("SMS পাঠানোর অনুমতি বন্ধ", "SMS permission is off") else null
                    val hold = holdReason(p)
                    if (link.serverEnabled && !link.paused && canSend && hold == null && !link.full) {
                        val r = SmsApi.claim(s, link, 5)
                        val messages = r.optJSONArray("messages")
                        val n = messages?.length() ?: 0
                        sleepSeconds = r.optInt("next_poll_seconds", link.pollSeconds)
                        for (i in 0 until n) {
                            val m = messages!!.getJSONObject(i)
                            val id = m.getString("id")
                            val expires = m.optLong("expires_at", 0)
                            if (expires > 0 && System.currentTimeMillis() / 1000 > expires) {
                                Store.queueReport(simId, JSONObject().put("id", id).put("status", "failed").put("error", "expired"))
                                continue
                            }
                            sendLock.withLock {
                                try {
                                    SmsSender.send(this, s, link, id, m.getString("to"), m.getString("body"))
                                } catch (e: Exception) {
                                    problem = e.message ?: e.javaClass.simpleName
                                    Store.queueReport(simId, JSONObject().put("id", id).put("status", "failed").put("error", (problem ?: "").take(240)))
                                }
                                delay(link.sendGapMs)
                            }
                        }
                        if (n > 0) {
                            gotMessages = true
                            Store.updateSim(siteId, simId) { it.copy(sentToday = it.sentToday + n) }
                        }
                        flush(siteId, simId)
                    }
                    failures = 0
                    Store.updateSim(siteId, simId) { it.copy(lastContactAt = System.currentTimeMillis(), lastError = problem, note = hold) }
                }
            } catch (e: ApiException) {
                when (e.code) {
                    "UNAUTHORIZED" -> {
                        // The website removed this SIM: forget it here too.
                        Store.removeSim(siteId, simId)
                        GxApp.notifyProblem(this, siteId, tr("একটি SIM থেকে SMS পাঠানো বন্ধ", "A SIM stopped sending SMS"),
                            (site.name) + " · " + (sim.label ?: sim.deviceName ?: ""))
                        return
                    }
                    "DISABLED" -> Store.updateSim(siteId, simId) { it.copy(serverEnabled = false, lastError = e.message) }
                    else -> Store.updateSim(siteId, simId) { it.copy(lastError = e.message) }
                }
                failures++
                sleepSeconds = minOf(300, maxOf(sleepSeconds, 15 * failures))
            } catch (e: Exception) {
                Store.updateSim(siteId, simId) { it.copy(lastError = e.message ?: e.javaClass.simpleName) }
                failures++
                sleepSeconds = minOf(300, maxOf(sleepSeconds, 15 * failures))
            }

            // Quiet queue: check less often (twice as long each empty check), faster again once messages come.
            idle = if (gotMessages) 0 else minOf(idle + 1, 6)
            val cap = if (p.charging) 60 else 180
            if (!gotMessages) sleepSeconds = minOf(cap, maxOf(sleepSeconds, sleepSeconds shl minOf(idle, 3)))
            if (Store.site(siteId)?.sim(simId)?.note != null) sleepSeconds = maxOf(sleepSeconds, 120)

            updateNotification()
            if (!p.charging || !Store.prefs.value.fastWhenCharging) scheduleAlarm(sleepSeconds)
            withTimeoutOrNull(sleepSeconds.coerceAtLeast(1) * 1000L) { wakeups[key]?.receive() }
        }
    }

    /** Sends queued delivery reports and replies; keeps them when the network is down. */
    private suspend fun flush(siteId: String, simId: String) {
        repeat(5) {
            val site = Store.site(siteId) ?: return
            val sim = site.sim(simId) ?: return
            val reports = Store.peek("reports", simId)
            if (reports.isEmpty()) return@repeat
            SmsApi.report(site, sim, reports)
            Store.dropFirst("reports", simId, reports.size)
        }
        repeat(5) {
            val site = Store.site(siteId) ?: return
            val sim = site.sim(simId) ?: return
            val inbox = Store.peek("inbox", simId)
            if (inbox.isEmpty()) return
            SmsApi.inbox(site, sim, inbox)
            Store.dropFirst("inbox", simId, inbox.size)
        }
    }

    private fun status(subscriptionId: Int, p: Power): JSONObject {
        val o = JSONObject().put("app_version", BuildConfig.VERSION_NAME)
            .put("battery", p.level.coerceIn(0, 100)).put("charging", p.charging)
        try {
            val cm = getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
            val caps = cm.getNetworkCapabilities(cm.activeNetwork)
            o.put("network", when {
                caps == null -> "none"
                caps.hasTransport(NetworkCapabilities.TRANSPORT_WIFI) -> "WiFi"
                caps.hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR) -> "Mobile"
                else -> "Other"
            })
        } catch (_: Exception) {}
        Sims.operator(this, subscriptionId)?.let { o.put("operator", it.take(40)) }
        return o
    }

    private fun notification(): Notification {
        val sims = Store.sites.value.flatMap { s -> s.sims }
        val sites = Store.sites.value.count { it.hasSms }
        val on = Store.prefs.value.gatewayOn
        val sent = sims.sumOf { it.sentToday }
        val err = sims.firstNotNullOfOrNull { it.note ?: it.lastError }
        val open = PendingIntent.getActivity(this, 0, Intent(this, MainActivity::class.java),
            PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT)
        val title = if (!on || sims.isEmpty()) tr("GeckoX চালু আছে", "GeckoX is running")
        else tr("SMS গেটওয়ে · ${sites}টি সাইট · ${sims.size}টি SIM", "SMS gateway · $sites site(s) · ${sims.size} SIM(s)")
        val text = err ?: tr("আজ পাঠানো: $sent", "Sent today: $sent")
        lastNotification = title + text
        return NotificationCompat.Builder(this, GxApp.CHANNEL_GATEWAY)
            .setSmallIcon(R.drawable.ic_notify).setContentTitle(title).setContentText(text)
            .setOngoing(true).setOnlyAlertOnce(true).setContentIntent(open).setSilent(true)
            .setPriority(NotificationCompat.PRIORITY_MIN).build()
    }

    private fun updateNotification() {
        val before = lastNotification
        val n = notification()
        if (lastNotification == before) return
        try {
            androidx.core.app.NotificationManagerCompat.from(this).notify(NOTIFICATION_ID, n)
        } catch (_: SecurityException) {}
    }

    companion object {
        const val NOTIFICATION_ID = 7
        private const val HOT_STOP = 42f
        private const val HOT_RESUME = 39f
        private const val LOW_BATTERY = 15
        @Volatile var running: GatewayService? = null

        /** Wakes the loops now (a delivery report or a reply arrived). */
        fun poke(context: Context) {
            running?.pokeAll()
        }

        /** Keeps the CPU on for a moment so a loop woken by the alarm can start its check. */
        fun wakeBriefly(context: Context) {
            try {
                (context.getSystemService(Context.POWER_SERVICE) as PowerManager)
                    .newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "GeckoX:alarm").apply { setReferenceCounted(false); acquire(30_000L) }
            } catch (_: Exception) {
            }
        }

        /** Starts the service when there is something for it to do: SMS sending, or new-order alerts. */
        fun startIfNeeded(context: Context) {
            Store.init(context)
            val sites = Store.sites.value
            val needed = (Store.prefs.value.gatewayOn && sites.any { it.hasSms }) || sites.any { it.hasAdmin }
            if (!needed) {
                running?.stopSelf()
                return
            }
            try {
                ContextCompat.startForegroundService(context, Intent(context, GatewayService::class.java))
            } catch (_: Exception) {
                // Android may refuse to start it from the background; the watchdog tries again in 15 minutes.
            }
        }
    }
}
