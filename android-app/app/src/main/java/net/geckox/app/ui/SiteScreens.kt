package net.geckox.app.ui

import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Add
import androidx.compose.material.icons.outlined.QrCodeScanner
import androidx.compose.material.icons.outlined.SimCard
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardCapitalization
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import com.journeyapps.barcodescanner.ScanContract
import com.journeyapps.barcodescanner.ScanOptions
import kotlinx.coroutines.launch
import net.geckox.app.data.AdminApi
import net.geckox.app.data.ApiException
import net.geckox.app.data.Invite
import net.geckox.app.data.Pairing
import net.geckox.app.data.SimLink
import net.geckox.app.data.Site
import net.geckox.app.data.Store
import net.geckox.app.data.normalizeServer
import net.geckox.app.data.tr
import net.geckox.app.gateway.GatewayService
import net.geckox.app.gateway.Sim
import net.geckox.app.gateway.Sims

/** Add a website: scan the admin's QR (or type the address and code). */
@Composable
fun AddSiteScreen(nav: Nav) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var server by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var pending by remember { mutableStateOf<Pair<Invite, Boolean>?>(null) }
    var sims by remember { mutableStateOf(Sims.list(context)) }
    var simId by remember { mutableIntStateOf(sims.firstOrNull()?.subscriptionId ?: -1) }

    fun go(invite: Invite, typed: Boolean) {
        busy = true; error = null
        scope.launch {
            try {
                Pairing.connect(context, invite, sims.firstOrNull { it.subscriptionId == simId }, typed)
                GatewayService.startIfNeeded(context)
                if (!ignoresBattery(context) && Store.sites.value.any { it.hasSms }) askBattery(context)
                nav.back()
            } catch (e: ApiException) {
                error = if (e.code == "BAD_CODE") tr("কোডটি ভুল বা মেয়াদ শেষ। অ্যাডমিনে নতুন QR দেখান।", "The code is wrong or expired. Show a new QR in the admin.") else friendly(e)
            } catch (e: Exception) {
                error = e.message
            }
            busy = false
        }
    }

    // SMS needs its permissions before pairing (the SIM list needs READ_PHONE_STATE).
    val perms = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) {
        sims = Sims.list(context)
        if (simId < 0) simId = sims.firstOrNull()?.subscriptionId ?: -1
        pending?.let { (inv, typed) -> if (sims.size <= 1) { pending = null; go(inv, typed) } }
    }
    fun start(invite: Invite, typed: Boolean) {
        val needsSms = invite.smsCode != null || typed
        if (needsSms && smsPermissions().any { !Sims.has(context, it) }) {
            pending = invite to typed
            perms.launch(smsPermissions())
        } else if (needsSms && sims.size > 1) {
            pending = invite to typed
        } else go(invite, typed)
    }

    val scanner = rememberLauncherForActivityResult(ScanContract()) { result ->
        val text = result.contents ?: return@rememberLauncherForActivityResult
        val invite = Pairing.parseQr(text)
        if (invite == null) error = tr("এটা GeckoX-এর QR না। অ্যাডমিনের Outreach → Channel Settings → SMS → Connect a phone-এর QR স্ক্যান করুন।",
            "This is not a GeckoX QR. Scan the one in the admin under Outreach → Channel Settings → SMS → Connect a phone.")
        else start(invite, false)
    }

    GxScaffold(title = tr("ওয়েবসাইট যোগ করুন", "Add website"), onBack = { nav.back() }) { pad ->
        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState())) {
            Centered(maxWidth = 560.dp) {
                Column(Modifier.padding(horizontal = gutter(), vertical = 8.dp), verticalArrangement = Arrangement.spacedBy(14.dp)) {
                    Text(tr("ওয়েবসাইটের অ্যাডমিনে Outreach → Channel Settings → SMS → Connect a phone চাপুন, তারপর QR স্ক্যান করুন। একাধিক ওয়েবসাইট যুক্ত করা যায়।",
                        "In the website admin open Outreach → Channel Settings → SMS → Connect a phone, then scan the QR. You can connect several websites."),
                        style = MaterialTheme.typography.bodyLarge)
                    GxButton(tr("QR স্ক্যান করুন", "Scan QR"), {
                        scanner.launch(ScanOptions().setDesiredBarcodeFormats(ScanOptions.QR_CODE).setBeepEnabled(false).setOrientationLocked(false)
                            .setPrompt(tr("GeckoX QR কোডটি ফ্রেমের মধ্যে রাখুন", "Point at the GeckoX QR code")))
                    }, Modifier.fillMaxWidth().height(52.dp), enabled = !busy, icon = { Icon(Icons.Outlined.QrCodeScanner, null) })
                    Text(tr("অথবা হাতে লিখুন", "Or type it"), style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(top = 12.dp))
                    OutlinedTextField(server, { server = it }, label = { Text(tr("ওয়েবসাইটের ঠিকানা", "Website address")) }, placeholder = { Text("geckox.net") },
                        singleLine = true, shape = SmallCorner, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Uri), modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(code, { code = it.uppercase() }, label = { Text(tr("কোড", "Code")) }, placeholder = { Text("A7KD-RY8V") },
                        singleLine = true, shape = SmallCorner, keyboardOptions = KeyboardOptions(capitalization = KeyboardCapitalization.Characters), modifier = Modifier.fillMaxWidth())
                    GxOutlined(tr("যুক্ত করুন", "Connect"), { start(Invite(normalizeServer(server), code.trim(), null), true) }, Modifier.fillMaxWidth(),
                        enabled = !busy && server.isNotBlank() && code.length >= 8)
                    if (busy) LinearProgressIndicator(Modifier.fillMaxWidth())
                    error?.let { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodyMedium) }
                }
            }
        }
    }

    // Two SIMs: ask which one sends this website's SMS (more can be added later on the website's page).
    val p = pending
    if (p != null && sims.size > 1 && smsPermissions().none { !Sims.has(context, it) }) {
        AlertDialog(
            onDismissRequest = { pending = null },
            shape = Corner,
            title = { Text(tr("কোন সিম দিয়ে SMS যাবে?", "Which SIM sends the SMS?")) },
            text = {
                Column {
                    SimChoice(sims, simId) { simId = it }
                    Text(tr("পরে ওয়েবসাইটের পাতা থেকে আরও সিম যোগ করতে পারবেন।", "You can add more SIMs later on the website's page."),
                        style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 8.dp))
                }
            },
            confirmButton = { GxText(tr("ঠিক আছে", "OK"), { pending = null; go(p.first, p.second) }) },
            dismissButton = { GxText(tr("বাতিল", "Cancel"), { pending = null }) },
        )
    }
}

@Composable
fun SimChoice(sims: List<Sim>, selected: Int, onPick: (Int) -> Unit) {
    Column {
        sims.forEach { sim ->
            Row(Modifier.fillMaxWidth().clickable { onPick(sim.subscriptionId) }.padding(vertical = 4.dp), verticalAlignment = Alignment.CenterVertically) {
                RadioButton(selected = sim.subscriptionId == selected, onClick = { onPick(sim.subscriptionId) })
                Text(sim.label, style = MaterialTheme.typography.bodyLarge)
            }
        }
    }
}

/** How one SIM link is doing, as a word and a colour. */
fun simState(s: SimLink, gatewayOn: Boolean): Pair<String, androidx.compose.ui.graphics.Color> = when {
    !gatewayOn || s.paused -> tr("বন্ধ", "Paused") to Warn
    !s.serverEnabled -> tr("ওয়েবসাইটে বন্ধ", "Off on website") to Warn
    s.full -> tr("আজকের লিমিট শেষ", "Today's limit reached") to Warn
    s.note != null -> tr("অপেক্ষায়", "Waiting") to Warn
    s.lastError != null -> tr("সমস্যা", "Problem") to Bad
    else -> tr("চালু", "Sending") to Good
}

/** One website: its business connection, and every SIM sending its SMS (add, pause, remove). */
@Composable
fun SiteDetailScreen(nav: Nav, siteId: String) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val sites by Store.sites.collectAsState()
    val prefs by Store.prefs.collectAsState()
    val s = sites.firstOrNull { it.id == siteId }
    if (s == null) {
        LaunchedEffect(Unit) { nav.back() }
        return
    }
    var confirm by remember { mutableStateOf<String?>(null) }
    var removeSim by remember { mutableStateOf<SimLink?>(null) }
    var adding by remember { mutableStateOf(false) }
    var phoneSims by remember { mutableStateOf(Sims.list(context)) }
    var message by remember { mutableStateOf<String?>(null) }
    val perms = rememberLauncherForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) {
        phoneSims = Sims.list(context)
        adding = true
    }
    val g = gutter()

    GxScaffold(title = s.name, subtitle = s.host, onBack = { nav.back() }) { pad ->
        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState())) {
            Centered(maxWidth = 860.dp) {
                Column(Modifier.padding(horizontal = g).padding(top = 4.dp, bottom = 40.dp), verticalArrangement = Arrangement.spacedBy(28.dp)) {
                    Section(
                        tr("SMS পাঠানো সিম", "SIMs sending SMS"),
                        action = {
                            GxText(tr("+ সিম যোগ করুন", "+ Add SIM"), {
                                message = null
                                if (smsPermissions().any { !Sims.has(context, it) }) perms.launch(smsPermissions()) else { phoneSims = Sims.list(context); adding = true }
                            })
                        },
                    ) {
                        Text(tr("প্রতিটি সিম ওয়েবসাইটে আলাদা প্রেরক, নিজের দৈনিক লিমিটসহ। একটি সিমের লিমিট শেষ হলে বাকি SMS অন্য সিম দিয়ে যায়।",
                            "Each SIM is its own sender on the website with its own daily limit. When one SIM reaches its limit, the rest go through the others."),
                            style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(bottom = 6.dp))
                        if (s.sims.isEmpty()) Muted(tr("এই ফোন এখনো এই ওয়েবসাইটের SMS পাঠায় না।", "This phone does not send this website's SMS yet."))
                        s.sims.forEachIndexed { i, sim ->
                            SimRow(sim, prefs.gatewayOn, divider = i < s.sims.lastIndex,
                                onPause = { on -> Store.updateSim(s.id, sim.id) { it.copy(paused = !on) }; GatewayService.poke(context) },
                                onRemove = { removeSim = sim })
                        }
                        message?.let { Text(it, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.primary, modifier = Modifier.padding(top = 8.dp)) }
                        if (s.sims.isNotEmpty()) GxOutlined(tr("এখনই চেক করুন", "Check now"), { GatewayService.startIfNeeded(context); GatewayService.poke(context) },
                            Modifier.padding(top = 12.dp))
                    }
                    Section(tr("অর্ডার ও রিপোর্ট", "Orders & reports")) {
                        if (s.hasAdmin) {
                            StatRow(tr("অ্যাডমিন", "Admin"), s.adminName ?: "—")
                            GxText(tr("এই ফোন থেকে বিচ্ছিন্ন করুন", "Disconnect from this phone"), { confirm = "admin" }, color = MaterialTheme.colorScheme.error)
                        } else Muted(tr("যুক্ত নেই। অ্যাডমিনের Outreach → Channel Settings → SMS → Connect a phone-এর QR স্ক্যান করুন।", "Not connected. Scan the QR in Outreach → Channel Settings → SMS → Connect a phone."))
                    }
                    GxText(tr("ওয়েবসাইটটি অ্যাপ থেকে মুছুন", "Remove this website from the app"), { confirm = "all" }, color = MaterialTheme.colorScheme.error)
                }
            }
        }
    }

    if (adding) AddSimDialog(s, phoneSims, onDismiss = { adding = false }) { sim, perDay ->
        adding = false
        scope.launch {
            message = try {
                Pairing.addSim(context, s, sim, perDay)
                GatewayService.startIfNeeded(context)
                GatewayService.poke(context)
                tr("সিম যোগ হয়েছে। এখন থেকে এটাও SMS পাঠাবে।", "SIM added. It sends SMS from now on.")
            } catch (e: ApiException) {
                friendly(e)
            }
        }
    }

    removeSim?.let { sim ->
        AlertDialog(
            onDismissRequest = { removeSim = null },
            shape = Corner,
            title = { Text(tr("সিমটি সরাবেন?", "Remove this SIM?")) },
            text = { Text(tr("এই সিম দিয়ে এই ওয়েবসাইটের SMS আর যাবে না। ওয়েবসাইট থেকেও আনপেয়ার হবে।", "This SIM stops sending this website's SMS and is unpaired on the website.")) },
            confirmButton = {
                GxText(tr("সরান", "Remove"), {
                    removeSim = null
                    scope.launch {
                        if (s.hasAdmin && sim.deviceId > 0) try { AdminApi.unpairSim(s, sim.deviceId) } catch (_: Exception) {}
                        Store.removeSim(s.id, sim.id)
                        GatewayService.startIfNeeded(context)
                    }
                }, color = MaterialTheme.colorScheme.error)
            },
            dismissButton = { GxText(tr("না", "No"), { removeSim = null }) },
        )
    }

    confirm?.let { what ->
        AlertDialog(
            onDismissRequest = { confirm = null },
            shape = Corner,
            title = { Text(tr("নিশ্চিত?", "Are you sure?")) },
            text = {
                Text(if (what == "admin") tr("এই ফোনে আর অর্ডার ও রিপোর্ট দেখা যাবে না।", "Orders and reports will no longer show on this phone.")
                else tr("ওয়েবসাইটের সব সংযোগ (সব সিমসহ) এই ফোন থেকে মুছে যাবে।", "Every connection to this website, all SIMs included, is removed from this phone."))
            },
            confirmButton = {
                GxText(tr("হ্যাঁ", "Yes"), {
                    confirm = null
                    scope.launch {
                        if (s.hasAdmin) try { AdminApi.disconnect(s) } catch (_: Exception) {}
                        if (what == "admin") Store.update(s.id) { it.copy(adminToken = null, adminName = null) }
                        else { Store.remove(s.id); nav.back() }
                        GatewayService.startIfNeeded(context)
                    }
                }, color = MaterialTheme.colorScheme.error)
            },
            dismissButton = { GxText(tr("না", "No"), { confirm = null }) },
        )
    }
}

@Composable
private fun SimRow(sim: SimLink, gatewayOn: Boolean, divider: Boolean, onPause: (Boolean) -> Unit, onRemove: () -> Unit) {
    val (state, color) = simState(sim, gatewayOn)
    Column(Modifier.fillMaxWidth().padding(vertical = 12.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Icon(Icons.Outlined.SimCard, null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(22.dp))
            Column(Modifier.weight(1f).padding(start = 12.dp)) {
                Text(sim.label ?: sim.deviceName ?: tr("ডিফল্ট সিম", "Default SIM"), style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.Medium)
                Status(state, color, Modifier.padding(top = 2.dp))
            }
            Switch(checked = !sim.paused, onCheckedChange = onPause)
        }
        Row(Modifier.padding(start = 34.dp, top = 10.dp)) {
            Mini(tr("আজ পাঠানো", "Sent today"), if (sim.perDay > 0) "${sim.sentToday} / ${sim.perDay}" else "${sim.sentToday}", Modifier.weight(1f))
            Mini(tr("কিউতে", "Queued"), "${sim.queued}", Modifier.weight(1f))
            Mini(tr("শেষ যোগাযোগ", "Last contact"), Fmt.ago(sim.lastContactAt), Modifier.weight(1.3f))
        }
        if (sim.perDay > 0) Bar(sim.sentToday.toFloat() / sim.perDay, Modifier.padding(start = 34.dp, top = 8.dp), color = if (sim.full) Warn else MaterialTheme.colorScheme.primary)
        (sim.note ?: sim.lastError)?.let {
            Text(it, style = MaterialTheme.typography.bodySmall, color = if (sim.note != null) Warn else MaterialTheme.colorScheme.error,
                modifier = Modifier.padding(start = 34.dp, top = 6.dp))
        }
        Row(Modifier.padding(start = 26.dp, top = 2.dp), verticalAlignment = Alignment.CenterVertically) {
            Text(tr("এই অ্যাপ: পাঠানো ${sim.sentByApp} · ব্যর্থ ${sim.failedByApp} · রিপোর্ট বাকি ${Store.pendingCount("reports", sim.id)}",
                "This app: sent ${sim.sentByApp} · failed ${sim.failedByApp} · reports waiting ${Store.pendingCount("reports", sim.id)}"),
                style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.weight(1f).padding(start = 8.dp))
            GxText(tr("সরান", "Remove"), onRemove, color = MaterialTheme.colorScheme.error)
        }
    }
    if (divider) Hairline()
}

@Composable
private fun Mini(label: String, value: String, modifier: Modifier) {
    Column(modifier) {
        Text(label, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1)
        Text(value, style = MaterialTheme.typography.titleSmall, maxLines = 1)
    }
}

/** Pick a SIM of this phone that is not sending for this website yet, and an optional daily limit. */
@Composable
private fun AddSimDialog(site: Site, phoneSims: List<Sim>, onDismiss: () -> Unit, onAdd: (Sim?, Int?) -> Unit) {
    val used = site.sims.map { it.subscriptionId }.toSet()
    val free = phoneSims.filter { it.subscriptionId !in used }
    var pick by remember { mutableIntStateOf(free.firstOrNull()?.subscriptionId ?: -1) }
    var limit by remember { mutableStateOf("") }
    val canDefault = phoneSims.isEmpty() && -1 !in used
    AlertDialog(
        onDismissRequest = onDismiss,
        shape = Corner,
        title = { Text(tr("সিম যোগ করুন", "Add a SIM")) },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                when {
                    !site.hasAdmin -> Text(tr("অ্যাপ থেকে সিম যোগ করতে ওয়েবসাইটের সাথে অর্ডার ও রিপোর্টের সংযোগ লাগবে। না থাকলে অ্যাডমিনে Outreach → Channel Settings → SMS → Connect a phone-এ \"Also send SMS\" চালু রেখে QR স্ক্যান করুন।",
                        "Adding a SIM from the app needs the website's business connection. Otherwise scan the admin QR (Outreach → Channel Settings → SMS → Connect a phone) with \"Also send SMS\" on."))
                    free.isEmpty() && !canDefault -> Text(tr("এই ফোনের সব সিম এই ওয়েবসাইটের জন্য ইতিমধ্যে যুক্ত।", "Every SIM of this phone already sends for this website."))
                    else -> {
                        if (free.isNotEmpty()) SimChoice(free, pick) { pick = it }
                        else Text(tr("ফোনের ডিফল্ট SMS সিম ব্যবহার হবে।", "The phone's default SMS SIM will be used."))
                        OutlinedTextField(limit, { limit = it.filter { c -> c.isDigit() }.take(5) }, singleLine = true, shape = SmallCorner,
                            label = { Text(tr("দৈনিক লিমিট (ঐচ্ছিক)", "Daily limit (optional)")) },
                            supportingText = { Text(tr("অপারেটরের লিমিটের চেয়ে কম রাখুন", "Keep it below your operator's limit")) },
                            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number), modifier = Modifier.fillMaxWidth())
                    }
                }
            }
        },
        confirmButton = {
            if (site.hasAdmin && (free.isNotEmpty() || canDefault)) GxText(tr("যোগ করুন", "Add"), {
                onAdd(free.firstOrNull { it.subscriptionId == pick }, limit.toIntOrNull())
            }) else GxText(tr("ঠিক আছে", "OK"), onDismiss)
        },
        dismissButton = { if (site.hasAdmin && (free.isNotEmpty() || canDefault)) GxText(tr("বাতিল", "Cancel"), onDismiss) },
    )
}
