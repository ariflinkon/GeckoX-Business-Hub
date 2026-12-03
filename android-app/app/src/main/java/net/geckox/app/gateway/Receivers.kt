package net.geckox.app.gateway

import android.app.Activity
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.provider.Telephony
import android.telephony.SmsManager
import android.telephony.SmsMessage
import net.geckox.app.data.Store
import org.json.JSONObject

/** "Sent" and "delivered" callbacks from the SIM, queued as reports for the website. */
class SmsStatusReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        Store.init(context)
        val key = intent.getStringExtra("key") ?: return
        val now = System.currentTimeMillis() / 1000
        when (intent.action) {
            SmsSender.ACTION_SENT -> {
                val ok = resultCode == Activity.RESULT_OK
                val error = if (ok) null else errorName(resultCode)
                Store.withTracked(key) { t ->
                    if (t.optBoolean("failed")) return@withTracked t
                    val sim = t.optString("sim")
                    if (!ok) {
                        Store.queueReport(sim, JSONObject().put("id", t.getString("id")).put("status", "failed").put("error", error).put("at", now))
                        Store.updateSim(t.getString("site"), sim) { it.copy(failedByApp = it.failedByApp + 1, lastError = error) }
                        return@withTracked null
                    }
                    val sent = t.optInt("sent") + 1
                    if (sent >= t.optInt("parts", 1)) {
                        Store.queueReport(sim, JSONObject().put("id", t.getString("id")).put("status", "sent").put("at", now))
                        Store.updateSim(t.getString("site"), sim) { it.copy(sentByApp = it.sentByApp + 1) }
                    }
                    t.put("sent", sent)
                }
            }
            SmsSender.ACTION_DELIVERED -> {
                val failed = deliveryFailed(intent)
                Store.withTracked(key) { t ->
                    if (failed) {
                        Store.queueReport(t.optString("sim"), JSONObject().put("id", t.getString("id")).put("status", "failed").put("error", "NOT_DELIVERED").put("at", now))
                        return@withTracked null
                    }
                    val delivered = t.optInt("delivered") + 1
                    if (delivered >= t.optInt("parts", 1)) {
                        Store.queueReport(t.optString("sim"), JSONObject().put("id", t.getString("id")).put("status", "delivered").put("at", now))
                        return@withTracked null
                    }
                    t.put("delivered", delivered)
                }
            }
        }
        GatewayService.poke(context)
    }

    /** GSM status: 0x00–0x1F delivered, 0x20–0x3F still trying, 0x40+ failed. Unknown formats count as delivered. */
    private fun deliveryFailed(intent: Intent): Boolean = try {
        val pdu = intent.getByteArrayExtra("pdu")
        val format = intent.getStringExtra("format")
        val msg = if (pdu == null) null else SmsMessage.createFromPdu(pdu, format)
        msg != null && format != "3gpp2" && (msg.status and 0xFF) >= 0x40
    } catch (e: Exception) {
        false
    }

    private fun errorName(code: Int) = when (code) {
        SmsManager.RESULT_ERROR_GENERIC_FAILURE -> "RESULT_ERROR_GENERIC_FAILURE"
        SmsManager.RESULT_ERROR_RADIO_OFF -> "RESULT_ERROR_RADIO_OFF"
        SmsManager.RESULT_ERROR_NULL_PDU -> "RESULT_ERROR_NULL_PDU"
        SmsManager.RESULT_ERROR_NO_SERVICE -> "RESULT_ERROR_NO_SERVICE"
        5 -> "RESULT_ERROR_LIMIT_EXCEEDED"
        6 -> "RESULT_ERROR_FDN_CHECK_FAILURE"
        7 -> "RESULT_ERROR_SHORT_CODE_NOT_ALLOWED"
        8 -> "RESULT_ERROR_SHORT_CODE_NEVER_ALLOWED"
        else -> "RESULT_ERROR_$code"
    }
}

/**
 * Incoming SMS: a reply (STOP, বন্ধ…) goes only to the website(s) that texted that number in the last 60 days.
 * Other SMS on the phone (bank, personal) never leave it.
 */
class SmsInboxReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action != Telephony.Sms.Intents.SMS_RECEIVED_ACTION) return
        Store.init(context)
        val parts = try { Telephony.Sms.Intents.getMessagesFromIntent(intent) } catch (e: Exception) { null } ?: return
        val from = parts.firstOrNull()?.originatingAddress ?: return
        val body = parts.joinToString("") { it.messageBody ?: "" }
        val at = (parts.firstOrNull()?.timestampMillis ?: System.currentTimeMillis()) / 1000
        val subscription = intent.getIntExtra("subscription", intent.getIntExtra("android.telephony.extra.SUBSCRIPTION_INDEX", -1))
        var any = false
        Store.sites.value.filter { it.hasSms && Store.sentTo(it.id, from) }.forEach { site ->
            val link = site.sims.firstOrNull { it.subscriptionId == subscription } ?: site.sims.first()
            Store.queueInbox(link.id, JSONObject().put("from", from).put("body", body.take(2000)).put("received_at", at))
            any = true
        }
        if (any) GatewayService.poke(context)
    }
}

/** Inexact alarm while on battery: wakes the gateway for its next check even in Doze, without keeping the phone awake. */
class WakeReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        Store.init(context)
        GatewayService.wakeBriefly(context)
        if (GatewayService.running == null) GatewayService.startIfNeeded(context) else GatewayService.poke(context)
    }
}

/** Starts the gateway after a restart or an app update. */
class BootReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        Store.init(context)
        GatewayService.startIfNeeded(context)
    }
}
