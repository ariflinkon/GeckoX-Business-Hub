package net.geckox.app.data

import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import net.geckox.app.BuildConfig
import org.json.JSONArray
import org.json.JSONObject
import java.io.IOException
import java.net.HttpURLConnection
import java.net.URL
import java.net.URLEncoder

/** A failed call: [code] is the server's error code (UNAUTHORIZED, DISABLED, BAD_CODE…) or NETWORK / HTTP_nnn. */
class ApiException(val code: String, message: String, val status: Int = 0) : IOException(message)

/** Small JSON-over-HTTPS client (no extra library), used on a background thread. */
object Http {
    suspend fun call(method: String, url: String, token: String? = null, body: JSONObject? = null): JSONObject = withContext(Dispatchers.IO) {
        val conn = try {
            (URL(url).openConnection() as HttpURLConnection)
        } catch (e: Exception) {
            throw ApiException("NETWORK", e.message ?: "Bad address")
        }
        try {
            conn.requestMethod = method
            conn.connectTimeout = 15_000
            conn.readTimeout = 30_000
            conn.setRequestProperty("Accept", "application/json")
            conn.setRequestProperty("User-Agent", "GeckoX-App/" + BuildConfig.VERSION_NAME)
            if (token != null) conn.setRequestProperty("Authorization", "Bearer $token")
            if (body != null) {
                conn.doOutput = true
                conn.setRequestProperty("Content-Type", "application/json; charset=utf-8")
                conn.outputStream.use { it.write(body.toString().toByteArray(Charsets.UTF_8)) }
            }
            val status = conn.responseCode
            val text = (if (status >= 400) conn.errorStream else conn.inputStream)?.bufferedReader(Charsets.UTF_8)?.use { it.readText() } ?: ""
            val json = try { JSONObject(text) } catch (e: Exception) { null }
            if (status in 200..299 && json != null) return@withContext json
            val err = json?.optJSONObject("error")
            val message = err?.optString("message")
                ?: json?.optJSONObject("errors")?.let { firstError(it) }
                ?: json?.optString("message")?.takeIf { it.isNotBlank() }
                ?: "Server answered $status"
            throw ApiException(err?.optString("code") ?: if (status == 422) "INVALID" else if (status == 429) "TOO_MANY" else "HTTP_$status", message, status)
        } catch (e: ApiException) {
            throw e
        } catch (e: Exception) {
            throw ApiException("NETWORK", e.message ?: "No connection")
        } finally {
            conn.disconnect()
        }
    }

    private fun firstError(errors: JSONObject): String? {
        val k = errors.keys().asSequence().firstOrNull() ?: return null
        return (errors.opt(k) as? JSONArray)?.optString(0)
    }

    fun q(vararg pairs: Pair<String, Any?>): String = pairs.filter { it.second != null && it.second.toString().isNotEmpty() }
        .joinToString("&", prefix = "?") { it.first + "=" + URLEncoder.encode(it.second.toString(), "UTF-8") }
}

/** SMS gateway API: docs/sms-gateway-api.md on the website. */
object SmsApi {
    private fun base(site: String) = "$site/api/sms/v1"

    suspend fun pair(server: String, code: String, device: JSONObject) = Http.call("POST", base(server) + "/pair", body = device.put("code", code))
    suspend fun heartbeat(s: Site, sim: SimLink, status: JSONObject) = Http.call("POST", base(s.url) + "/heartbeat", sim.token, status)
    suspend fun claim(s: Site, sim: SimLink, max: Int) = Http.call("POST", base(s.url) + "/messages/claim", sim.token, JSONObject().put("max", max))
    suspend fun report(s: Site, sim: SimLink, reports: List<JSONObject>) =
        Http.call("POST", base(s.url) + "/messages/report", sim.token, JSONObject().put("reports", JSONArray(reports)))
    suspend fun inbox(s: Site, sim: SimLink, messages: List<JSONObject>) =
        Http.call("POST", base(s.url) + "/inbox", sim.token, JSONObject().put("messages", JSONArray(messages)))
}

/** Business API: docs/mobile-app-api.md on the website. Every call acts as the admin who connected the phone. */
object AdminApi {
    private fun base(site: String) = "$site/api/app/v1"

    suspend fun pair(server: String, code: String, device: JSONObject) = Http.call("POST", base(server) + "/pair", body = device.put("code", code))
    suspend fun me(s: Site) = Http.call("GET", base(s.url) + "/me", s.adminToken)
    suspend fun disconnect(s: Site) = Http.call("POST", base(s.url) + "/disconnect", s.adminToken)
    suspend fun summary(s: Site, p: Period) = Http.call("GET", base(s.url) + "/summary" + Http.q("range" to p.range, "from" to p.from, "to" to p.to), s.adminToken)
    suspend fun orders(s: Site, kind: String?, status: String?, q: String?, page: Int, userId: Long? = null) =
        Http.call("GET", base(s.url) + "/orders" + Http.q("kind" to kind, "status" to status, "q" to q, "page" to page, "user_id" to userId), s.adminToken)
    suspend fun order(s: Site, number: String) = Http.call("GET", base(s.url) + "/orders/" + URLEncoder.encode(number, "UTF-8"), s.adminToken)
    suspend fun approve(s: Site, number: String) = Http.call("POST", base(s.url) + "/orders/" + URLEncoder.encode(number, "UTF-8") + "/approve", s.adminToken, JSONObject())
    suspend fun reject(s: Site, number: String, reason: String) =
        Http.call("POST", base(s.url) + "/orders/" + URLEncoder.encode(number, "UTF-8") + "/reject", s.adminToken, JSONObject().put("reason", reason))
    suspend fun catalog(s: Site) = Http.call("GET", base(s.url) + "/catalog", s.adminToken)
    suspend fun createOrder(s: Site, body: JSONObject) = Http.call("POST", base(s.url) + "/orders", s.adminToken, body)
    suspend fun customers(s: Site, q: String?, page: Int, sort: String?) =
        Http.call("GET", base(s.url) + "/customers" + Http.q("q" to q, "page" to page, "sort" to sort), s.adminToken)
    suspend fun campaigns(s: Site, channel: String, p: Period) =
        Http.call("GET", base(s.url) + "/campaigns" + Http.q("channel" to channel, "range" to p.range, "from" to p.from, "to" to p.to), s.adminToken)
    suspend fun sendLink(s: Site, number: String, channel: String) =
        Http.call("POST", base(s.url) + "/orders/" + URLEncoder.encode(number, "UTF-8") + "/send-link", s.adminToken, JSONObject().put("channel", channel))
    suspend fun smsDevices(s: Site) = Http.call("GET", base(s.url) + "/sms-devices", s.adminToken)
    suspend fun addSim(s: Site, body: JSONObject) = Http.call("POST", base(s.url) + "/sms-devices", s.adminToken, body)
    suspend fun unpairSim(s: Site, deviceId: Long) = Http.call("POST", base(s.url) + "/sms-devices/$deviceId/unpair", s.adminToken, JSONObject())
}

/** A report period: a preset ("this_month", "30d"…) or "custom" with dates (yyyy-MM-dd). */
data class Period(val range: String, val from: String? = null, val to: String? = null) {
    val key get() = "$range|$from|$to"
}
