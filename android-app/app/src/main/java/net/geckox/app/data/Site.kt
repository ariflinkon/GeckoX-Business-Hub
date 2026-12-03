package net.geckox.app.data

import org.json.JSONArray
import org.json.JSONObject
import java.util.UUID

/**
 * One SIM of this phone sending one website's SMS. Each SIM is its own sender on the website with its own daily limit,
 * so when one SIM reaches its limit the website hands the queue to the others.
 */
data class SimLink(
    val id: String = UUID.randomUUID().toString(),
    val token: String,
    val deviceId: Long = 0,
    val deviceName: String? = null,
    val subscriptionId: Int = -1,
    val slot: Int = 0,
    val label: String? = null,
    val paused: Boolean = false,
    val serverEnabled: Boolean = true,
    val pollSeconds: Int = 20,
    val heartbeatSeconds: Int = 300,
    val sendGapMs: Long = 3000,
    val perDay: Int = 0,
    val sentToday: Int = 0,
    val queued: Int = 0,
    val sentByApp: Int = 0,
    val failedByApp: Int = 0,
    val lastError: String? = null,
    val note: String? = null,
    val lastContactAt: Long = 0,
) {
    val full get() = perDay in 1..sentToday

    fun toJson(): JSONObject = JSONObject().apply {
        put("id", id); put("token", token); put("deviceId", deviceId); put("deviceName", deviceName ?: JSONObject.NULL)
        put("subscriptionId", subscriptionId); put("slot", slot); put("label", label ?: JSONObject.NULL)
        put("paused", paused); put("serverEnabled", serverEnabled)
        put("pollSeconds", pollSeconds); put("heartbeatSeconds", heartbeatSeconds); put("sendGapMs", sendGapMs)
        put("perDay", perDay); put("sentToday", sentToday); put("queued", queued)
        put("sentByApp", sentByApp); put("failedByApp", failedByApp)
        put("lastError", lastError ?: JSONObject.NULL); put("note", note ?: JSONObject.NULL); put("lastContactAt", lastContactAt)
    }

    companion object {
        fun fromJson(o: JSONObject) = SimLink(
            id = o.optString("id").ifEmpty { UUID.randomUUID().toString() }, token = o.getString("token"),
            deviceId = o.optLong("deviceId"), deviceName = o.str("deviceName"),
            subscriptionId = o.optInt("subscriptionId", -1), slot = o.optInt("slot"), label = o.str("label"),
            paused = o.optBoolean("paused"), serverEnabled = o.optBoolean("serverEnabled", true),
            pollSeconds = o.optInt("pollSeconds", 20), heartbeatSeconds = o.optInt("heartbeatSeconds", 300),
            sendGapMs = o.optLong("sendGapMs", 3000), perDay = o.optInt("perDay"), sentToday = o.optInt("sentToday"),
            queued = o.optInt("queued"), sentByApp = o.optInt("sentByApp"), failedByApp = o.optInt("failedByApp"),
            lastError = o.str("lastError"), note = o.str("note"), lastContactAt = o.optLong("lastContactAt"),
        )
    }
}

/**
 * One connected website: the business side (admin token: orders, reports) and any number of SIMs sending its SMS.
 * Each website has its own queue on its own server.
 */
data class Site(
    val id: String,
    val url: String,
    val name: String,
    val adminToken: String? = null,
    val adminName: String? = null,
    val lastAttentionId: Long = 0,
    val sims: List<SimLink> = emptyList(),
) {
    val hasAdmin get() = adminToken != null
    val hasSms get() = sims.isNotEmpty()
    val host: String get() = url.removePrefix("https://").removePrefix("http://").trimEnd('/')
    fun sim(id: String) = sims.firstOrNull { it.id == id }

    fun toJson(): JSONObject = JSONObject().apply {
        put("id", id); put("url", url); put("name", name)
        put("adminToken", adminToken ?: JSONObject.NULL); put("adminName", adminName ?: JSONObject.NULL)
        put("lastAttentionId", lastAttentionId)
        put("sims", JSONArray().also { a -> sims.forEach { a.put(it.toJson()) } })
    }

    companion object {
        fun fromJson(o: JSONObject): Site {
            val sims = o.optJSONArray("sims")?.let { a -> (0 until a.length()).map { SimLink.fromJson(a.getJSONObject(it)) } }.orEmpty().toMutableList()
            // Version 1.0.x kept one SMS token on the site itself.
            o.str("smsToken")?.let { t ->
                if (sims.none { it.token == t }) sims.add(SimLink(token = t, deviceName = o.str("smsDeviceName"), subscriptionId = o.optInt("subscriptionId", -1),
                    label = o.str("simLabel"), paused = o.optBoolean("paused"), perDay = o.optInt("perDay"), sentToday = o.optInt("sentToday")))
            }
            return Site(
                id = o.getString("id"), url = o.getString("url"), name = o.optString("name", o.getString("url")),
                adminToken = o.str("adminToken"), adminName = o.str("adminName"), lastAttentionId = o.optLong("lastAttentionId"), sims = sims,
            )
        }
    }
}

/** optString that keeps JSON null as null (org.json returns the text "null"). */
fun JSONObject.str(key: String): String? = if (isNull(key)) null else optString(key).takeIf { it.isNotEmpty() }

/** Website address as typed or scanned → "https://host[/path]" without a trailing slash. */
fun normalizeServer(raw: String): String {
    var s = raw.trim().trimEnd('/')
    if (!s.startsWith("http://") && !s.startsWith("https://")) s = "https://$s"
    return s
}
