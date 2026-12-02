package net.geckox.app.ui

import android.Manifest
import android.annotation.SuppressLint
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.os.PowerManager
import android.provider.Settings
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Add
import androidx.compose.material.icons.outlined.QrCodeScanner
import androidx.compose.material.icons.outlined.Settings
import androidx.compose.material3.Button
import androidx.compose.material3.ExtendedFloatingActionButton
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.LifecycleResumeEffect
import kotlinx.coroutines.delay
import net.geckox.app.data.Site
import net.geckox.app.data.Store
import net.geckox.app.data.tr
import net.geckox.app.gateway.GatewayService
import net.geckox.app.gateway.Sims

fun smsPermissions(): Array<String> = buildList {
    add(Manifest.permission.SEND_SMS); add(Manifest.permission.RECEIVE_SMS); add(Manifest.permission.READ_PHONE_STATE)
    if (Build.VERSION.SDK_INT >= 33) add(Manifest.permission.POST_NOTIFICATIONS)
}.toTypedArray()

fun ignoresBattery(context: Context): Boolean =
    (context.getSystemService(Context.POWER_SERVICE) as PowerManager).isIgnoringBatteryOptimizations(context.packageName)

@SuppressLint("BatteryLife")
fun askBattery(context: Context) {
    try {
        context.startActivity(Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, Uri.parse("package:" + context.packageName)))
    } catch (_: Exception) {
        context.startActivity(Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS))
    }
}

@Composable
fun HomeScreen(nav: Nav, sites: List<Site>, openApprovals: (String) -> Unit) {
    val context = LocalContext.current
    val prefs by Store.prefs.collectAsState()
    var tick by remember { mutableIntStateOf(0) }
    LifecycleResumeEffect(Unit) {
        tick++
        onPauseOrDispose { }
    }
    // Refresh the "last contact" times while the screen is open.
    LaunchedEffect(Unit) { while (true) { delay(15_000); tick++ } }
    val perms = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) {
        tick++
        GatewayService.startIfNeeded(context)
    }
    val hasSms = sites.any { it.hasSms }
    val missing = remember(tick, sites.size) { smsPermissions().filterNot { Sims.has(context, it) } }
    val battery = remember(tick) { ignoresBattery(context) }

    GxScaffold(
        title = "GeckoX",
        actions = {
            IconButton(onClick = { nav.push(Route.AddSite) }) { Icon(Icons.Outlined.QrCodeScanner, tr("ওয়েবসাইট যোগ করুন", "Add website")) }
            IconButton(onClick = { nav.push(Route.Settings) }) { Icon(Icons.Outlined.Settings, tr("সেটিংস", "Settings")) }
        },
        fab = {
            if (sites.isNotEmpty()) ExtendedFloatingActionButton(onClick = { nav.push(Route.AddSite) }, icon = { Icon(Icons.Outlined.Add, null) },
                text = { Text(tr("ওয়েবসাইট", "Website")) })
        },
    ) { pad ->
        if (sites.isEmpty()) {
            Column(Modifier.padding(pad).fillMaxSize(), verticalArrangement = Arrangement.Center) {
                Empty(
                    tr("কোনো ওয়েবসাইট যুক্ত নেই", "No website connected"),
                    tr("ওয়েবসাইটের অ্যাডমিনে Settings → Mobile app → Connect a phone চাপুন, তারপর এখানে QR স্ক্যান করুন। একাধিক ওয়েবসাইট যুক্ত করা যায়।",
                        "In your website admin open Settings → Mobile app → Connect a phone, then scan the QR here. You can connect several websites."),
                ) {
                    Button(onClick = { nav.push(Route.AddSite) }) {
                        Icon(Icons.Outlined.QrCodeScanner, null); Spacer(Modifier.width(8.dp)); Text(tr("QR স্ক্যান করে যুক্ত করুন", "Scan QR to connect"))
                    }
                }
            }
            return@GxScaffold
        }
        LazyColumn(Modifier.padding(pad).fillMaxSize(), contentPadding = ScreenPadding, verticalArrangement = Arrangement.spacedBy(12.dp)) {
            if (hasSms) {
                item {
                    Block {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Column(Modifier.weight(1f)) {
                                Text(tr("SMS পাঠানো", "Send SMS"), style = MaterialTheme.typography.titleMedium)
                                Text(
                                    if (prefs.gatewayOn) tr("চালু: ওয়েবসাইটের SMS এই ফোনের সিম দিয়ে যাচ্ছে", "On: websites' SMS go out through this phone's SIM")
                                    else tr("বন্ধ: কোনো SMS পাঠানো হচ্ছে না", "Off: no SMS is sent"),
                                    style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                            }
                            Switch(checked = prefs.gatewayOn, onCheckedChange = {
                                Store.setPrefs(prefs.copy(gatewayOn = it))
                                GatewayService.startIfNeeded(context)
                            })
                        }
                    }
                }
                if (missing.isNotEmpty()) item {
                    Warning(tr("SMS পাঠাতে ও STOP উত্তর পেতে অনুমতি দরকার", "Permission needed to send SMS and get STOP replies"), tr("অনুমতি দিন", "Allow")) {
                        perms.launch(smsPermissions())
                    }
                }
                if (!battery) item {
                    Warning(tr("ব্যাটারি সেভার অ্যাপ বন্ধ করে দিতে পারে। এই অ্যাপকে বাদ দিন।", "Battery saver may stop the app. Exclude this app."), tr("ঠিক করুন", "Fix")) {
                        askBattery(context)
                    }
                }
            }
            items(sites, key = { it.id }) { s -> SiteCard(s, tick, onOpen = { nav.push(Route.SiteDetail(s.id)) }, onApprovals = { openApprovals(s.id) }) }
        }
    }
}

@Composable
private fun Warning(text: String, button: String, onClick: () -> Unit) {
    Surface(shape = RoundedCornerShape(18.dp), color = Warn.copy(alpha = 0.12f), modifier = Modifier.fillMaxWidth()) {
        Row(Modifier.padding(horizontal = 16.dp, vertical = 12.dp), verticalAlignment = Alignment.CenterVertically) {
            Text(text, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
            FilledTonalButton(onClick = onClick, modifier = Modifier.padding(start = 8.dp)) { Text(button) }
        }
    }
}

@Composable
private fun SiteCard(s: Site, @Suppress("UNUSED_PARAMETER") tick: Int, onOpen: () -> Unit, onApprovals: () -> Unit) {
    val prefs by Store.prefs.collectAsState()
    Surface(shape = RoundedCornerShape(18.dp), color = MaterialTheme.colorScheme.surfaceContainerLow, modifier = Modifier.fillMaxWidth().clickable(onClick = onOpen)) {
        Column(Modifier.padding(16.dp)) {
            Text(s.name, style = MaterialTheme.typography.titleMedium)
            Text(s.host, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Row(Modifier.padding(top = 10.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                if (s.hasAdmin) Pill(tr("অর্ডার ও রিপোর্ট", "Orders & reports"), MaterialTheme.colorScheme.primary)
                if (s.hasSms) {
                    val (label, color) = when {
                        !prefs.gatewayOn || s.paused -> tr("SMS বন্ধ", "SMS paused") to Warn
                        !s.serverEnabled -> tr("ওয়েবসাইটে বন্ধ", "Off on website") to Warn
                        s.lastError != null -> tr("SMS: সমস্যা", "SMS: problem") to Bad
                        else -> tr("SMS চালু", "SMS on") to Good
                    }
                    Pill(label, color)
                }
            }
            if (s.hasSms) {
                Row(Modifier.padding(top = 12.dp)) {
                    Stat(tr("আজ পাঠানো", "Sent today"), if (s.perDay > 0) "${s.sentToday} / ${s.perDay}" else "${s.sentToday}", Modifier.weight(1f))
                    Stat(tr("কিউতে", "In queue"), "${s.queued}", Modifier.weight(1f))
                    Stat(tr("শেষ যোগাযোগ", "Last contact"), Fmt.ago(s.lastContactAt), Modifier.weight(1.3f))
                }
                if (s.lastError != null) Text(s.lastError, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(top = 8.dp))
            }
            if (s.hasAdmin) {
                FilledTonalButton(onClick = onApprovals, modifier = Modifier.padding(top = 12.dp)) { Text(tr("অনুমোদন বাকি অর্ডার দেখুন", "Orders waiting for approval")) }
            }
            if (!s.hasAdmin && !s.hasSms) Text(tr("বিচ্ছিন্ন। আবার যুক্ত করতে QR স্ক্যান করুন।", "Disconnected. Scan a QR to connect again."),
                style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(top = 8.dp))
        }
    }
}

@Composable
private fun Stat(label: String, value: String, modifier: Modifier) {
    Column(modifier) {
        Text(label, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Text(value, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
    }
}
