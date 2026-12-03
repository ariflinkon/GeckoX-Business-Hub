package net.geckox.app.data

import android.content.Context
import android.content.SharedPreferences
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKeys
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import org.json.JSONArray
import org.json.JSONObject
import java.security.MessageDigest

/**
 * Everything the app keeps. Tokens, the report queue and recent numbers sit in encrypted storage (Android Keystore);
 * look-and-feel settings in plain private storage. Nothing goes to shared storage or the log.
 */
object Store {
    private lateinit var secure: SharedPreferences
    private lateinit var plain: SharedPreferences
    private val lock = Any()

    private val _sites = MutableStateFlow<List<Site>>(emptyList())
    val sites: StateFlow<List<Site>> = _sites

    private val _prefs = MutableStateFlow(Prefs())
    val prefs: StateFlow<Prefs> = _prefs

    fun init(context: Context) {
        if (::secure.isInitialized) return
        plain = context.getSharedPreferences("gx_prefs", Context.MODE_PRIVATE)
        secure = try {
            EncryptedSharedPreferences.create(
                "gx_secure", MasterKeys.getOrCreate(MasterKeys.AES256_GCM_SPEC), context,
                EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
                EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM,
            )
        } catch (e: Exception) {
            // Some old phones have a broken keystore: fall back to app-private storage (still not readable by other apps).
            context.getSharedPreferences("gx_secure_fallback", Context.MODE_PRIVATE)
        }
        _sites.value = readSites()
        _prefs.value = Prefs(
            theme = plain.getString("theme", "system") ?: "system",
            lang = plain.getString("lang", "bn") ?: "bn",
            lock = plain.getBoolean("lock", true),
            gatewayOn = plain.getBoolean("gatewayOn", true),
            fastWhenCharging = plain.getBoolean("fastWhenCharging", true),
        )
    }

    // ------------------------------------------------------------------ settings

    fun setPrefs(p: Prefs) {
        plain.edit().putString("theme", p.theme).putString("lang", p.lang).putBoolean("lock", p.lock).putBoolean("gatewayOn", p.gatewayOn)
            .putBoolean("fastWhenCharging", p.fastWhenCharging).apply()
        _prefs.value = p
    }

    // ------------------------------------------------------------------ sites

    private fun readSites(): List<Site> = try {
        val arr = JSONArray(secure.getString("sites", "[]"))
        (0 until arr.length()).map { Site.fromJson(arr.getJSONObject(it)) }
    } catch (e: Exception) {
        emptyList()
    }

    private fun writeSites(list: List<Site>) {
        val arr = JSONArray()
        list.forEach { arr.put(it.toJson()) }
        secure.edit().putString("sites", arr.toString()).apply()
        _sites.value = list
    }

    fun site(id: String): Site? = _sites.value.firstOrNull { it.id == id }

    fun siteByUrl(url: String): Site? = _sites.value.firstOrNull { it.url.equals(url, ignoreCase = true) }

    fun upsert(site: Site) = synchronized(lock) {
        val list = _sites.value.toMutableList()
        val i = list.indexOfFirst { it.id == site.id }
        if (i >= 0) list[i] = site else list.add(site)
        writeSites(list)
    }

    fun update(id: String, change: (Site) -> Site) = synchronized(lock) {
        val list = _sites.value.toMutableList()
        val i = list.indexOfFirst { it.id == id }
        if (i >= 0) {
            list[i] = change(list[i])
            writeSites(list)
        }
    }

    fun remove(id: String) = synchronized(lock) {
        val site = site(id)
        writeSites(_sites.value.filterNot { it.id == id })
        val e = secure.edit().remove("numbers_$id")
        site?.sims?.forEach { e.remove("reports_${it.id}").remove("inbox_${it.id}") }
        e.apply()
    }

    /** Changes one SIM of a site. */
    fun updateSim(siteId: String, simId: String, change: (SimLink) -> SimLink) = update(siteId) { s ->
        s.copy(sims = s.sims.map { if (it.id == simId) change(it) else it })
    }

    fun removeSim(siteId: String, simId: String) = synchronized(lock) {
        update(siteId) { s -> s.copy(sims = s.sims.filterNot { it.id == simId }) }
        secure.edit().remove("reports_$simId").remove("inbox_$simId").apply()
    }

    // ------------------------------------------------------------------ queued reports and incoming SMS (per SIM link)

    fun queueReport(simId: String, report: JSONObject) = synchronized(lock) { appendTo("reports_$simId", report, 2000) }

    fun queueInbox(simId: String, message: JSONObject) = synchronized(lock) { appendTo("inbox_$simId", message, 500) }

    /** Takes up to [max] queued items; call [dropFirst] once the server accepted them. */
    fun peek(kind: String, simId: String, max: Int = 100): List<JSONObject> = synchronized(lock) {
        val arr = JSONArray(secure.getString("${kind}_$simId", "[]"))
        (0 until minOf(max, arr.length())).map { arr.getJSONObject(it) }
    }

    fun dropFirst(kind: String, simId: String, n: Int) = synchronized(lock) {
        val arr = JSONArray(secure.getString("${kind}_$simId", "[]"))
        val rest = JSONArray()
        for (i in n until arr.length()) rest.put(arr.get(i))
        secure.edit().putString("${kind}_$simId", rest.toString()).apply()
    }

    fun pendingCount(kind: String, simId: String): Int = synchronized(lock) {
        JSONArray(secure.getString("${kind}_$simId", "[]")).length()
    }

    private fun appendTo(key: String, item: JSONObject, cap: Int) {
        val arr = JSONArray(secure.getString(key, "[]"))
        arr.put(item)
        val keep = JSONArray()
        val from = maxOf(0, arr.length() - cap)
        for (i in from until arr.length()) keep.put(arr.get(i))
        secure.edit().putString(key, keep.toString()).apply()
    }

    // ------------------------------------------------------------------ numbers a site sent to (replies go back only to that site)

    fun rememberNumber(siteId: String, number: String) = synchronized(lock) {
        val key = "numbers_$siteId"
        val o = JSONObject(secure.getString(key, "{}"))
        val now = System.currentTimeMillis()
        o.put(hash(number), now)
        // Forget numbers after 60 days.
        val old = mutableListOf<String>()
        o.keys().forEach { k -> if (now - o.optLong(k) > 60L * 86_400_000) old.add(k) }
        old.forEach { o.remove(it) }
        secure.edit().putString(key, o.toString()).apply()
    }

    fun sentTo(siteId: String, number: String): Boolean = synchronized(lock) {
        JSONObject(secure.getString("numbers_$siteId", "{}")).has(hash(number))
    }

    /** Last 10 digits, so +8801711… and 01711… match. */
    private fun hash(number: String): String {
        val digits = number.filter { it.isDigit() }.takeLast(10)
        return MessageDigest.getInstance("SHA-256").digest(digits.toByteArray()).joinToString("") { "%02x".format(it) }.take(24)
    }

    // ------------------------------------------------------------------ multipart SMS in flight

    fun track(key: String, value: JSONObject) = synchronized(lock) {
        val o = JSONObject(secure.getString("inflight", "{}"))
        o.put(key, value)
        // Drop entries older than 3 days (delivery reports that never came).
        val now = System.currentTimeMillis()
        val old = mutableListOf<String>()
        o.keys().forEach { k -> if (now - (o.optJSONObject(k)?.optLong("t") ?: 0) > 3L * 86_400_000) old.add(k) }
        old.forEach { o.remove(it) }
        secure.edit().putString("inflight", o.toString()).apply()
    }

    fun tracked(key: String): JSONObject? = synchronized(lock) { JSONObject(secure.getString("inflight", "{}")).optJSONObject(key) }

    fun untrack(key: String) = synchronized(lock) {
        val o = JSONObject(secure.getString("inflight", "{}"))
        o.remove(key)
        secure.edit().putString("inflight", o.toString()).apply()
    }

    /** Runs [block] on the in-flight record atomically; returning null removes it. */
    fun withTracked(key: String, block: (JSONObject) -> JSONObject?) = synchronized(lock) {
        val o = JSONObject(secure.getString("inflight", "{}"))
        val cur = o.optJSONObject(key) ?: return@synchronized
        val next = block(cur)
        if (next == null) o.remove(key) else o.put(key, next)
        secure.edit().putString("inflight", o.toString()).apply()
    }
}

data class Prefs(
    val theme: String = "system",   // system | light | dark
    val lang: String = "bn",        // bn | en
    val lock: Boolean = true,       // ask for the phone's screen lock before showing business data
    val gatewayOn: Boolean = true,  // master switch for sending SMS
    val fastWhenCharging: Boolean = true, // keep the phone awake for quick sending only while it charges
)
