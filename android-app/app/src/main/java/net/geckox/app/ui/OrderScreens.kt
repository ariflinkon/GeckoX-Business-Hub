package net.geckox.app.ui

import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.widget.Toast
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Add
import androidx.compose.material.icons.outlined.Refresh
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExtendedFloatingActionButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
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
    userId: Long? = null, title: String? = null,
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
        val arr = r.optJSONArray("orders")
        for (i in 0 until (arr?.length() ?: 0)) rows.add(arr!!.getJSONObject(i))
        hasMore = r.optBoolean("has_more")
        total = r.optInt("total")
        r
    }

    GxScaffold(
        title = title ?: tr("অর্ডার", "Orders"),
        subtitle = if (title != null) site.name else null,
        onBack = if (userId != null) ({ nav.back() }) else null,
        actions = { IconButton(onClick = { page = 1; refresh++ }) { Icon(Icons.Outlined.Refresh, tr("রিফ্রেশ", "Refresh")) } },
        fab = {
            if (userId == null) ExtendedFloatingActionButton(onClick = { nav.push(Route.NewOrder(site.id)) }, icon = { Icon(Icons.Outlined.Add, null) },
                text = { Text(tr("নতুন অর্ডার", "New order")) })
        },
    ) { pad ->
        LazyColumn(Modifier.padding(pad).fillMaxSize(), contentPadding = androidx.compose.foundation.layout.PaddingValues(bottom = 96.dp)) {
            if (userId == null) item { SitePicker(admins, site, onPickSite) }
            item {
                OutlinedTextField(
                    query, { query = it }, singleLine = true, leadingIcon = { Icon(Icons.Outlined.Search, null) },
                    placeholder = { Text(tr("নাম, ফোন, ইমেইল, অর্ডার নং, TrxID", "Name, phone, e-mail, order no., TrxID")) },
                    keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search), keyboardActions = KeyboardActions(onSearch = { applied = query.trim() }),
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 6.dp),
                )
            }
            item {
                ChipRow(listOf("all" to tr("সব", "All"), "product" to tr("প্রোডাক্ট", "Products"), "service" to tr("সার্ভিস", "Services")), kind, { kind = it })
            }
            item {
                ChipRow(
                    listOf(
                        "all" to tr("সব স্ট্যাটাস", "Any status"), "attention" to tr("অনুমোদন বাকি", "Needs approval"),
                        "paid" to tr("পেইড", "Paid"), "pending" to tr("পেন্ডিং", "Pending"),
                        "failed" to tr("বাতিল/ব্যর্থ", "Cancelled/failed"), "refunded" to tr("রিফান্ড", "Refunded"),
                    ),
                    st, { if (userId != null) localStatus = it else onStatus(it) }, Modifier.padding(top = 4.dp),
                )
            }
            if (!load.loading || rows.isNotEmpty()) item {
                Text(tr("মোট $total টি", "$total in total"), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(horizontal = 20.dp, vertical = 8.dp))
            }
            items(rows, key = { it.optString("number") }) { o ->
                OrderRow(o) { nav.push(Route.OrderDetail(site.id, o.optString("number"))) }
            }
            when {
                load.loading -> item { Loading() }
                load.error != null -> item { ErrorBox(load.error!!) { load.reload() } }
                rows.isEmpty() -> item { Empty(tr("কোনো অর্ডার নেই", "No orders"), tr("ফিল্টার বদলে দেখুন।", "Try another filter.")) }
                hasMore -> item {
                    Box16 { OutlinedButton(onClick = { page++ }, modifier = Modifier.fillMaxWidth()) { Text(tr("আরও দেখুন", "Load more")) } }
                }
            }
        }
    }
}

@Composable
private fun Box16(content: @Composable () -> Unit) = Column(Modifier.padding(16.dp)) { content() }

@Composable
fun OrderRow(o: JSONObject, onClick: () -> Unit) {
    Surface(
        shape = RoundedCornerShape(16.dp), color = MaterialTheme.colorScheme.surfaceContainerLow,
        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 5.dp).clickable(onClick = onClick),
    ) {
        Column(Modifier.padding(14.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(o.str("customer") ?: "—", style = MaterialTheme.typography.titleSmall, modifier = Modifier.weight(1f), maxLines = 1, overflow = TextOverflow.Ellipsis)
                Text(Fmt.money(o.optDouble("amount"), o.optString("currency", "BDT")), style = MaterialTheme.typography.titleSmall)
            }
            Text(o.str("item") ?: "", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 2,
                overflow = TextOverflow.Ellipsis, modifier = Modifier.padding(top = 2.dp))
            Row(Modifier.padding(top = 8.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                val ps = o.optString("payment_status")
                Pill(Fmt.payment(ps), paymentColor(ps))
                Pill(if (o.optString("kind") == "service") tr("সার্ভিস", "Service") else tr("প্রোডাক্ট", "Product"), MaterialTheme.colorScheme.onSurfaceVariant)
                if (o.optBoolean("needs_approval")) Pill(tr("অনুমোদন দরকার", "Approve"), Warn)
                Spacer(Modifier.weight(1f))
                Text(Fmt.day(o.optLong("created_at")), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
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

/** One order: every detail, approve / reject, call or message the customer. */
@Composable
fun OrderDetailScreen(nav: Nav, siteId: String, number: String) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val site = Store.site(siteId) ?: return
    var order by remember { mutableStateOf<JSONObject?>(null) }
    val load = rememberLoad(siteId, number) { AdminApi.order(site, number).getJSONObject("order").also { order = it } }
    var dialog by remember { mutableStateOf<String?>(null) }
    var reason by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf<String?>(null) }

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

    GxScaffold(title = number, subtitle = site.name, onBack = { nav.back() }) { pad ->
        val o = order
        when {
            o == null && load.loading -> Loading(Modifier.padding(pad))
            o == null -> Column(Modifier.padding(pad)) { ErrorBox(load.error ?: "") { load.reload() } }
            else -> Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                Block {
                    Text(Fmt.money(o.optDouble("amount"), o.optString("currency", "BDT")), style = NumStyle)
                    Text(o.str("item") ?: "", style = MaterialTheme.typography.bodyLarge, modifier = Modifier.padding(top = 4.dp))
                    Row(Modifier.padding(top = 10.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        val ps = o.optString("payment_status")
                        Pill(Fmt.payment(ps), paymentColor(ps))
                        Pill(if (o.optString("kind") == "service") tr("সার্ভিস", "Service") else tr("প্রোডাক্ট", "Product"), MaterialTheme.colorScheme.onSurfaceVariant)
                        if (o.optBoolean("is_renewal")) Pill(tr("রিনিউ", "Renewal"), MaterialTheme.colorScheme.primary)
                    }
                    if (o.optBoolean("can_approve")) {
                        Row(Modifier.padding(top = 14.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            Button(onClick = { dialog = "approve" }, enabled = !busy, colors = ButtonDefaults.buttonColors(containerColor = Good, contentColor = androidx.compose.ui.graphics.Color.White)) {
                                Text(tr("অনুমোদন করুন", "Approve"))
                            }
                            if (o.optString("payment_status") == "pending") OutlinedButton(onClick = { dialog = "reject" }, enabled = !busy) { Text(tr("বাতিল", "Reject")) }
                        }
                    }
                    if (busy) CircularProgressIndicator(Modifier.padding(top = 10.dp))
                    message?.let { Text(it, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.padding(top = 10.dp), color = MaterialTheme.colorScheme.primary) }
                }
                Block(title = tr("পেমেন্ট", "Payment")) {
                    InfoRow(tr("পদ্ধতি", "Method"), o.str("method"))
                    InfoRow("TrxID", o.str("trx")) { context.copy("TrxID", o.optString("trx")) }
                    InfoRow(tr("যে নম্বর থেকে", "Sent from"), o.str("sender"))
                    if (o.optDouble("discount") > 0) InfoRow(tr("ছাড়", "Discount"), Fmt.money(o.optDouble("discount")) + (o.str("coupon")?.let { " ($it)" } ?: ""))
                    if (o.optDouble("balance_due") > 0) InfoRow(tr("বাকি", "Balance due"), Fmt.money(o.optDouble("balance_due")))
                    if (o.optDouble("refunded") > 0) InfoRow(tr("রিফান্ড", "Refunded"), Fmt.money(o.optDouble("refunded")) + (o.str("refund_reason")?.let { " · $it" } ?: ""))
                    InfoRow(tr("অর্ডারের সময়", "Ordered"), Fmt.date(o.optLong("created_at")))
                    if (o.optLong("paid_at") > 0) InfoRow(tr("পেমেন্টের সময়", "Paid"), Fmt.date(o.optLong("paid_at")))
                }
                Block(title = tr("কাস্টমার", "Customer")) {
                    InfoRow(tr("নাম", "Name"), o.str("customer"))
                    InfoRow(tr("ফোন", "Phone"), o.str("phone")) { context.open("tel:" + o.optString("phone")) }
                    InfoRow(tr("ইমেইল", "E-mail"), o.str("email")) { context.open("mailto:" + o.optString("email")) }
                    InfoRow(tr("প্রতিষ্ঠান", "Business"), o.str("company"))
                    InfoRow(tr("ওয়েবসাইট", "Website"), o.str("domain"))
                    o.optJSONObject("extra")?.let { ex -> ex.keys().forEach { k -> InfoRow(k, ex.opt(k)?.toString()) } }
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 6.dp)) {
                        o.str("phone")?.let { ph ->
                            OutlinedButton(onClick = { context.open("tel:$ph") }) { Text(tr("কল", "Call")) }
                            OutlinedButton(onClick = { context.open("https://wa.me/" + ph.filter { it.isDigit() }.let { if (it.startsWith("0")) "88$it" else it }) }) { Text("WhatsApp") }
                        }
                    }
                }
                if (o.str("license_key") != null || o.str("license_error") != null) Block(title = tr("লাইসেন্স", "License")) {
                    InfoRow(tr("কী", "Key"), o.str("license_key")) { context.copy("License", o.optString("license_key")) }
                    InfoRow(tr("অবস্থা", "Status"), o.str("license_status"))
                    if (o.optLong("license_expires_at") > 0) InfoRow(tr("মেয়াদ", "Expires"), Fmt.day(o.optLong("license_expires_at")))
                    o.str("license_error")?.let { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodyMedium) }
                }
                o.str("notes")?.let { n -> Block(title = tr("নোট", "Notes")) { Text(n, style = MaterialTheme.typography.bodyMedium) } }
                o.optJSONObject("utm")?.takeIf { it.length() > 0 }?.let { u ->
                    Block(title = tr("কোথা থেকে এসেছে", "Came from")) { u.keys().forEach { k -> InfoRow(k, u.opt(k)?.toString()) } }
                }
                TextButton(onClick = { context.open(o.optString("admin_url")) }) { Text(tr("অ্যাডমিনে খুলুন", "Open in admin")) }
                Spacer(Modifier.height(24.dp))
            }
        }
    }

    when (dialog) {
        "approve" -> AlertDialog(
            onDismissRequest = { dialog = null },
            title = { Text(tr("অনুমোদন করবেন?", "Approve this order?")) },
            text = {
                val o = order
                Text(tr("নিশ্চিত করুন যে ${Fmt.money(o?.optDouble("amount") ?: 0.0)} পেয়েছেন", "Confirm you received ${Fmt.money(o?.optDouble("amount") ?: 0.0)}") +
                    (o?.str("trx")?.let { " (TrxID $it)" } ?: "") + "। " +
                    tr("লাইসেন্স ও ডাউনলোড লিংক কাস্টমারকে ইমেইলে চলে যাবে।", "The license and download link are e-mailed to the customer."))
            },
            confirmButton = { TextButton(onClick = { dialog = null; act(true) }) { Text(tr("অনুমোদন", "Approve")) } },
            dismissButton = { TextButton(onClick = { dialog = null }) { Text(tr("না", "No")) } },
        )
        "reject" -> AlertDialog(
            onDismissRequest = { dialog = null },
            title = { Text(tr("অর্ডার বাতিল করবেন?", "Reject this order?")) },
            text = {
                OutlinedTextField(reason, { reason = it }, label = { Text(tr("কারণ (শুধু আপনি দেখবেন)", "Reason (only you see it)")) }, singleLine = true)
            },
            confirmButton = { TextButton(onClick = { dialog = null; act(false) }) { Text(tr("বাতিল করুন", "Reject"), color = MaterialTheme.colorScheme.error) } },
            dismissButton = { TextButton(onClick = { dialog = null }) { Text(tr("না", "No")) } },
        )
    }
}
