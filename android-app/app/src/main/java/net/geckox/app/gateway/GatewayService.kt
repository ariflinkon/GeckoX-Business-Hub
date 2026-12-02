package net.geckox.app.gateway

import android.Manifest
import android.app.Notification
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import android.os.BatteryManager
import android.os.Build
import android.os.IBinder
import android.os.PowerManager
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
import net.geckox.app.data.SmsApi
import net.geckox.app.data.Store
import net.geckox.app.data.tr
import net.geckox.app.ui.MainActivity
import org.json.JSONObject

/**
 * The SMS gateway: one loop per connected website (each has its own queue on its own server), all sharing the SIM
 * one message at a time. Runs as a foreground service with a persistent notification and restarts after a reboot.
 */
class GatewayService : Service() {
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.Default)
    private val loops = mutableMapOf<String, Job>()
    private val wakeups = mutableMapOf<String, Channel<Unit>>()
    private val simLock = Mutex()
    private var wakeLock: PowerManager.WakeLock? = null

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onCreate() {
        super.onCreate()
        Store.init(this)
        startInForeground()
        running = this
        wakeLock = (getSystemService(Context.POWER_SERVICE) as PowerManager)
            .newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "GeckoX:gateway").apply { setReferenceCounted(false); acquire() }
        scope.launch {
            Store.sites.combine(Store.prefs) { sites, prefs -> sites to prefs }.collect { (sites, prefs) ->
                reconcile(sites.filter { it.hasSms }.map { it.id }.toSet(), prefs.gatewayOn)
                updateNotification()
            }
        }
        scope.launch {
            while (isActive) {
                Attention.check(this@GatewayService)
                delay(5 * 60_000L)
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
        wakeLock?.let { if (it.isHeld) it.release() }
        super.onDestroy()
    }

    private fun startInForeground() {
        val type = if (Build.VERSION.SDK_INT >= 34) ServiceInfo.FOREGROUND_SERVICE_TYPE_SPECIAL_USE else 0
        ServiceCompat.startForeground(this, NOTIFICATION_ID, notification(), type)
    }

    private fun reconcile(ids: Set<String>, on: Boolean) = synchronized(loops) {
        val want = if (on) ids else emptySet()
        (loops.keys - want).forEach { loops.remove(it)?.cancel(); wakeups.remove(it) }
        (want - loops.keys).forEach { id ->
            wakeups[id] = Channel(Channel.CONFLATED)
            loops[id] = scope.launch { loop(id) }
        }
        if (want.isEmpty() && Store.sites.value.none { it.hasAdmin }) stopSelf()
    }

    fun pokeAll() = synchronized(loops) { wakeups.values.forEach { it.trySend(Unit) } }

    private suspend fun loop(siteId: String) {
        var lastHeartbeat = 0L
        var failures = 0
        while (scope.isActive) {
            val site = Store.site(siteId) ?: return
            if (site.smsToken == null) return
            var sleepSeconds = site.pollSeconds
            try {
                flush(siteId)
                if (System.currentTimeMillis() - lastHeartbeat > site.heartbeatSeconds * 1000L) {
                    val r = SmsApi.heartbeat(site, status(site.subscriptionId))
                    Store.update(siteId) { Pairing.applySmsConfig(it, r).copy(name = r.optJSONObject("site")?.optString("name")?.takeIf { n -> n.isNotBlank() } ?: it.name) }
                    lastHeartbeat = System.currentTimeMillis()
                }
                val s = Store.site(siteId) ?: return
                val canSend = Sims.has(this, Manifest.permission.SEND_SMS)
                var problem: String? = if (!canSend) "SMS permission is off" else null
                if (s.serverEnabled && !s.paused && canSend) {
                    val r = SmsApi.claim(s, 5)
                    val messages = r.optJSONArray("messages")
                    sleepSeconds = r.optInt("next_poll_seconds", s.pollSeconds)
                    for (i in 0 until (messages?.length() ?: 0)) {
                        val m = messages!!.getJSONObject(i)
                        val id = m.getString("id")
                        val expires = m.optLong("expires_at", 0)
                        if (expires > 0 && System.currentTimeMillis() / 1000 > expires) {
                            Store.queueReport(siteId, JSONObject().put("id", id).put("status", "failed").put("error", "expired"))
                            continue
                        }
                        simLock.withLock {
                            try {
                                SmsSender.send(this, s, id, m.getString("to"), m.getString("body"))
                            } catch (e: Exception) {
                                problem = e.message ?: e.javaClass.simpleName
                                Store.queueReport(siteId, JSONObject().put("id", id).put("status", "failed").put("error", (problem ?: "").take(240)))
                            }
                            delay(s.sendGapMs)
                        }
                    }
                    if ((messages?.length() ?: 0) > 0) Store.update(siteId) { it.copy(sentToday = it.sentToday + messages!!.length()) }
                    flush(siteId)
                }
                failures = 0
                Store.update(siteId) { it.copy(lastContactAt = System.currentTimeMillis(), lastError = problem) }
            } catch (e: ApiException) {
                when (e.code) {
                    "UNAUTHORIZED" -> {
                        Store.update(siteId) { it.copy(smsToken = null, lastError = tr("ওয়েবসাইট এই ফোনটি আনপেয়ার করেছে", "The website unpaired this phone")) }
                        GxApp.notifyProblem(this, siteId, tr("SMS পাঠানো বন্ধ", "SMS sending stopped"), Store.site(siteId)?.name ?: "")
                        return
                    }
                    "DISABLED" -> Store.update(siteId) { it.copy(serverEnabled = false, lastError = e.message) }
                    else -> Store.update(siteId) { it.copy(lastError = e.message) }
                }
                failures++
                sleepSeconds = minOf(300, maxOf(sleepSeconds, 15 * failures))
            } catch (e: Exception) {
                Store.update(siteId) { it.copy(lastError = e.message ?: e.javaClass.simpleName) }
                failures++
                sleepSeconds = minOf(300, maxOf(sleepSeconds, 15 * failures))
            }
            updateNotification()
            withTimeoutOrNull(sleepSeconds.coerceAtLeast(1) * 1000L) { wakeups[siteId]?.receive() }
        }
    }

    /** Sends queued delivery reports and replies; keeps them when the network is down. */
    private suspend fun flush(siteId: String) {
        repeat(5) {
            val site = Store.site(siteId) ?: return
            val reports = Store.peek("reports", siteId)
            if (reports.isEmpty()) return@repeat
            SmsApi.report(site, reports)
            Store.dropFirst("reports", siteId, reports.size)
        }
        repeat(5) {
            val site = Store.site(siteId) ?: return
            val inbox = Store.peek("inbox", siteId)
            if (inbox.isEmpty()) return
            SmsApi.inbox(site, inbox)
            Store.dropFirst("inbox", siteId, inbox.size)
        }
    }

    private fun status(subscriptionId: Int): JSONObject {
        val o = JSONObject().put("app_version", BuildConfig.VERSION_NAME)
        try {
            val bm = getSystemService(Context.BATTERY_SERVICE) as BatteryManager
            o.put("battery", bm.getIntProperty(BatteryManager.BATTERY_PROPERTY_CAPACITY).coerceIn(0, 100))
            o.put("charging", if (Build.VERSION.SDK_INT >= 23) bm.isCharging else false)
        } catch (_: Exception) {}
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
        val sites = Store.sites.value.filter { it.hasSms }
        val on = Store.prefs.value.gatewayOn
        val sent = sites.sumOf { it.sentToday }
        val err = sites.firstNotNullOfOrNull { it.lastError }
        val open = PendingIntent.getActivity(this, 0, Intent(this, MainActivity::class.java),
            PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT)
        val title = if (!on || sites.isEmpty()) tr("GeckoX চালু আছে", "GeckoX is running")
        else tr("SMS গেটওয়ে চালু · ${sites.size}টি ওয়েবসাইট", "SMS gateway on · ${sites.size} website(s)")
        val text = err ?: tr("আজ পাঠানো: $sent", "Sent today: $sent")
        return NotificationCompat.Builder(this, GxApp.CHANNEL_GATEWAY)
            .setSmallIcon(R.drawable.ic_notify).setContentTitle(title).setContentText(text)
            .setOngoing(true).setOnlyAlertOnce(true).setContentIntent(open)
            .setPriority(NotificationCompat.PRIORITY_LOW).build()
    }

    private fun updateNotification() {
        try {
            androidx.core.app.NotificationManagerCompat.from(this).notify(NOTIFICATION_ID, notification())
        } catch (_: SecurityException) {}
    }

    companion object {
        const val NOTIFICATION_ID = 7
        @Volatile var running: GatewayService? = null

        /** Wakes the loops now (a delivery report or a reply arrived). */
        fun poke(context: Context) {
            running?.pokeAll()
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
