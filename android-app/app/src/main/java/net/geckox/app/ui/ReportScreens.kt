package net.geckox.app.ui

import androidx.compose.foundation.Canvas
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Refresh
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.CornerRadius
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import net.geckox.app.data.AdminApi
import net.geckox.app.data.Site
import net.geckox.app.data.str
import net.geckox.app.data.tr
import org.json.JSONArray
import org.json.JSONObject

private fun JSONArray?.objects(): List<JSONObject> = if (this == null) emptyList() else (0 until length()).map { getJSONObject(it) }

/** Sales report: product and service orders, customers, sources, recurring revenue, pipeline. */
@Composable
fun ReportsScreen(nav: Nav, site: Site, admins: List<Site>, onPickSite: (Site) -> Unit) {
    var range by remember { mutableStateOf("this_month") }
    val load = rememberLoad(site.id, range) { AdminApi.summary(site, range) }

    GxScaffold(title = tr("রিপোর্ট", "Reports"), actions = { IconButton(onClick = { load.reload() }) { Icon(Icons.Outlined.Refresh, null) } }) { pad ->
        LazyColumn(Modifier.padding(pad).fillMaxSize(), contentPadding = androidx.compose.foundation.layout.PaddingValues(bottom = 32.dp)) {
            item { SitePicker(admins, site, onPickSite) }
            item { ChipRow(RANGES.map { it to rangeLabel(it) }, range, { range = it }, Modifier.padding(vertical = 4.dp)) }
            val d = load.data
            when {
                d == null && load.loading -> item { Loading() }
                d == null -> item { ErrorBox(load.error ?: "") { load.reload() } }
                d != null -> item { ReportBody(nav, site, d) }
            }
        }
    }
}

@Composable
private fun ReportBody(nav: Nav, site: Site, d: JSONObject) {
    val s = d.optJSONObject("summary") ?: JSONObject()
    val products = d.optJSONObject("products") ?: JSONObject()
    val services = d.optJSONObject("services") ?: JSONObject()
    val att = d.optJSONObject("attention") ?: JSONObject()
    Column(Modifier.padding(horizontal = 16.dp, vertical = 8.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        val change = if (s.isNull("change")) null else s.optInt("change")
        KpiGrid(listOf(
            Triple(tr("নেট আয়", "Net revenue"), Fmt.money(s.optDouble("net")), change?.let { (if (it >= 0) "+" else "") + it + "% " + tr("আগের তুলনায়", "vs before") }),
            Triple(tr("মোট বিক্রি", "Gross sales"), Fmt.money(s.optDouble("gross")), null),
            Triple(tr("পেইড অর্ডার", "Paid orders"), Fmt.num(s.optInt("orders")), null),
            Triple(tr("গড় অর্ডার", "Average order"), Fmt.money(Math.round(s.optDouble("average")).toDouble()), null),
            Triple(tr("কাস্টমার", "Customers"), Fmt.num(s.optInt("customers")), tr("নতুন ", "new ") + s.optInt("new_customers")),
            Triple(tr("রিফান্ড", "Refunds"), Fmt.money(s.optDouble("refunds")), null),
            Triple(tr("প্রোডাক্ট বিক্রি", "Product sales"), Fmt.money(products.optDouble("revenue")), "${products.optInt("orders")} " + tr("টি অর্ডার", "orders")),
            Triple(tr("সার্ভিস বিক্রি", "Service sales"), Fmt.money(services.optDouble("revenue")), "${services.optInt("orders")} " + tr("টি অর্ডার", "orders")),
        ))
        val waiting = att.optInt("product") + att.optInt("service")
        if (waiting > 0) Block(title = tr("কাজ বাকি", "To do")) {
            Text(tr("$waiting টি অর্ডার অনুমোদন বা লাইসেন্সের অপেক্ষায় (প্রোডাক্ট ${att.optInt("product")}, সার্ভিস ${att.optInt("service")})",
                "$waiting order(s) wait for approval or a license (products ${att.optInt("product")}, services ${att.optInt("service")})"),
                style = MaterialTheme.typography.bodyMedium)
        }
        Block(title = tr("প্রতি মাসের আয় (১২ মাস)", "Revenue per month (12 months)")) { MonthsChart(d.optJSONArray("months").objects()) }

        val byProduct = d.optJSONArray("by_product").objects()
        Block(title = tr("কোন প্রোডাক্ট/সার্ভিস বিক্রি হলো", "What sold")) {
            val max = byProduct.maxOfOrNull { it.optDouble("revenue") }?.takeIf { it > 0 } ?: 1.0
            if (byProduct.isEmpty()) Text(tr("এই সময়ে বিক্রি নেই", "No sales in this period"), color = MaterialTheme.colorScheme.onSurfaceVariant)
            byProduct.forEach { ShareRow(it.optString("name"), Fmt.money(it.optDouble("revenue")), (it.optDouble("revenue") / max).toFloat(), "${it.optInt("orders")} " + tr("টি অর্ডার", "orders")) }
        }
        val top = d.optJSONArray("top_customers").objects()
        Block(title = tr("সেরা কাস্টমার", "Top customers"), action = { TextButton(onClick = { nav.push(Route.Customers(site.id)) }) { Text(tr("সব কাস্টমার", "All customers")) } }) {
            val max = top.maxOfOrNull { it.optDouble("revenue") }?.takeIf { it > 0 } ?: 1.0
            if (top.isEmpty()) Text(tr("এই সময়ে কেউ কেনেননি", "Nobody bought in this period"), color = MaterialTheme.colorScheme.onSurfaceVariant)
            top.forEach { ShareRow(it.str("name") ?: it.optString("email"), Fmt.money(it.optDouble("revenue")), (it.optDouble("revenue") / max).toFloat(), it.str("email")) }
        }
        val sources = d.optJSONArray("by_source").objects()
        if (sources.isNotEmpty()) Block(title = tr("কোথা থেকে বিক্রি", "Where sales came from")) {
            val max = sources.maxOf { it.optDouble("revenue") }.takeIf { it > 0 } ?: 1.0
            sources.forEach { ShareRow(it.optString("name"), Fmt.money(it.optDouble("revenue")), (it.optDouble("revenue") / max).toFloat(), "${it.optInt("orders")} " + tr("টি অর্ডার", "orders")) }
        }
        val methods = d.optJSONArray("by_method").objects()
        if (methods.isNotEmpty()) Block(title = tr("পেমেন্ট পদ্ধতি", "Payment methods")) {
            val max = methods.maxOf { it.optDouble("revenue") }.takeIf { it > 0 } ?: 1.0
            methods.forEach { ShareRow(it.optString("name"), Fmt.money(it.optDouble("revenue")), (it.optDouble("revenue") / max).toFloat(), "${it.optInt("orders")} " + tr("টি অর্ডার", "orders")) }
        }
        d.optJSONObject("recurring")?.let { r ->
            Block(title = tr("নিয়মিত আয় (সাবস্ক্রিপশন)", "Recurring revenue (subscriptions)")) {
                InfoRow(tr("মাসিক (MRR)", "Monthly (MRR)"), Fmt.money(r.optDouble("mrr")))
                InfoRow(tr("বাৎসরিক (ARR)", "Yearly (ARR)"), Fmt.money(r.optDouble("arr")))
                InfoRow(tr("চালু লাইসেন্স", "Active licenses"), Fmt.num(r.optInt("licenses")))
                InfoRow(tr("৩০ দিনে রিনিউ", "Renewals in 30 days"), "${r.optInt("due")} · ${Fmt.money(r.optDouble("due_value"))}")
            }
        }
        d.optJSONObject("pipeline")?.let { p ->
            Block(title = tr("ক্লায়েন্ট ও লিড", "Clients and leads")) {
                InfoRow(tr("নতুন লিড", "New leads"), Fmt.num(p.optInt("new")))
                InfoRow(tr("কথা হয়েছে", "Contacted"), Fmt.num(p.optInt("reached")))
                InfoRow(tr("প্রস্তাব পাঠানো", "Proposal sent"), Fmt.num(p.optInt("proposal")))
                InfoRow(tr("জয়", "Won"), "${p.optInt("won")} · ${Fmt.money(p.optDouble("won_value"))}")
                InfoRow(tr("হারানো", "Lost"), Fmt.num(p.optInt("lost")))
                if (!p.isNull("win_rate")) InfoRow(tr("জয়ের হার", "Win rate"), "${p.optInt("win_rate")}%")
                InfoRow(tr("খোলা লিডের মূল্য", "Open pipeline"), Fmt.money(p.optDouble("open_value")))
                InfoRow(tr("কোটেশন পাঠানো / গৃহীত", "Quotes sent / accepted"), "${p.optInt("quotes_sent")} / ${p.optInt("quotes_accepted")} · ${Fmt.money(p.optDouble("quotes_value"))}")
                InfoRow(tr("সাপোর্ট টিকেট (খোলা)", "Support tickets (open)"), "${p.optInt("tickets")} (${p.optInt("tickets_open")})")
            }
        }
        Text("${d.optString("from")} – ${d.optString("to")}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant,
            textAlign = TextAlign.Center, modifier = Modifier.fillMaxWidth())
    }
}

@Composable
private fun MonthsChart(months: List<JSONObject>) {
    if (months.isEmpty()) return
    val bar = MaterialTheme.colorScheme.primary
    val now = MaterialTheme.colorScheme.primaryContainer
    val max = months.maxOf { it.optDouble("net") }.takeIf { it > 0 } ?: 1.0
    Canvas(Modifier.fillMaxWidth().height(140.dp)) {
        val gap = 6.dp.toPx()
        val w = (size.width - gap * (months.size - 1)) / months.size
        months.forEachIndexed { i, m ->
            val h = (m.optDouble("net").coerceAtLeast(0.0) / max * size.height).toFloat().coerceAtLeast(2f)
            drawRoundRect(if (i == months.lastIndex) now else bar, topLeft = Offset(i * (w + gap), size.height - h), size = Size(w, h), cornerRadius = CornerRadius(6f, 6f))
        }
    }
    Row(Modifier.fillMaxWidth().padding(top = 6.dp)) {
        months.forEachIndexed { i, m ->
            Text(if (i % 2 == 0 || i == months.lastIndex) m.optString("label").substringBefore(' ') else "", style = MaterialTheme.typography.labelSmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.Center, modifier = Modifier.weight(1f), maxLines = 1)
        }
    }
    val last = months.last()
    Text(tr("এই মাস: ", "This month: ") + Fmt.money(last.optDouble("net")), style = MaterialTheme.typography.bodyMedium, modifier = Modifier.padding(top = 8.dp))
}

/** Campaign report for WhatsApp, SMS and e-mail: the channel's numbers and every campaign. */
@Composable
fun CampaignsScreen(site: Site, admins: List<Site>, onPickSite: (Site) -> Unit) {
    var channel by remember { mutableStateOf("whatsapp") }
    var range by remember { mutableStateOf("30d") }
    val load = rememberLoad(site.id, channel, range) { AdminApi.campaigns(site, channel, range) }
    val email = channel == "email"

    GxScaffold(title = tr("ক্যাম্পেইন রিপোর্ট", "Campaign reports"), actions = { IconButton(onClick = { load.reload() }) { Icon(Icons.Outlined.Refresh, null) } }) { pad ->
        LazyColumn(Modifier.padding(pad).fillMaxSize(), contentPadding = androidx.compose.foundation.layout.PaddingValues(bottom = 32.dp)) {
            item { SitePicker(admins, site, onPickSite) }
            item { ChipRow(listOf("whatsapp" to "WhatsApp", "sms" to "SMS", "email" to tr("ই-মেইল", "E-mail")), channel, { channel = it }) }
            item { ChipRow(RANGES.map { it to rangeLabel(it) }, range, { range = it }, Modifier.padding(top = 4.dp)) }
            val d = load.data
            when {
                d == null && load.loading -> item { Loading() }
                d == null -> item { ErrorBox(load.error ?: "") { load.reload() } }
                else -> {
                    val t = d.optJSONObject("totals") ?: JSONObject()
                    item {
                        Column(Modifier.padding(16.dp)) {
                            val pct = { n: Int -> if (t.optInt("sent") > 0) "${n * 100 / t.optInt("sent")}%" else null }
                            KpiGrid(
                                if (email) listOf(
                                    Triple(tr("মোট ইমেইল", "E-mails"), Fmt.num(t.optInt("total")), null),
                                    Triple(tr("পাঠানো", "Sent"), Fmt.num(t.optInt("sent")), null),
                                    Triple(tr("খুলেছে", "Opened"), Fmt.num(t.optInt("opened")), pct(t.optInt("opened"))),
                                    Triple(tr("ক্লিক", "Clicked"), Fmt.num(t.optInt("clicked")), pct(t.optInt("clicked"))),
                                    Triple(tr("কিনেছে", "Bought"), Fmt.num(t.optInt("bought")), null),
                                    Triple(tr("আনসাবস্ক্রাইব", "Unsubscribed"), Fmt.num(t.optInt("unsubscribed")), null),
                                    Triple(tr("ব্যর্থ", "Failed"), Fmt.num(t.optInt("failed")), null),
                                    Triple(tr("অপেক্ষায়", "Waiting"), Fmt.num(t.optInt("waiting")), null),
                                ) else listOf(
                                    Triple(tr("মোট মেসেজ", "Messages"), Fmt.num(t.optInt("total")), null),
                                    Triple(tr("পাঠানো", "Sent"), Fmt.num(t.optInt("sent")), null),
                                    Triple(tr("ডেলিভারি", "Delivered"), Fmt.num(t.optInt("delivered")), pct(t.optInt("delivered"))),
                                    Triple(if (channel == "whatsapp") tr("দেখেছে", "Seen") else tr("ক্লিক", "Clicked"),
                                        Fmt.num(if (channel == "whatsapp") t.optInt("seen") else t.optInt("clicked")), null),
                                    Triple(tr("কিনেছে", "Bought"), Fmt.num(t.optInt("bought")), null),
                                    Triple(tr("ব্যর্থ", "Failed"), Fmt.num(t.optInt("failed")), null),
                                    Triple(tr("অপেক্ষায়", "Waiting"), Fmt.num(t.optInt("waiting")), null),
                                    Triple(if (channel == "whatsapp") tr("ক্লিক", "Clicked") else "", if (channel == "whatsapp") Fmt.num(t.optInt("clicked")) else "", null),
                                ).filter { it.first.isNotEmpty() },
                            )
                        }
                    }
                    val list = d.optJSONArray("campaigns").objects()
                    item {
                        Text(tr("ক্যাম্পেইন", "Campaigns"), style = MaterialTheme.typography.titleMedium, modifier = Modifier.padding(horizontal = 20.dp, vertical = 4.dp))
                    }
                    if (list.isEmpty()) item { Empty(tr("এই সময়ে কোনো ক্যাম্পেইন নেই", "No campaign in this period")) }
                    list.forEach { c ->
                        item(key = "c" + c.optLong("id")) {
                            Block(Modifier.padding(horizontal = 16.dp, vertical = 5.dp), title = c.optString("name")) {
                                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Pill(c.optString("status"), MaterialTheme.colorScheme.primary)
                                    if (c.optLong("started_at") > 0) Text(Fmt.day(c.optLong("started_at")), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                Row(Modifier.padding(top = 10.dp)) {
                                    MiniStat(tr("পাঠানো", "Sent"), c.optInt("sent"), Modifier.weight(1f))
                                    MiniStat(if (email) tr("খুলেছে", "Opened") else tr("ডেলিভারি", "Delivered"), if (email) c.optInt("opened") else c.optInt("delivered"), Modifier.weight(1f))
                                    MiniStat(tr("ক্লিক", "Clicked"), c.optInt("clicked"), Modifier.weight(1f))
                                    MiniStat(tr("কিনেছে", "Bought"), c.optInt("bought"), Modifier.weight(1f))
                                }
                                if (c.optInt("failed") + c.optInt("queued") > 0) Text(
                                    tr("ব্যর্থ ${c.optInt("failed")} · অপেক্ষায় ${c.optInt("queued")}", "Failed ${c.optInt("failed")} · waiting ${c.optInt("queued")}"),
                                    style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 6.dp),
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun MiniStat(label: String, value: Int, modifier: Modifier) {
    Column(modifier) {
        Text(label, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1)
        Text(Fmt.num(value), style = MaterialTheme.typography.titleSmall)
    }
}
