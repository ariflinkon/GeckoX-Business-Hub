package net.geckox.app

import android.app.Application
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.work.ExistingPeriodicWorkPolicy
import androidx.work.PeriodicWorkRequestBuilder
import androidx.work.WorkManager
import net.geckox.app.data.Store
import net.geckox.app.gateway.GatewayService
import net.geckox.app.gateway.Watchdog
import net.geckox.app.ui.MainActivity
import java.util.concurrent.TimeUnit

class GxApp : Application() {
    override fun onCreate() {
        super.onCreate()
        Store.init(this)
        if (Build.VERSION.SDK_INT >= 26) {
            val nm = getSystemService(NotificationManager::class.java)
            nm.createNotificationChannel(NotificationChannel(CHANNEL_GATEWAY, "SMS gateway", NotificationManager.IMPORTANCE_LOW))
            nm.createNotificationChannel(NotificationChannel(CHANNEL_ORDERS, "Orders", NotificationManager.IMPORTANCE_HIGH))
            nm.createNotificationChannel(NotificationChannel(CHANNEL_PROBLEMS, "Problems", NotificationManager.IMPORTANCE_DEFAULT))
        }
        WorkManager.getInstance(this).enqueueUniquePeriodicWork(
            "gx-watchdog", ExistingPeriodicWorkPolicy.KEEP, PeriodicWorkRequestBuilder<Watchdog>(15, TimeUnit.MINUTES).build(),
        )
        GatewayService.startIfNeeded(this)
    }

    companion object {
        const val CHANNEL_GATEWAY = "gateway"
        const val CHANNEL_ORDERS = "orders"
        const val CHANNEL_PROBLEMS = "problems"

        private fun show(context: Context, channel: String, id: Int, title: String, text: String, extra: String?) {
            val intent = Intent(context, MainActivity::class.java).putExtra("open", extra).addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP)
            val pi = PendingIntent.getActivity(context, id, intent, PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT)
            val n = NotificationCompat.Builder(context, channel).setSmallIcon(R.drawable.ic_notify)
                .setContentTitle(title).setContentText(text).setAutoCancel(true).setContentIntent(pi)
                .setPriority(if (channel == CHANNEL_ORDERS) NotificationCompat.PRIORITY_HIGH else NotificationCompat.PRIORITY_DEFAULT).build()
            try {
                NotificationManagerCompat.from(context).notify(id, n)
            } catch (_: SecurityException) {
            }
        }

        fun notifyOrders(context: Context, siteId: String, siteName: String, text: String) =
            show(context, CHANNEL_ORDERS, 1000 + (siteId.hashCode() and 0xFFF), siteName, text, "orders:$siteId")

        fun notifyProblem(context: Context, siteId: String, title: String, text: String) =
            show(context, CHANNEL_PROBLEMS, 5000 + (siteId.hashCode() and 0xFFF), title, text, null)
    }
}
