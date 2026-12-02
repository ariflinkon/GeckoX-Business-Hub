package net.geckox.app.data

import org.json.JSONObject

/**
 * One connected website. A site can have the business side (admin token: orders, reports) and/or the SMS gateway
 * (SMS token: the phone sends that site's SMS). Each site has its own queue on its own server.
 */
data class Site(
    val id: String,
    val url: String,
    val name: String,
    // Business side
    val adminToken: String? = null,
    val adminName: String? = null,
    val lastAttentionId: Long = 0,
    // SMS gateway
    val smsToken: String? = null,
    val smsDeviceName: String? = null,
    val subscriptionId: Int = -1,
    val simLabel: String? = null,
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
    val lastContactAt: Long = 0,
) {
    val hasAdmin get() = adminToken != null
    val hasSms get() = smsToken != null
    val host: String get() = url.removePrefix("https://").removePrefix("http://").trimEnd('/')

    fun toJson(): JSONObject = JSONObject().apply {
        put("id", id); put("url", url); put("name", name)
        put("adminToken", adminToken ?: JSONObject.NULL); put("adminName", adminName ?: JSONObject.NULL)
        put("lastAttentionId", lastAttentionId)
        put("smsToken", smsToken ?: JSONObject.NULL); put("smsDeviceName", smsDeviceName ?: JSONObject.NULL)
        put("subscriptionId", subscriptionId); put("simLabel", simLabel ?: JSONObject.NULL)
        put("paused", paused); put("serverEnabled", serverEnabled)
        put("pollSeconds", pollSeconds); put("heartbeatSeconds", heartbeatSeconds); put("sendGapMs", sendGapMs)
        put("perDay", perDay); put("sentToday", sentToday); put("queued", queued)
        put("sentByApp", sentByApp); put("failedByApp", failedByApp)
        put("lastError", lastError ?: JSONObject.NULL); put("lastContactAt", lastContactAt)
    }

    companion object {
        fun fromJson(o: JSONObject) = Site(
            id = o.getString("id"), url = o.getString("url"), name = o.optString("name", o.getString("url")),
            adminToken = o.str("adminToken"), adminName = o.str("adminName"), lastAttentionId = o.optLong("lastAttentionId"),
            smsToken = o.str("smsToken"), smsDeviceName = o.str("smsDeviceName"),
            subscriptionId = o.optInt("subscriptionId", -1), simLabel = o.str("simLabel"),
            paused = o.optBoolean("paused"), serverEnabled = o.optBoolean("serverEnabled", true),
            pollSeconds = o.optInt("pollSeconds", 20), heartbeatSeconds = o.optInt("heartbeatSeconds", 300),
            sendGapMs = o.optLong("sendGapMs", 3000), perDay = o.optInt("perDay"), sentToday = o.optInt("sentToday"),
            queued = o.optInt("queued"), sentByApp = o.optInt("sentByApp"), failedByApp = o.optInt("failedByApp"),
            lastError = o.str("lastError"), lastContactAt = o.optLong("lastContactAt"),
        )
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
