package net.geckox.app.gateway

import android.Manifest
import android.annotation.SuppressLint
import android.content.Context
import android.content.pm.PackageManager
import android.os.Build
import android.telephony.SmsManager
import android.telephony.SubscriptionManager
import android.telephony.TelephonyManager
import androidx.core.content.ContextCompat

data class Sim(val subscriptionId: Int, val slot: Int, val label: String)

object Sims {
    fun has(context: Context, permission: String) = ContextCompat.checkSelfPermission(context, permission) == PackageManager.PERMISSION_GRANTED

    /** Active SIMs (needs READ_PHONE_STATE). Empty when unknown: the phone's default SMS SIM is used. */
    @SuppressLint("MissingPermission")
    fun list(context: Context): List<Sim> {
        if (Build.VERSION.SDK_INT < 22 || !has(context, Manifest.permission.READ_PHONE_STATE)) return emptyList()
        return try {
            val sm = context.getSystemService(SubscriptionManager::class.java) ?: return emptyList()
            sm.activeSubscriptionInfoList.orEmpty().map {
                Sim(it.subscriptionId, it.simSlotIndex, "SIM ${it.simSlotIndex + 1} · ${it.carrierName ?: it.displayName ?: ""}".trim().trimEnd('·', ' '))
            }
        } catch (e: Exception) {
            emptyList()
        }
    }

    fun operator(context: Context, subscriptionId: Int): String? = try {
        val tm = context.getSystemService(TelephonyManager::class.java)
        val t = if (subscriptionId >= 0 && Build.VERSION.SDK_INT >= 24) tm.createForSubscriptionId(subscriptionId) else tm
        t.networkOperatorName?.takeIf { it.isNotBlank() } ?: t.simOperatorName?.takeIf { it.isNotBlank() }
    } catch (e: Exception) {
        null
    }

    @Suppress("DEPRECATION")
    fun smsManager(context: Context, subscriptionId: Int): SmsManager {
        if (Build.VERSION.SDK_INT >= 31) {
            val base = context.getSystemService(SmsManager::class.java)
            return if (subscriptionId >= 0) base.createForSubscriptionId(subscriptionId) else base
        }
        return if (subscriptionId >= 0 && Build.VERSION.SDK_INT >= 22) SmsManager.getSmsManagerForSubscriptionId(subscriptionId) else SmsManager.getDefault()
    }
}
