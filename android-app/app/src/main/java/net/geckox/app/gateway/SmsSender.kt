package net.geckox.app.gateway

import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import net.geckox.app.data.Site
import net.geckox.app.data.SimLink
import net.geckox.app.data.Store
import org.json.JSONObject

/**
 * Hands one message to the SIM. Each part gets a "sent" and a "delivered" callback (SmsStatusReceiver); the message is
 * reported sent when every part went out, failed on the first failed part, delivered when every part arrived.
 */
object SmsSender {
    const val ACTION_SENT = "net.geckox.app.SMS_SENT"
    const val ACTION_DELIVERED = "net.geckox.app.SMS_DELIVERED"

    fun send(context: Context, site: Site, sim: SimLink, id: String, to: String, body: String) {
        val sm = Sims.smsManager(context, sim.subscriptionId)
        val parts = sm.divideMessage(body)
        val key = sim.id + "|" + id
        Store.track(key, JSONObject().put("site", site.id).put("sim", sim.id).put("id", id).put("parts", parts.size).put("sent", 0).put("delivered", 0)
            .put("t", System.currentTimeMillis()))
        Store.rememberNumber(site.id, to)

        val flags = PendingIntent.FLAG_UPDATE_CURRENT or (if (Build.VERSION.SDK_INT >= 23) PendingIntent.FLAG_IMMUTABLE else 0)
        fun pi(action: String, part: Int): PendingIntent {
            val i = Intent(context, SmsStatusReceiver::class.java).setAction(action)
                .setData(Uri.parse("gx://sms/" + Uri.encode(sim.id) + "/" + Uri.encode(id) + "/" + part + "/" + action.takeLast(4)))
                .putExtra("key", key)
            return PendingIntent.getBroadcast(context, 0, i, flags)
        }
        val sent = ArrayList((0 until parts.size).map { pi(ACTION_SENT, it) })
        val delivered = ArrayList((0 until parts.size).map { pi(ACTION_DELIVERED, it) })
        if (parts.size > 1) {
            sm.sendMultipartTextMessage(to, null, parts, sent, delivered)
        } else {
            sm.sendTextMessage(to, null, body, sent[0], delivered[0])
        }
    }
}
