package net.geckox.app.ui

import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.QrCodeScanner
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.RadioButton
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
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
                val sim = sims.firstOrNull { it.subscriptionId == simId }
                Pairing.connect(context, invite, simId, sim?.label, typed)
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
        pending?.let { (inv, typed) -> if (sims.size > 1) Unit else { pending = null; go(inv, typed) } }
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
        if (invite == null) error = tr("এটা GeckoX-এর QR না। অ্যাডমিনের Settings → Mobile app-এর QR স্ক্যান করুন।",
            "This is not a GeckoX QR. Scan the one in the admin under Settings → Mobile app.")
        else start(invite, false)
    }

    GxScaffold(title = tr("ওয়েবসাইট যোগ করুন", "Add website"), onBack = { nav.back() }) { pad ->
        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(14.dp)) {
            Text(tr("ওয়েবসাইটের অ্যাডমিনে Settings → Mobile app → Connect a phone চাপুন, তারপর QR স্ক্যান করুন।",
                "In the website admin open Settings → Mobile app → Connect a phone, then scan the QR."), style = MaterialTheme.typography.bodyLarge)
            Button(onClick = {
                scanner.launch(ScanOptions().setDesiredBarcodeFormats(ScanOptions.QR_CODE).setBeepEnabled(false).setOrientationLocked(false)
                    .setPrompt(tr("GeckoX QR কোডটি ফ্রেমের মধ্যে রাখুন", "Point at the GeckoX QR code")))
            }, enabled = !busy, modifier = Modifier.fillMaxWidth().height(52.dp)) {
                Icon(Icons.Outlined.QrCodeScanner, null); Spacer(Modifier.width(8.dp)); Text(tr("QR স্ক্যান করুন", "Scan QR"))
            }
            Text(tr("অথবা হাতে লিখুন", "Or type it"), style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(top = 8.dp))
            OutlinedTextField(server, { server = it }, label = { Text(tr("ওয়েবসাইটের ঠিকানা", "Website address")) }, placeholder = { Text("geckox.net") },
                singleLine = true, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Uri), modifier = Modifier.fillMaxWidth())
            OutlinedTextField(code, { code = it.uppercase() }, label = { Text(tr("কোড", "Code")) }, placeholder = { Text("A7KD-RY8V") },
                singleLine = true, keyboardOptions = KeyboardOptions(capitalization = KeyboardCapitalization.Characters), modifier = Modifier.fillMaxWidth())
            OutlinedButton(onClick = { start(Invite(normalizeServer(server), code.trim(), null), true) },
                enabled = !busy && server.isNotBlank() && code.length >= 8, modifier = Modifier.fillMaxWidth()) { Text(tr("যুক্ত করুন", "Connect")) }
            if (busy) Row(verticalAlignment = Alignment.CenterVertically) {
                CircularProgressIndicator(Modifier.padding(end = 12.dp)); Text(tr("যুক্ত হচ্ছে…", "Connecting…"))
            }
            error?.let { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodyMedium) }
        }
    }

    // Two SIMs: ask which one sends this website's SMS.
    val p = pending
    if (p != null && sims.size > 1 && smsPermissions().none { !Sims.has(context, it) }) {
        AlertDialog(
            onDismissRequest = { pending = null },
            title = { Text(tr("কোন সিম দিয়ে SMS যাবে?", "Which SIM sends the SMS?")) },
            text = { SimChoice(sims, simId) { simId = it } },
            confirmButton = { TextButton(onClick = { pending = null; go(p.first, p.second) }) { Text(tr("ঠিক আছে", "OK")) } },
            dismissButton = { TextButton(onClick = { pending = null }) { Text(tr("বাতিল", "Cancel")) } },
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

/** One website: SMS settings (SIM, pause), stats, disconnect. */
@Composable
fun SiteDetailScreen(nav: Nav, siteId: String) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val sites by Store.sites.collectAsState()
    val s = sites.firstOrNull { it.id == siteId }
    if (s == null) {
        LaunchedEffect(Unit) { nav.back() }
        return
    }
    var confirm by remember { mutableStateOf<String?>(null) }
    val sims = remember { Sims.list(context) }

    GxScaffold(title = s.name, subtitle = s.host, onBack = { nav.back() }) { pad ->
        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            Block(title = tr("অর্ডার ও রিপোর্ট", "Orders & reports")) {
                if (s.hasAdmin) {
                    InfoRow(tr("অ্যাডমিন", "Admin"), s.adminName)
                    TextButton(onClick = { confirm = "admin" }) { Text(tr("এই ফোন থেকে বিচ্ছিন্ন করুন", "Disconnect from this phone"), color = MaterialTheme.colorScheme.error) }
                } else Text(tr("যুক্ত নেই। অ্যাডমিনের Settings → Mobile app-এর QR স্ক্যান করুন।", "Not connected. Scan the QR in Settings → Mobile app."),
                    style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
            Block(title = tr("SMS পাঠানো", "Sending SMS")) {
                if (!s.hasSms) {
                    Text(tr("এই ফোন এই ওয়েবসাইটের SMS পাঠায় না। চালু করতে অ্যাডমিনে QR দেখানোর সময় \"Also send SMS\" চালু রাখুন।",
                        "This phone does not send this website's SMS. Keep \"Also send SMS\" on when showing the QR in the admin."),
                        style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    return@Block
                }
                InfoRow(tr("নাম (অ্যাডমিনে)", "Name (admin)"), s.smsDeviceName)
                InfoRow(tr("আজ পাঠানো", "Sent today"), if (s.perDay > 0) "${s.sentToday} / ${s.perDay}" else "${s.sentToday}")
                InfoRow(tr("কিউতে", "In queue"), "${s.queued}")
                InfoRow(tr("এই অ্যাপ পাঠিয়েছে", "Sent by this app"), "${s.sentByApp} · ${tr("ব্যর্থ", "failed")} ${s.failedByApp}")
                InfoRow(tr("রিপোর্ট বাকি", "Reports waiting"), "${Store.pendingCount("reports", s.id)}")
                InfoRow(tr("শেষ যোগাযোগ", "Last contact"), Fmt.ago(s.lastContactAt))
                if (s.lastError != null) Text(s.lastError, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodyMedium)
                Row(Modifier.fillMaxWidth().padding(top = 8.dp), verticalAlignment = Alignment.CenterVertically) {
                    Text(tr("এই ওয়েবসাইটের SMS পাঠান", "Send this website's SMS"), style = MaterialTheme.typography.bodyLarge, modifier = Modifier.weight(1f))
                    Switch(checked = !s.paused, onCheckedChange = { on -> Store.update(s.id) { it.copy(paused = !on) }; GatewayService.poke(context) })
                }
                if (sims.size > 1) {
                    Text(tr("সিম", "SIM"), style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(top = 8.dp))
                    SimChoice(sims, s.subscriptionId) { id -> Store.update(s.id) { it.copy(subscriptionId = id, simLabel = sims.firstOrNull { x -> x.subscriptionId == id }?.label) } }
                }
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 8.dp)) {
                    OutlinedButton(onClick = { GatewayService.startIfNeeded(context); GatewayService.poke(context) }) { Text(tr("এখনই চেক করুন", "Check now")) }
                    TextButton(onClick = { confirm = "sms" }) { Text(tr("SMS বন্ধ করে আনপেয়ার", "Unpair SMS"), color = MaterialTheme.colorScheme.error) }
                }
            }
            TextButton(onClick = { confirm = "all" }) { Text(tr("ওয়েবসাইটটি অ্যাপ থেকে মুছুন", "Remove this website from the app"), color = MaterialTheme.colorScheme.error) }
        }
    }

    confirm?.let { what ->
        AlertDialog(
            onDismissRequest = { confirm = null },
            title = { Text(tr("নিশ্চিত?", "Are you sure?")) },
            text = {
                Text(when (what) {
                    "admin" -> tr("এই ফোনে আর অর্ডার ও রিপোর্ট দেখা যাবে না।", "Orders and reports will no longer show on this phone.")
                    "sms" -> tr("এই ফোন আর এই ওয়েবসাইটের SMS পাঠাবে না। অ্যাডমিনেও Unpair করে দিন।", "This phone stops sending this website's SMS. Unpair it in the admin too.")
                    else -> tr("ওয়েবসাইটের সব সংযোগ এই ফোন থেকে মুছে যাবে।", "Every connection to this website is removed from this phone.")
                })
            },
            confirmButton = {
                TextButton(onClick = {
                    confirm = null
                    scope.launch {
                        if ((what == "admin" || what == "all") && s.hasAdmin) try { AdminApi.disconnect(s) } catch (_: Exception) {}
                        when (what) {
                            "admin" -> Store.update(s.id) { it.copy(adminToken = null, adminName = null) }
                            "sms" -> Store.update(s.id) { it.copy(smsToken = null) }
                            else -> { Store.remove(s.id); nav.back() }
                        }
                        GatewayService.startIfNeeded(context)
                    }
                }) { Text(tr("হ্যাঁ", "Yes"), color = MaterialTheme.colorScheme.error) }
            },
            dismissButton = { TextButton(onClick = { confirm = null }) { Text(tr("না", "No")) } },
        )
    }
}

