package net.geckox.app.ui

import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.widget.Toast
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Add
import androidx.compose.material.icons.outlined.Call
import androidx.compose.material.icons.outlined.ContentCopy
import androidx.compose.material.icons.outlined.Link
import androidx.compose.material.icons.outlined.Refresh
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material.icons.outlined.Share
import androidx.compose.material.icons.outlined.Sms
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import kotlinx.coroutines.launch
import net.geckox.app.data.AdminApi
import net.geckox.app.data.ApiException
import net.geckox.app.data.Site
import net.geckox.app.data.Store
import net.geckox.app.data.str
import net.geckox.app.data.tr
import org.json.JSONObject

/** Orders of one website: product and service orders, filters, search, approvals. */
@Composable
fun OrdersScreen(
    nav: Nav, site: Site?, admins: List<Site>, onPickSite: (Site) -> Unit, status: String, onStatus: (String) -> Unit,
    userId: Long? = null, title: String? = null, onOpen: ((String) -> Unit)? = null, selected: String? = null,
) {
    if (site == null) return
    var kind by remember { mutableStateOf("all") }
    var localStatus by remember { mutableStateOf(status) }
    val st = if (userId != null) localStatus else status
    var query by remember { mutableStateOf("") }
    var applied by remember { mutableStateOf("") }
    val rows = remember(site.id, kind, st, applied, userId) { mutableStateListOf<JSONObject>() }
    var page by remember(site.id, kind, st, applied, userId) { mutableIntStateOf(1) }
    var hasMore by remember(site.id, kind, st, applied, userId) { mutableStateOf(false) }
    var total by remember(site.id, kind, st, applied, userId) { mutableIntStateOf(0) }
    var refresh by remember { mutableIntStateOf(0) }
    val load = rememberLoad(site.id, kind, st, applied, userId, page, refresh) {
        val r = AdminApi.orders(site, kind.takeIf { it != "all" }, st.takeIf { it != "all" }, applied.ifBlank { null }, page, userId)
        if (page == 1) rows.clear()
        rows.addAll(r.optJSONArray("orders").objects())
        hasMore = r.optBoolean("has_more")
        total = r.optInt("total")
        r
    }
    // In a list-detail layout the panel is narrow: phone padding.
    val g = if (onOpen != null) 16.dp else gutter()
    val open: (String) -> Unit = onOpen ?: { n -> nav.push(Route.OrderDetail(site.id, n)) }

    GxScaffold(
        title = title ?: tr("অর্ডার", "Orders"),
        subtitle = if (title != null) site.name else null,
        titleContent = if (title == null && admins.size > 1) ({ SitePicker(admins, site, onPickSite) }) else null,
        onBack = if (userId != null) ({ nav.back() }) else null,
        actions = { IconButton(onClick = { page = 1; refresh++ }) { Icon(Icons.Outlined.Refresh, tr("রিফ্রেশ", "Refresh")) } },
        fab = {
            if (userId == null) ExtendedFloatingActionButton(onClick = { nav.push(Route.NewOrder(site.id)) }, icon = { Icon(Icons.Outlined.Add, null) },
                text = { Text(tr("নতুন অর্ডার", "New order")) }, shape = SmallCorner)
        },
    ) { pad ->
        LazyColumn(Modifier.padding(pad).fillMaxSize(), contentPadding = PaddingValues(bottom = FabSpace.dp)) {
            item {
                Centered {
                    Column(Modifier.padding(horizontal = g)) {
                        OutlinedTextField(
                            query, { query = it }, singleLine = true, leadingIcon = { Icon(Icons.Outlined.Search, null) },
                            placeholder = { Text(tr("নাম, ফোন, ইমেইল, অর্ডার নং, TrxID", "Name, phone, e-mail, order no., TrxID"), maxLines = 1, overflow = TextOverflow.Ellipsis) },
                            keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search), keyboardActions = KeyboardActions(onSearch = { applied = query.trim() }),
                            shape = SmallCorner, modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp),
                        )
                        Tabs(listOf("all" to tr("সব", "All"), "product" to tr("প্রোডাক্ট", "Products"), "service" to tr("সার্ভিস", "Services")), kind, { kind = it },
                            Modifier.padding(top = 6.dp))
                    }
                }
            }
            item {
                ChipRow(
                    listOf(
                        "all" to tr("সব স্ট্যাটাস", "Any status"), "attention" to tr("অনুমোদন বাকি", "Needs approval"),
                        "paid" to tr("পেইড", "Paid"), "pending" to tr("পেন্ডিং", "Pending"),
                        "failed" to tr("বাতিল/ব্যর্থ", "Cancelled/failed"), "refunded" to tr("রিফান্ড", "Refunded"),
                    ),
                    st, { if (userId != null) localStatus = it else onStatus(it) }, Modifier.padding(top = 10.dp), padding = g,
                )
            }
            if (!load.loading || rows.isNotEmpty()) item {
                Centered {
                    Text(tr("মোট $total টি", "$total in total"), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(horizontal = g).padding(top = 12.dp, bottom = 2.dp))
                }
            }
            itemsIndexed(rows, key = { _, o -> o.optString("number") }) { i, o ->
                Centered {
                    Box(Modifier.padding(horizontal = g)) {
                        OrderLine(o, divider = i < rows.lastIndex, selected = o.optString("number") == selected) { open(o.optString("number")) }
                    }
                }
            }
            when {
                load.loading -> item { Loading() }
                load.error != null -> item { ErrorBox(load.error!!) { load.reload() } }
                rows.isEmpty() -> item { Empty(tr("কোনো অর্ডার নেই", "No orders"), tr("ফিল্টার বদলে দেখুন।", "Try another filter.")) }
                hasMore -> item {
                    Centered { Box(Modifier.padding(g)) { GxOutlined(tr("আরও দেখুন", "Load more"), { page++ }, Modifier.fillMaxWidth()) } }
                }
            }
        }
    }
}

fun Context.copy(label: String, text: String) {
    (getSystemService(Context.CLIPBOARD_SERVICE) as ClipboardManager).setPrimaryClip(ClipData.newPlainText(label, text))
    Toast.makeText(this, tr("কপি হয়েছে", "Copied"), Toast.LENGTH_SHORT).show()
}

fun Context.open(uri: String) {
    try { startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(uri))) } catch (_: Exception) {}
}

fun Context.shareText(text: String) {
    try {
        startActivity(Intent.createChooser(Intent(Intent.ACTION_SEND).setType("text/plain").putExtra(Intent.EXTRA_TEXT, text), null))
    } catch (_: Exception) {}
}

/** Phone number as wa.me wants it (Bangladesh numbers starting with 0 get 88). */
fun waNumber(phone: String) = phone.filter { it.isDigit() }.let { if (it.startsWith("0")) "88$it" else it }

/**
 * One order: amount and status, approve / reject, the payment link for unpaid orders (share it, or have the website
 * send it by SMS or WhatsApp), payment, customer, license. [fresh] = just created on this phone. [embedded] = right pane.
 */
@Composable
fun OrderDetailScreen(nav: Nav, siteId: String, number: String, fresh: Boolean = false, embedded: Boolean = false) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val site = Store.site(siteId) ?: return
    var order by remember { mutableStateOf<JSONObject?>(null) }
    val load = rememberLoad(siteId, number) { AdminApi.order(site, number).getJSONObject("order").also { order = it } }
    var dialog by remember { mutableStateOf<String?>(null) }
    var reason by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf<String?>(null) }
    val g = if (embedded) 24.dp else gutter()

    fun act(approve: Boolean) {
        busy = true; message = null
        scope.launch {
            try {
                val r = if (approve) AdminApi.approve(site, number) else AdminApi.reject(site, number, reason)
                order = r.getJSONObject("order")
                message = r.str("warning")?.let { tr("পেইড হয়েছে, কিন্তু লাইসেন্স যায়নি: ", "Paid, but the license was not issued: ") + it }
                    ?: if (approve) tr("অনুমোদিত। কাস্টমার ইমেইল পেয়েছেন।", "Approved. The customer got the e-mail.") else tr("অর্ডার বাতিল করা হয়েছে।", "Order cancelled.")
            } catch (e: ApiException) {
                message = friendly(e)
            }
            busy = false
        }
    }

    fun sendLink(channel: String) {
        busy = true; message = null
        scope.launch {
            message = try {
                AdminApi.sendLink(site, number, channel)
                tr("পেমেন্ট লিংক ${if (channel == "sms") "SMS" else "WhatsApp"}-এ পাঠানোর জন্য কিউতে দেওয়া হয়েছে।",
                    "The payment link is queued to go out by ${if (channel == "sms") "SMS" else "WhatsApp"}.")
            } catch (e: ApiException) {
                when (e.code) {
                    "CHANNEL_OFF" -> tr("ওয়েবসাইটে এই চ্যানেল বন্ধ আছে (Outreach Hub → Settings)।", "This channel is off on the website (Outreach Hub → Settings).")
                    "NOT_PENDING" -> tr("এই অর্ডারে আর পেমেন্ট লাগবে না।", "This order no longer needs a payment.")
                    else -> friendly(e)
                }
            }
            busy = false
        }
    }

    GxScaffold(title = number, subtitle = site.name, onBack = if (embedded) null else ({ nav.back() })) { pad ->
        val o = order
        if (o == null) {
            Column(Modifier.padding(pad)) { if (load.loading) Loading() else ErrorBox(load.error ?: "") { load.reload() } }
            return@GxScaffold
        }
        val ps = o.optString("payment_status")
        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState())) {
            Centered(maxWidth = 860.dp) {
                Column(Modifier.padding(horizontal = g).padding(top = 4.dp, bottom = 40.dp), verticalArrangement = Arrangement.spacedBy(26.dp)) {
                    // Header: amount, what, status, actions.
                    Column {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Status(Fmt.payment(ps), paymentColor(ps))
                            Text("  ·  " + (if (o.optString("kind") == "service") tr("সার্ভিস", "Service") else tr("প্রোডাক্ট", "Product")) +
                                (if (o.optBoolean("is_renewal")) " · " + tr("রিনিউ", "Renewal") else ""),
                                style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        Text(Fmt.money(o.optDouble("amount"), o.optString("currency", "BDT")), style = BigNumStyle, modifier = Modifier.padding(top = 6.dp))
                        Text(o.str("item") ?: "", style = MaterialTheme.typography.bodyLarge, modifier = Modifier.padding(top = 2.dp))
                        Text(Fmt.date(o.optLong("created_at")), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        if (o.optBoolean("can_approve")) Row(Modifier.padding(top = 16.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            GxButton(tr("অনুমোদন করুন", "Approve"), { dialog = "approve" }, enabled = !busy,
                                colors = ButtonDefaults.buttonColors(containerColor = Good, contentColor = Color.White))
                            if (ps == "pending") GxOutlined(tr("বাতিল", "Reject"), { dialog = "reject" }, enabled = !busy)
                        }
                        if (busy) LinearProgressIndicator(Modifier.fillMaxWidth().padding(top = 14.dp))
                        message?.let {
                            Text(it, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.primary, modifier = Modifier.padding(top = 12.dp))
                        }
                    }

                    o.str("pay_url")?.let { url -> PayLink(o, url, fresh, busy, context, ::sendLink) }

                    Columns2(
                        left = {
                            Section(tr("কাস্টমার", "Customer")) {
                                StatRow(tr("নাম", "Name"), o.str("customer"))
                                StatRow(tr("ফোন", "Phone"), o.str("phone")) { context.open("tel:" + o.optString("phone")) }
                                StatRow(tr("ইমেইল", "E-mail"), o.str("email")) { context.open("mailto:" + o.optString("email")) }
                                StatRow(tr("প্রতিষ্ঠান", "Business"), o.str("company"))
                                StatRow(tr("ওয়েবসাইট", "Website"), o.str("domain"))
                                o.optJSONObject("extra")?.let { ex -> ex.keys().forEach { k -> StatRow(k, ex.opt(k)?.toString()) } }
                                o.str("phone")?.let { ph ->
                                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 12.dp)) {
                                        GxOutlined(tr("কল", "Call"), { context.open("tel:$ph") }, icon = { Icon(Icons.Outlined.Call, null, Modifier.size(18.dp)) })
                                        GxOutlined("WhatsApp", { context.open("https://wa.me/" + waNumber(ph)) })
                                    }
                                }
                            }
                        },
                        right = {
                            Section(tr("পেমেন্ট", "Payment")) {
                                StatRow(tr("পদ্ধতি", "Method"), o.str("method"))
                                StatRow("TrxID", o.str("trx")) { context.copy("TrxID", o.optString("trx")) }
                                StatRow(tr("যে নম্বর থেকে", "Sent from"), o.str("sender"))
                                if (o.optDouble("discount") > 0) StatRow(tr("ছাড়", "Discount"), Fmt.money(o.optDouble("discount")), sub = o.str("coupon"))
                                if (o.optDouble("balance_due") > 0) StatRow(tr("বাকি", "Balance due"), Fmt.money(o.optDouble("balance_due")), strong = true)
                                if (o.optDouble("refunded") > 0) StatRow(tr("রিফান্ড", "Refunded"), Fmt.money(o.optDouble("refunded")), sub = o.str("refund_reason"))
                                if (o.optLong("paid_at") > 0) StatRow(tr("পেমেন্টের সময়", "Paid"), Fmt.date(o.optLong("paid_at")))
                            }
                            if (o.str("license_key") != null || o.str("license_error") != null) Section(tr("লাইসেন্স", "License")) {
                                StatRow(tr("কী", "Key"), o.str("license_key")) { context.copy("License", o.optString("license_key")) }
                                StatRow(tr("অবস্থা", "Status"), o.str("license_status"))
                                if (o.optLong("license_expires_at") > 0) StatRow(tr("মেয়াদ", "Expires"), Fmt.day(o.optLong("license_expires_at")))
                                o.str("license_error")?.let { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.padding(top = 8.dp)) }
                            }
                        },
                    )
                    o.str("notes")?.let { n -> Section(tr("নোট", "Notes")) { Text(n, style = MaterialTheme.typography.bodyMedium) } }
                    o.optJSONObject("utm")?.takeIf { it.length() > 0 }?.let { u ->
                        Section(tr("কোথা থেকে এসেছে", "Came from")) { u.keys().forEach { k -> StatRow(k, u.opt(k)?.toString()) } }
                    }
                    GxText(tr("অ্যাডমিনে খুলুন", "Open in admin"), { context.open(o.optString("admin_url")) })
                }
            }
        }
    }

    when (dialog) {
        "approve" -> AlertDialog(
            onDismissRequest = { dialog = null },
            shape = Corner,
            title = { Text(tr("অনুমোদন করবেন?", "Approve this order?")) },
            text = {
                val o = order
                Text(tr("নিশ্চিত করুন যে ${Fmt.money(o?.optDouble("amount") ?: 0.0)} পেয়েছেন", "Confirm you received ${Fmt.money(o?.optDouble("amount") ?: 0.0)}") +
                    (o?.str("trx")?.let { " (TrxID $it)" } ?: "") + "। " +
                    tr("লাইসেন্স ও ডাউনলোড লিংক কাস্টমারকে ইমেইলে চলে যাবে।", "The license and download link are e-mailed to the customer."))
            },
            confirmButton = { GxText(tr("অনুমোদন", "Approve"), { dialog = null; act(true) }) },
            dismissButton = { GxText(tr("না", "No"), { dialog = null }) },
        )
        "reject" -> AlertDialog(
            onDismissRequest = { dialog = null },
            shape = Corner,
            title = { Text(tr("অর্ডার বাতিল করবেন?", "Reject this order?")) },
            text = {
                OutlinedTextField(reason, { reason = it }, label = { Text(tr("কারণ (শুধু আপনি দেখবেন)", "Reason (only you see it)")) }, singleLine = true, shape = SmallCorner)
            },
            confirmButton = { GxText(tr("বাতিল করুন", "Reject"), { dialog = null; act(false) }, color = MaterialTheme.colorScheme.error) },
            dismissButton = { GxText(tr("না", "No"), { dialog = null }) },
        )
    }
}

/** The order's payment link: the customer opens it and pays online (EPS). */
@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun PayLink(o: JSONObject, url: String, fresh: Boolean, busy: Boolean, context: Context, send: (String) -> Unit) {
    val online = o.optBoolean("online_payment", true)
    val text = tr("${o.str("customer") ?: ""}, আপনার অর্ডার ${o.optString("number")} (${Fmt.money(o.optDouble("amount"))})। পেমেন্ট করুন: $url",
        "${o.str("customer") ?: ""}, your order ${o.optString("number")} (${Fmt.money(o.optDouble("amount"))}). Pay here: $url").trim().trimStart(',', ' ')
    Column(
        Modifier.fillMaxWidth().clip(Corner)
            .background(if (fresh) MaterialTheme.colorScheme.primaryContainer else MaterialTheme.colorScheme.surfaceContainerLow).padding(16.dp),
    ) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Icon(Icons.Outlined.Link, null, Modifier.size(20.dp), tint = if (fresh) MaterialTheme.colorScheme.onPrimaryContainer else MaterialTheme.colorScheme.primary)
            Text(if (fresh) tr("অর্ডার তৈরি হয়েছে — কাস্টমারকে পেমেন্ট লিংক দিন", "Order created — send the customer the payment link")
                else tr("পেমেন্ট লিংক", "Payment link"),
                style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(start = 8.dp),
                color = if (fresh) MaterialTheme.colorScheme.onPrimaryContainer else MaterialTheme.colorScheme.onSurface)
        }
        Text(url, style = MaterialTheme.typography.bodyMedium.copy(fontFamily = FontFamily.Monospace), maxLines = 1, overflow = TextOverflow.Ellipsis,
            color = if (fresh) MaterialTheme.colorScheme.onPrimaryContainer else MaterialTheme.colorScheme.onSurface,
            modifier = Modifier.padding(top = 8.dp).clip(SmallCorner).background(MaterialTheme.colorScheme.background.copy(alpha = 0.6f))
                .padding(horizontal = 10.dp, vertical = 8.dp).fillMaxWidth())
        if (!online) Text(tr("ওয়েবসাইটে অনলাইন পেমেন্ট (EPS) এখন বন্ধ; লিংক খুললে কাস্টমার অর্ডারের অবস্থা দেখবেন।",
            "Online payment (EPS) is off on the website; the link shows the order status instead."),
            style = MaterialTheme.typography.bodySmall, color = Warn, modifier = Modifier.padding(top = 8.dp))
        FlowRow(Modifier.padding(top = 12.dp), horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            GxButton(tr("শেয়ার", "Share"), { context.shareText(text) }, icon = { Icon(Icons.Outlined.Share, null, Modifier.size(18.dp)) })
            GxOutlined(tr("কপি", "Copy"), { context.copy("Payment link", url) }, icon = { Icon(Icons.Outlined.ContentCopy, null, Modifier.size(18.dp)) })
            if (o.str("phone") != null) {
                GxOutlined(tr("SMS-এ পাঠান", "Send by SMS"), { send("sms") }, enabled = !busy, icon = { Icon(Icons.Outlined.Sms, null, Modifier.size(18.dp)) })
                GxOutlined(tr("WhatsApp-এ পাঠান", "Send by WhatsApp"), { send("whatsapp") }, enabled = !busy)
            }
        }
        Text(tr("SMS/WhatsApp ওয়েবসাইটের নিজের গেটওয়ে দিয়ে যাবে।", "SMS and WhatsApp go through the website's own gateway."),
            style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 10.dp))
    }
}
