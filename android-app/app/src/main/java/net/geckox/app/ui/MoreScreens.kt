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
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Language
import androidx.compose.material.icons.outlined.People
import androidx.compose.material.icons.outlined.QrCodeScanner
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.LifecycleResumeEffect
import kotlinx.coroutines.delay
import net.geckox.app.BuildConfig
import net.geckox.app.data.AdminApi
import net.geckox.app.data.Site
import net.geckox.app.data.Store
import net.geckox.app.data.str
import net.geckox.app.data.tr
import net.geckox.app.gateway.GatewayService
import net.geckox.app.gateway.Sims
import org.json.JSONObject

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

/** More: the SMS gateway (switch, warnings, every SIM), websites, customers, settings. */
@Composable
fun MoreScreen(nav: Nav, site: Site?, activity: MainActivity) {
    val context = LocalContext.current
    val sites by Store.sites.collectAsState()
    val prefs by Store.prefs.collectAsState()
    var tick by remember { mutableIntStateOf(0) }
    LifecycleResumeEffect(Unit) {
        tick++
        onPauseOrDispose { }
    }
    // Refresh the "last contact" times while the page is open.
    LaunchedEffect(Unit) { while (true) { delay(15_000); tick++ } }
    val perms = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) {
        tick++
        GatewayService.startIfNeeded(context)
    }
    val smsSites = sites.filter { it.hasSms }
    val missing = remember(tick, sites.size) { smsPermissions().filterNot { Sims.has(context, it) } }
    val battery = remember(tick) { ignoresBattery(context) }
    val g = gutter()

    GxScaffold(
        title = tr("আরও", "More"),
        actions = { IconButton(onClick = { nav.push(Route.AddSite) }) { Icon(Icons.Outlined.QrCodeScanner, tr("ওয়েবসাইট যোগ করুন", "Add website")) } },
    ) { pad ->
        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState())) {
            Centered {
                Column(Modifier.padding(horizontal = g).padding(top = 4.dp, bottom = 40.dp), verticalArrangement = Arrangement.spacedBy(28.dp)) {
                    Columns2(
                        left = {
                            Section(tr("SMS গেটওয়ে", "SMS gateway")) {
                                val sims = smsSites.flatMap { it.sims }
                                Row(Modifier.fillMaxWidth().clip(Corner).background(MaterialTheme.colorScheme.surfaceContainerLow).padding(16.dp),
                                    verticalAlignment = Alignment.CenterVertically) {
                                    Column(Modifier.weight(1f)) {
                                        Text(if (prefs.gatewayOn) tr("চালু", "On") else tr("বন্ধ", "Off"), style = NumStyle)
                                        Text(
                                            if (smsSites.isEmpty()) tr("কোনো ওয়েবসাইটের SMS এই ফোন পাঠায় না", "This phone sends no website's SMS")
                                            else tr("${smsSites.size}টি ওয়েবসাইট · ${sims.size}টি সিম · আজ ${sims.sumOf { it.sentToday }} SMS",
                                                "${smsSites.size} website(s) · ${sims.size} SIM(s) · ${sims.sumOf { it.sentToday }} SMS today"),
                                            style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        )
                                    }
                                    Switch(checked = prefs.gatewayOn, onCheckedChange = {
                                        Store.setPrefs(prefs.copy(gatewayOn = it))
                                        GatewayService.startIfNeeded(context)
                                    })
                                }
                                if (smsSites.isNotEmpty() && missing.isNotEmpty()) Warning(tr("SMS পাঠাতে ও STOP উত্তর পেতে অনুমতি দরকার", "Permission needed to send SMS and get STOP replies"),
                                    tr("অনুমতি দিন", "Allow")) { perms.launch(smsPermissions()) }
                                if (smsSites.isNotEmpty() && !battery) Warning(tr("ব্যাটারি সেভার অ্যাপ বন্ধ করে দিতে পারে। এই অ্যাপকে বাদ দিন।", "Battery saver may stop the app. Exclude this app."),
                                    tr("ঠিক করুন", "Fix")) { askBattery(context) }
                                smsSites.forEach { s ->
                                    Text(s.name, style = MaterialTheme.typography.labelLarge, color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        modifier = Modifier.padding(top = 16.dp, bottom = 2.dp))
                                    s.sims.forEachIndexed { i, sim ->
                                        val (state, color) = simState(sim, prefs.gatewayOn)
                                        ListRow(
                                            sim.label ?: sim.deviceName ?: tr("ডিফল্ট সিম", "Default SIM"),
                                            (sim.note ?: sim.lastError) ?: tr("শেষ যোগাযোগ ${Fmt.ago(sim.lastContactAt)} · কিউতে ${sim.queued}",
                                                "Last contact ${Fmt.ago(sim.lastContactAt)} · ${sim.queued} queued"),
                                            divider = i < s.sims.lastIndex, chevron = true,
                                            leading = { Status("", color) },
                                            onClick = { nav.push(Route.SiteDetail(s.id)) },
                                        ) {
                                            Column(horizontalAlignment = Alignment.End) {
                                                Text(if (sim.perDay > 0) "${sim.sentToday}/${sim.perDay}" else "${sim.sentToday}", style = MaterialTheme.typography.titleSmall)
                                                Text(state, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                            }
                                        }
                                    }
                                }
                                Text(tr("ব্যাটারি বাঁচাতে: SMS না থাকলে ফোন ঘুমায়, ফাঁকা কিউ ধীরে ধীরে কম চেক হয়, ফোন গরম বা চার্জ ১৫%-এর কম হলে পাঠানো থামে।",
                                    "Battery saving: the phone sleeps when there is nothing to send, an empty queue is checked less often, and sending pauses when the phone is hot or below 15%."),
                                    style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 12.dp))
                            }
                            Section(tr("ওয়েবসাইট", "Websites"), action = { GxText(tr("+ যোগ করুন", "+ Add"), { nav.push(Route.AddSite) }) }) {
                                if (sites.isEmpty()) Muted(tr("কোনো ওয়েবসাইট যুক্ত নেই", "No website connected"))
                                sites.forEachIndexed { i, s ->
                                    ListRow(s.name, listOfNotNull(s.host, if (s.hasAdmin) tr("অর্ডার ও রিপোর্ট", "orders & reports") else null,
                                        if (s.hasSms) tr("${s.sims.size}টি সিম", "${s.sims.size} SIM(s)") else null).joinToString(" · "),
                                        divider = i < sites.lastIndex, chevron = true,
                                        leading = { Icon(Icons.Outlined.Language, null, tint = MaterialTheme.colorScheme.onSurfaceVariant) },
                                        onClick = { nav.push(Route.SiteDetail(s.id)) })
                                }
                            }
                        },
                        right = {
                            if (site != null) Section(tr("ব্যবসা", "Business")) {
                                ListRow(tr("কাস্টমার", "Customers"), tr("সব ক্লায়েন্ট, কে কত কিনেছেন", "All clients and what they bought"), divider = false, chevron = true,
                                    leading = { Icon(Icons.Outlined.People, null, tint = MaterialTheme.colorScheme.onSurfaceVariant) },
                                    onClick = { nav.push(Route.Customers(site.id)) })
                            }
                            SettingsSection(activity)
                            Text("GeckoX " + BuildConfig.VERSION_NAME, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        },
                    )
                }
            }
        }
    }
}

@Composable
private fun Warning(text: String, button: String, onClick: () -> Unit) {
    Row(Modifier.fillMaxWidth().padding(top = 8.dp).clip(Corner).background(Warn.copy(alpha = 0.12f)).padding(horizontal = 14.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically) {
        Text(text, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
        GxTonal(button, onClick, Modifier.padding(start = 8.dp))
    }
}

@Composable
private fun SettingsSection(activity: MainActivity) {
    val prefs by Store.prefs.collectAsState()
    Section(tr("সেটিংস", "Settings")) {
        Text(tr("থিম", "Theme"), style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(bottom = 6.dp))
        ChipRow(listOf("system" to tr("ফোনের মতো", "Like the phone"), "light" to tr("লাইট", "Light"), "dark" to tr("ডার্ক", "Dark")), prefs.theme,
            { Store.setPrefs(prefs.copy(theme = it)) }, padding = 0.dp)
        Text(tr("ভাষা", "Language"), style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.padding(top = 14.dp, bottom = 6.dp))
        ChipRow(listOf("bn" to "বাংলা", "en" to "English"), prefs.lang, { Store.setPrefs(prefs.copy(lang = it)) }, padding = 0.dp)
        Spacer(Modifier.height(8.dp))
        Toggle(tr("ফোনের লক দিয়ে খুলুন", "Open with the phone's lock"),
            if (activity.canLock()) tr("অর্ডার ও রিপোর্ট দেখতে আঙুলের ছাপ/পিন লাগবে", "Fingerprint or PIN needed to see orders and reports")
            else tr("ফোনে স্ক্রিন লক চালু নেই", "This phone has no screen lock"), prefs.lock) { Store.setPrefs(prefs.copy(lock = it)) }
        Toggle(tr("চার্জে থাকলে দ্রুত পাঠান", "Faster while charging"),
            tr("চার্জে থাকলে ফোন জেগে থাকে, SMS সাথে সাথে যায়। ব্যাটারিতে থাকলে ফোন ঘুমায় ও কম চেক করে।",
                "While charging the phone stays awake and SMS go out at once. On battery it sleeps and checks less often."),
            prefs.fastWhenCharging, divider = false) { Store.setPrefs(prefs.copy(fastWhenCharging = it)); GatewayService.poke(activity) }
    }
}

@Composable
private fun Toggle(title: String, sub: String, checked: Boolean, divider: Boolean = true, onChange: (Boolean) -> Unit) {
    ListRow(title, sub, divider = divider) { Switch(checked = checked, onCheckedChange = onChange) }
}

/** Customer accounts: what each bought; tap for their orders. */
@Composable
fun CustomersScreen(nav: Nav, siteId: String) {
    val site = Store.site(siteId) ?: return
    var query by remember { mutableStateOf("") }
    var applied by remember { mutableStateOf("") }
    var sort by remember { mutableStateOf("new") }
    val rows = remember(applied, sort) { mutableStateListOf<JSONObject>() }
    var page by remember(applied, sort) { mutableIntStateOf(1) }
    var more by remember(applied, sort) { mutableStateOf(false) }
    var total by remember(applied, sort) { mutableIntStateOf(0) }
    val load = rememberLoad(applied, sort, page) {
        val r = AdminApi.customers(site, applied.ifBlank { null }, page, if (sort == "revenue") "revenue" else null)
        if (page == 1) rows.clear()
        rows.addAll(r.optJSONArray("customers").objects())
        more = r.optBoolean("has_more"); total = r.optInt("total")
        r
    }
    val g = gutter()
    GxScaffold(title = tr("কাস্টমার", "Customers"), subtitle = site.name, onBack = { nav.back() }) { pad ->
        LazyColumn(Modifier.padding(pad).fillMaxSize(), contentPadding = PaddingValues(bottom = 32.dp)) {
            item {
                Centered {
                    Column(Modifier.padding(horizontal = g)) {
                        OutlinedTextField(query, { query = it }, singleLine = true, leadingIcon = { Icon(Icons.Outlined.Search, null) }, shape = SmallCorner,
                            placeholder = { Text(tr("নাম, ফোন, ইমেইল, প্রতিষ্ঠান", "Name, phone, e-mail, business")) },
                            keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search), keyboardActions = KeyboardActions(onSearch = { applied = query.trim() }),
                            modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp))
                        Tabs(listOf("new" to tr("নতুন আগে", "Newest"), "revenue" to tr("বেশি কেনা আগে", "Top buyers")), sort, { sort = it }, Modifier.padding(top = 6.dp))
                        Text(tr("মোট $total জন", "$total in total"), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.padding(top = 12.dp))
                    }
                }
            }
            itemsIndexed(rows, key = { _, c -> c.optLong("id") }) { i, c ->
                Centered {
                    Box(Modifier.padding(horizontal = g)) {
                        ListRow(
                            c.str("name") ?: "—",
                            listOfNotNull(c.str("phone"), c.str("email"), c.str("company")).joinToString(" · ") + "\n" +
                                tr("${c.optInt("orders")} টি পেইড অর্ডার", "${c.optInt("orders")} paid order(s)") +
                                (if (c.optLong("last_order_at") > 0) " · " + tr("শেষ ", "last ") + Fmt.day(c.optLong("last_order_at")) else ""),
                            divider = i < rows.lastIndex,
                            onClick = { nav.push(Route.CustomerOrders(site.id, c.optLong("id"), c.str("name") ?: c.optString("email"))) },
                        ) { Text(Fmt.money(c.optDouble("revenue")), style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold, maxLines = 1, overflow = TextOverflow.Clip) }
                    }
                }
            }
            when {
                load.loading -> item { Loading() }
                load.error != null -> item { ErrorBox(load.error!!) { load.reload() } }
                rows.isEmpty() -> item { Empty(tr("কোনো কাস্টমার নেই", "No customers")) }
                more -> item { Centered { Box(Modifier.padding(g)) { GxOutlined(tr("আরও দেখুন", "Load more"), { page++ }, Modifier.fillMaxWidth()) } } }
            }
        }
    }
}
