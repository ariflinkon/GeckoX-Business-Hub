package net.geckox.app.ui

import android.content.Intent
import android.os.Bundle
import android.os.SystemClock
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.biometric.BiometricManager
import androidx.biometric.BiometricManager.Authenticators.BIOMETRIC_WEAK
import androidx.biometric.BiometricManager.Authenticators.DEVICE_CREDENTIAL
import androidx.biometric.BiometricPrompt
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.key
import androidx.compose.runtime.mutableStateOf
import androidx.core.content.ContextCompat
import net.geckox.app.data.Store
import net.geckox.app.data.tr
import net.geckox.app.gateway.GatewayService

class MainActivity : AppCompatActivity() {
    /** Business data is behind the phone's own screen lock (fingerprint, PIN or pattern) when that is switched on. */
    val locked = mutableStateOf(false)
    private var stoppedAt = 0L
    val openRequest = mutableStateOf<String?>(null)

    override fun onCreate(savedInstanceState: Bundle?) {
        enableEdgeToEdge()
        super.onCreate(savedInstanceState)
        Store.init(this)
        locked.value = needsLock()
        openRequest.value = intent?.getStringExtra("open")
        setContent {
            val prefs by Store.prefs.collectAsState()
            val dark = when (prefs.theme) { "dark" -> true; "light" -> false; else -> isSystemInDarkTheme() }
            GxTheme(dark) {
                key(prefs.lang) { AppRoot(this) }
            }
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        openRequest.value = intent.getStringExtra("open")
    }

    override fun onStart() {
        super.onStart()
        if (stoppedAt > 0 && SystemClock.elapsedRealtime() - stoppedAt > 60_000 && needsLock()) locked.value = true
        GatewayService.startIfNeeded(this)
    }

    override fun onStop() {
        super.onStop()
        stoppedAt = SystemClock.elapsedRealtime()
    }

    fun canLock(): Boolean = BiometricManager.from(this).canAuthenticate(BIOMETRIC_WEAK or DEVICE_CREDENTIAL) == BiometricManager.BIOMETRIC_SUCCESS

    private fun needsLock() = Store.prefs.value.lock && Store.sites.value.any { it.hasAdmin } && canLock()

    fun unlock() {
        if (!canLock()) {
            locked.value = false
            return
        }
        val prompt = BiometricPrompt(this, ContextCompat.getMainExecutor(this), object : BiometricPrompt.AuthenticationCallback() {
            override fun onAuthenticationSucceeded(result: BiometricPrompt.AuthenticationResult) {
                locked.value = false
            }
        })
        prompt.authenticate(
            BiometricPrompt.PromptInfo.Builder()
                .setTitle(tr("GeckoX খুলুন", "Unlock GeckoX"))
                .setSubtitle(tr("ফোনের লক দিয়ে নিশ্চিত করুন", "Use your phone's screen lock"))
                .setAllowedAuthenticators(BIOMETRIC_WEAK or DEVICE_CREDENTIAL)
                .build(),
        )
    }
}
