package net.geckox.app.data

import android.content.Context
import android.os.Build
import net.geckox.app.BuildConfig
import net.geckox.app.gateway.Sim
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

    private fun device() = JSONObject().put("device_model", (Build.MANUFACTURER + " " + Build.MODEL).trim()).put("app_version", BuildConfig.VERSION_NAME)

    /**
     * Connects (or reconnects) a website. App codes start with "A"; a typed code is tried as an app code first, then
     * as an SMS phone code. The same website address always lands on the same entry.
     */
    suspend fun connect(context: Context, invite: Invite, sim: Sim?, typed: Boolean = false): Site {
        val server = invite.server
        if (!server.startsWith("https://")) throw ApiException("INSECURE", "Only https:// websites can be connected.")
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
            val body = device().put("sim_slot", sim?.slot ?: 0)
            Sims.operator(context, sim?.subscriptionId ?: -1)?.let { body.put("operator", it) }
            site = withSim(site, SmsApi.pair(server, smsCode, body), sim)
        }
        Store.upsert(site)
        return site
    }

    /** Adds one more SIM of this phone as an SMS sender of the website (needs the business connection, no QR). */
    suspend fun addSim(context: Context, site: Site, sim: Sim?, perDay: Int?): Site {
        val body = device().put("sim_slot", sim?.slot ?: 0)
        Sims.operator(context, sim?.subscriptionId ?: -1)?.let { body.put("operator", it) }
        if (perDay != null && perDay > 0) body.put("per_day", perDay)
        val next = withSim(Store.site(site.id) ?: site, AdminApi.addSim(site, body), sim)
        Store.upsert(next)
        return next
    }

    private fun withSim(site: Site, r: JSONObject, sim: Sim?): Site {
        val d = r.optJSONObject("device")
        val link = applySmsConfig(SimLink(token = r.getString("token"), deviceId = d?.optLong("id") ?: 0, deviceName = d?.str("name"),
            subscriptionId = sim?.subscriptionId ?: -1, slot = sim?.slot ?: 0, label = sim?.label), r)
        // The same SIM paired again replaces its old link.
        val others = site.sims.filterNot { it.subscriptionId == link.subscriptionId && (it.subscriptionId >= 0 || it.deviceId == link.deviceId) }
        return site.copy(sims = others + link, name = r.optJSONObject("site")?.str("name") ?: site.name)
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
    fun applySmsConfig(sim: SimLink, r: JSONObject): SimLink {
        val c = r.optJSONObject("config") ?: return sim
        val d = r.optJSONObject("device")
        return sim.copy(
            serverEnabled = c.optBoolean("enabled", true),
            pollSeconds = c.optInt("poll_seconds", 20).coerceIn(5, 600),
            heartbeatSeconds = c.optInt("heartbeat_seconds", 300).coerceIn(60, 3600),
            sendGapMs = c.optLong("send_gap_ms", 3000).coerceIn(500, 120_000),
            sentToday = c.optInt("sent_today", sim.sentToday),
            perDay = d?.optInt("per_day", sim.perDay) ?: sim.perDay,
            deviceName = d?.str("name") ?: sim.deviceName,
            deviceId = d?.optLong("id")?.takeIf { it > 0 } ?: sim.deviceId,
            queued = if (r.has("queued")) r.optInt("queued") else sim.queued,
        )
    }
}
