package net.geckox.app.data

import android.content.Context
import android.os.Build
import net.geckox.app.BuildConfig
import net.geckox.app.gateway.Sims
import org.json.JSONObject
import java.util.UUID

/** What a GeckoX QR holds: {"type":"geckox-app"|"geckox-sms","server":…,"code":…,"sms_code":…}. */
data class Invite(val server: String, val appCode: String?, val smsCode: String?)

object Pairing {
    fun parseQr(text: String): Invite? = try {
        val o = JSONObject(text.trim())
        val server = normalizeServer(o.getString("server"))
        when (o.optString("type")) {
            "geckox-app" -> Invite(server, o.str("code"), o.str("sms_code"))
            "geckox-sms" -> Invite(server, null, o.str("code"))
            else -> null
        }
    } catch (e: Exception) {
        null
    }

    /**
     * Connects (or reconnects) a website. App codes start with "A"; a typed code is tried as an app code first, then
     * as an SMS phone code. The same website address always lands on the same entry.
     */
    suspend fun connect(context: Context, invite: Invite, subscriptionId: Int, simLabel: String?, typed: Boolean = false): Site {
        val server = invite.server
        if (!server.startsWith("https://")) throw ApiException("INSECURE", "Only https:// websites can be connected.")
        val device = { JSONObject().put("device_model", (Build.MANUFACTURER + " " + Build.MODEL).trim()).put("app_version", BuildConfig.VERSION_NAME) }
        var site = Store.siteByUrl(server) ?: Site(id = UUID.randomUUID().toString(), url = server, name = server.removePrefix("https://"))
        var appCode = invite.appCode
        var smsCode = invite.smsCode

        if (typed && appCode != null && smsCode == null) {
            // One typed code: figure out which kind it is.
            try {
                site = pairAdmin(site, AdminApi.pair(server, appCode, device()))
                appCode = null
            } catch (e: ApiException) {
                if (e.code != "BAD_CODE" && e.status != 404) throw e
                smsCode = appCode
                appCode = null
            }
        }
        if (appCode != null) site = pairAdmin(site, AdminApi.pair(server, appCode, device()))
        if (smsCode != null) {
            val body = device().put("sim_slot", Sims.list(context).firstOrNull { it.subscriptionId == subscriptionId }?.slot ?: 0)
            Sims.operator(context, subscriptionId)?.let { body.put("operator", it) }
            val r = SmsApi.pair(server, smsCode, body)
            site = applySmsConfig(site.copy(smsToken = r.getString("token"), smsDeviceName = r.optJSONObject("device")?.str("name"),
                subscriptionId = subscriptionId, simLabel = simLabel, paused = false, lastError = null), r)
            r.optJSONObject("site")?.str("name")?.let { site = site.copy(name = it) }
        }
        Store.upsert(site)
        return site
    }

    private fun pairAdmin(site: Site, r: JSONObject): Site {
        val s = r.optJSONObject("site")
        return site.copy(
            adminToken = r.getString("token"),
            adminName = r.optJSONObject("user")?.str("name"),
            name = s?.str("name") ?: site.name,
            lastAttentionId = r.optJSONObject("attention")?.optLong("last_id") ?: site.lastAttentionId,
        )
    }

    /** Applies the latest settings from a pair or heartbeat answer. */
    fun applySmsConfig(site: Site, r: JSONObject): Site {
        val c = r.optJSONObject("config") ?: return site
        val d = r.optJSONObject("device")
        return site.copy(
            serverEnabled = c.optBoolean("enabled", true),
            pollSeconds = c.optInt("poll_seconds", 20).coerceIn(5, 600),
            heartbeatSeconds = c.optInt("heartbeat_seconds", 300).coerceIn(30, 3600),
            sendGapMs = c.optLong("send_gap_ms", 3000).coerceIn(500, 120_000),
            sentToday = c.optInt("sent_today", site.sentToday),
            perDay = d?.optInt("per_day", site.perDay) ?: site.perDay,
            smsDeviceName = d?.str("name") ?: site.smsDeviceName,
            queued = if (r.has("queued")) r.optInt("queued") else site.queued,
        )
    }
}
