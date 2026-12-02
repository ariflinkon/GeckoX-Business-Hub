package net.geckox.app.gateway

import android.content.Context
import androidx.work.CoroutineWorker
import androidx.work.WorkerParameters
import net.geckox.app.GxApp
import net.geckox.app.data.AdminApi
import net.geckox.app.data.ApiException
import net.geckox.app.data.Store
import net.geckox.app.data.tr

/** New orders waiting for approval: a notification per website, at most once per new order. */
object Attention {
    suspend fun check(context: Context) {
        Store.init(context)
        Store.sites.value.filter { it.hasAdmin }.forEach { site ->
            try {
                val a = AdminApi.me(site).optJSONObject("attention") ?: return@forEach
                val last = a.optLong("last_id")
                val waiting = a.optInt("product") + a.optInt("service")
                if (last > site.lastAttentionId) {
                    Store.update(site.id) { it.copy(lastAttentionId = last) }
                    if (waiting > 0 && site.lastAttentionId > 0) {
                        GxApp.notifyOrders(context, site.id, site.name,
                            tr("$waiting টি অর্ডার অনুমোদনের অপেক্ষায়", "$waiting order(s) waiting for approval"))
                    }
                }
            } catch (e: ApiException) {
                if (e.code == "UNAUTHORIZED") Store.update(site.id) { it.copy(adminToken = null) }
            } catch (_: Exception) {
            }
        }
    }
}

/** Every 15 minutes: restart the gateway if Android stopped it, and check for new orders. */
class Watchdog(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {
    override suspend fun doWork(): Result {
        GatewayService.startIfNeeded(applicationContext)
        if (GatewayService.running == null) Attention.check(applicationContext)
        return Result.success()
    }
}
