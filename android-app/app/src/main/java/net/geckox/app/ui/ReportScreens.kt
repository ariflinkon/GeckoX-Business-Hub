package net.geckox.app.ui

import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.DateRange
import androidx.compose.material.icons.outlined.Refresh
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import net.geckox.app.data.AdminApi
import net.geckox.app.data.Period
import net.geckox.app.data.Site
import net.geckox.app.data.str
import net.geckox.app.data.tr
import org.json.JSONObject

private val PRESETS = listOf("today", "7d", "this_month", "last_month", "30d", "90d", "this_year", "12m", "all")

/** Preset chips plus "Custom…", which opens a date range picker. */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PeriodBar(period: Period, onChange: (Period) -> Unit) {
    var picking by remember { mutableStateOf(false) }
    val g = gutter()
    Row(Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()).padding(horizontal = g), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        FilterChip(
            selected = period.range == "custom", onClick = { picking = true }, shape = SmallCorner,
            leadingIcon = { Icon(Icons.Outlined.DateRange, null, Modifier.size(18.dp)) },
            label = { Text(if (period.range == "custom") periodLabel(period) else tr("কাস্টম তারিখ", "Custom dates"), style = MaterialTheme.typography.labelLarge) },
        )
        PRESETS.forEach { r ->
            FilterChip(selected = period.range == r, onClick = { onChange(Period(r)) }, shape = SmallCorner,
                label = { Text(rangeLabel(r), style = MaterialTheme.typography.labelLarge) })
        }
    }
    if (picking) {
        val state = rememberDateRangePickerState()
        DatePickerDialog(
            onDismissRequest = { picking = false },
            shape = Corner,
            confirmButton = {
                GxText(tr("ঠিক আছে", "OK"), {
                    val a = state.selectedStartDateMillis
                    val b = state.selectedEndDateMillis ?: a
                    if (a != null && b != null) onChange(Period("custom", pickerDate(a), pickerDate(b)))
                    picking = false
                }, enabled = state.selectedStartDateMillis != null)
            },
            dismissButton = { GxText(tr("বাতিল", "Cancel"), { picking = false }) },
        ) {
            DateRangePicker(
                state = state,
                title = { Text(tr("তারিখ বেছে নিন", "Pick the dates"), Modifier.padding(start = 24.dp, top = 16.dp)) },
                showModeToggle = true,
                modifier = Modifier.heightIn(max = 520.dp),
            )
        }
    }
}

/** Sales report: product and service orders, customers, sources, recurring revenue, clients and leads. */
@Composable
fun ReportsScreen(nav: Nav, site: Site, admins: List<Site>, onPickSite: (Site) -> Unit) {
    var period by remember { mutableStateOf(Period("this_month")) }
    val load = rememberLoad(site.id, period.key) { AdminApi.summary(site, period) }

    GxScaffold(
        title = tr("রিপোর্ট", "Reports"),
        titleContent = if (admins.size > 1) ({ SitePicker(admins, site, onPickSite) }) else null,
        actions = { IconButton(onClick = { load.reload() }) { Icon(Icons.Outlined.Refresh, tr("রিফ্রেশ", "Refresh")) } },
    ) { pad ->
        LazyColumn(Modifier.padding(pad).fillMaxSize(), contentPadding = PaddingValues(bottom = 32.dp)) {
            item { PeriodBar(period) { period = it } }
            val d = load.data
            if (d == null) {
                if (load.loading) item { Loading() } else item { ErrorBox(load.error ?: "") { load.reload() } }
            } else item { Centered { ReportBody(nav, site, d) } }
        }
    }
}

@Composable
private fun ReportBody(nav: Nav, site: Site, d: JSONObject) {
    val s = d.optJSONObject("summary") ?: JSONObject()
    val products = d.optJSONObject("products") ?: JSONObject()
    val services = d.optJSONObject("services") ?: JSONObject()
    val att = d.optJSONObject("attention") ?: JSONObject()
    val change = if (s.isNull("change")) null else s.optInt("change")
    val orders = tr("টি অর্ডার", "orders")
    Column(Modifier.padding(horizontal = gutter()).padding(top = 12.dp), verticalArrangement = Arrangement.spacedBy(28.dp)) {
        Text("${d.optString("from")} — ${d.optString("to")}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        KpiGrid(listOf(
            KpiItem(tr("নেট আয়", "Net revenue"), Fmt.money(s.optDouble("net")), change?.let { changeText(it) + tr(" আগের তুলনায়", " vs before") },
                if ((change ?: 0) >= 0) Good else Bad),
            KpiItem(tr("মোট বিক্রি", "Gross sales"), Fmt.money(s.optDouble("gross")), tr("রিফান্ড ", "Refunds ") + Fmt.money(s.optDouble("refunds"))),
            KpiItem(tr("পেইড অর্ডার", "Paid orders"), Fmt.num(s.optInt("orders")), tr("গড় ", "Avg ") + Fmt.money(Math.round(s.optDouble("average")).toDouble())),
            KpiItem(tr("কাস্টমার", "Customers"), Fmt.num(s.optInt("customers")), tr("নতুন ", "New ") + s.optInt("new_customers")),
        ))
        Panel {
            Text(tr("আয়ের গতি", "Revenue over time"), style = MaterialTheme.typography.titleMedium)
            AreaChart(seriesPoints(d), Modifier.padding(top = 8.dp), height = if (isWide()) 220.dp else 170.dp)
        }
        Columns2(
            left = {
                Section(tr("প্রোডাক্ট বনাম সার্ভিস", "Products vs services")) {
                    SplitBar(tr("প্রোডাক্ট", "Products") to products.optDouble("revenue"), tr("সার্ভিস", "Services") to services.optDouble("revenue"), { Fmt.money(it) })
                    StatRow(tr("প্রোডাক্ট অর্ডার", "Product orders"), Fmt.num(products.optInt("orders")))
                    StatRow(tr("সার্ভিস অর্ডার", "Service orders"), Fmt.num(services.optInt("orders")))
                    val waiting = att.optInt("product") + att.optInt("service")
                    if (waiting > 0) StatRow(tr("অনুমোদন/লাইসেন্স বাকি", "Waiting for approval or license"), Fmt.num(waiting), divider = false)
                }
                Ranked(tr("কোন প্রোডাক্ট/সার্ভিস বিক্রি হলো", "What sold"), d.optJSONArray("by_product").objects(), "revenue",
                    { it.optString("name") }, { "${it.optInt("orders")} $orders" })
                Ranked(tr("কোথা থেকে বিক্রি", "Where sales came from"), d.optJSONArray("by_source").objects(), "revenue",
                    { it.optString("name") }, { "${it.optInt("orders")} $orders" })
                Ranked(tr("পেমেন্ট পদ্ধতি", "Payment methods"), d.optJSONArray("by_method").objects(), "revenue",
                    { it.optString("name") }, { "${it.optInt("orders")} $orders" })
            },
            right = {
                Ranked(tr("সেরা কাস্টমার", "Top customers"), d.optJSONArray("top_customers").objects(), "revenue",
                    { it.str("name") ?: it.optString("email") }, { it.str("email") },
                    action = { GxText(tr("সব কাস্টমার", "All customers"), { nav.push(Route.Customers(site.id)) }) })
                d.optJSONObject("recurring")?.let { r -> Recurring(r) }
                d.optJSONObject("pipeline")?.let { p -> Pipeline(p) }
            },
        )
    }
}

/** A ranked list with share bars; hidden when empty (except the first lists, which say so). */
@Composable
private fun Ranked(title: String, rows: List<JSONObject>, key: String, name: (JSONObject) -> String, sub: (JSONObject) -> String?,
                   action: (@Composable () -> Unit)? = null) {
    Section(title, action = action) {
        if (rows.isEmpty()) {
            Muted(tr("এই সময়ে কিছু নেই", "Nothing in this period"))
            return@Section
        }
        val max = rows.maxOf { it.optDouble(key) }.takeIf { it > 0 } ?: 1.0
        rows.take(10).forEachIndexed { i, r -> RankRow(i + 1, name(r), Fmt.money(r.optDouble(key)), (r.optDouble(key) / max).toFloat(), sub(r)) }
    }
}

/** Subscriptions: two big numbers, then the details in a clean table. */
@Composable
private fun Recurring(r: JSONObject) {
    Section(tr("নিয়মিত আয় (সাবস্ক্রিপশন)", "Recurring revenue")) {
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Kpi(tr("মাসিক (MRR)", "Monthly (MRR)"), Fmt.money(r.optDouble("mrr")), Modifier.weight(1f))
            Kpi(tr("বাৎসরিক (ARR)", "Yearly (ARR)"), Fmt.money(r.optDouble("arr")), Modifier.weight(1f))
        }
        Spacer(Modifier.height(6.dp))
        StatRow(tr("চালু লাইসেন্স", "Active licenses"), Fmt.num(r.optInt("licenses")))
        StatRow(tr("৩০ দিনে রিনিউ হবে", "Renewing in 30 days"), Fmt.num(r.optInt("due")), sub = Fmt.money(r.optDouble("due_value")), divider = false)
    }
}

/** Clients and leads: a funnel from new lead to won, then the rest as a table. */
@Composable
private fun Pipeline(p: JSONObject) {
    Section(tr("ক্লায়েন্ট ও লিড", "Clients and leads")) {
        Funnel(listOf(
            tr("নতুন লিড", "New leads") to p.optInt("new"),
            tr("কথা হয়েছে", "Contacted") to p.optInt("reached"),
            tr("প্রস্তাব পাঠানো", "Proposal sent") to p.optInt("proposal"),
            tr("জয়", "Won") to p.optInt("won"),
        ))
        Spacer(Modifier.height(10.dp))
        StatRow(tr("জয়ের মূল্য", "Won value"), Fmt.money(p.optDouble("won_value")), strong = true)
        StatRow(tr("হারানো", "Lost"), Fmt.num(p.optInt("lost")))
        if (!p.isNull("win_rate")) StatRow(tr("জয়ের হার", "Win rate"), "${p.optInt("win_rate")}%")
        StatRow(tr("খোলা লিডের মূল্য", "Open pipeline"), Fmt.money(p.optDouble("open_value")))
        StatRow(tr("কোটেশন পাঠানো / গৃহীত", "Quotes sent / accepted"), "${p.optInt("quotes_sent")} / ${p.optInt("quotes_accepted")}",
            sub = Fmt.money(p.optDouble("quotes_value")))
        StatRow(tr("সাপোর্ট টিকেট", "Support tickets"), Fmt.num(p.optInt("tickets")), sub = tr("খোলা ${p.optInt("tickets_open")}", "${p.optInt("tickets_open")} open"),
            divider = false)
    }
}

/** Campaign report for WhatsApp, SMS and e-mail: the channel's numbers and every campaign. */
@Composable
fun CampaignsScreen(site: Site, admins: List<Site>, onPickSite: (Site) -> Unit) {
    var channel by remember { mutableStateOf("whatsapp") }
    var period by remember { mutableStateOf(Period("30d")) }
    val load = rememberLoad(site.id, channel, period.key) { AdminApi.campaigns(site, channel, period) }
    val email = channel == "email"
    val g = gutter()

    GxScaffold(
        title = tr("ক্যাম্পেইন", "Campaigns"),
        titleContent = if (admins.size > 1) ({ SitePicker(admins, site, onPickSite) }) else null,
        actions = { IconButton(onClick = { load.reload() }) { Icon(Icons.Outlined.Refresh, tr("রিফ্রেশ", "Refresh")) } },
    ) { pad ->
        LazyColumn(Modifier.padding(pad).fillMaxSize(), contentPadding = PaddingValues(bottom = 32.dp)) {
            item {
                Tabs(listOf("whatsapp" to "WhatsApp", "sms" to "SMS", "email" to tr("ই-মেইল", "E-mail")), channel, { channel = it },
                    Modifier.padding(horizontal = g).padding(bottom = 10.dp))
            }
            item { PeriodBar(period) { period = it } }
            val d = load.data
            if (d == null) {
                if (load.loading) item { Loading() } else item { ErrorBox(load.error ?: "") { load.reload() } }
                return@LazyColumn
            }
            val t = d.optJSONObject("totals") ?: JSONObject()
            val sent = t.optInt("sent")
            val pct = { n: Int -> if (sent > 0) "${n * 100 / sent}%" else null }
            item {
                Centered {
                    Column(Modifier.padding(horizontal = g).padding(top = 16.dp), verticalArrangement = Arrangement.spacedBy(24.dp)) {
                        KpiGrid(listOf(
                            KpiItem(if (email) tr("মোট ইমেইল", "E-mails") else tr("মোট মেসেজ", "Messages"), Fmt.num(t.optInt("total")),
                                tr("অপেক্ষায় ${t.optInt("waiting")}", "${t.optInt("waiting")} waiting")),
                            KpiItem(tr("পাঠানো", "Sent"), Fmt.num(sent), tr("ব্যর্থ ${t.optInt("failed")}", "${t.optInt("failed")} failed"),
                                if (t.optInt("failed") > 0) Bad else androidx.compose.ui.graphics.Color.Unspecified),
                            KpiItem(tr("ক্লিক", "Clicked"), Fmt.num(t.optInt("clicked")), pct(t.optInt("clicked"))),
                            KpiItem(tr("কিনেছে", "Bought"), Fmt.num(t.optInt("bought")), pct(t.optInt("bought"))),
                        ))
                        Section(tr("ফানেল", "Funnel")) {
                            Funnel(buildList {
                                add(tr("পাঠানো", "Sent") to sent)
                                when (channel) {
                                    "email" -> add(tr("খুলেছে", "Opened") to t.optInt("opened"))
                                    "whatsapp" -> { add(tr("ডেলিভারি", "Delivered") to t.optInt("delivered")); add(tr("দেখেছে", "Seen") to t.optInt("seen")) }
                                    else -> add(tr("ডেলিভারি", "Delivered") to t.optInt("delivered"))
                                }
                                add(tr("ক্লিক", "Clicked") to t.optInt("clicked"))
                                add(tr("কিনেছে", "Bought") to t.optInt("bought"))
                            })
                            if (email && t.optInt("unsubscribed") > 0) StatRow(tr("আনসাবস্ক্রাইব", "Unsubscribed"), Fmt.num(t.optInt("unsubscribed")), divider = false)
                        }
                        Text(tr("ক্যাম্পেইন", "Campaigns"), style = MaterialTheme.typography.titleMedium)
                    }
                }
            }
            val list = d.optJSONArray("campaigns").objects()
            if (list.isEmpty()) item { Empty(tr("এই সময়ে কোনো ক্যাম্পেইন নেই", "No campaign in this period")) }
            items(list, key = { "c" + it.optLong("id") }) { c ->
                Centered { Box(Modifier.padding(horizontal = g)) { CampaignRow(c, email) } }
            }
        }
    }
}

@Composable
private fun CampaignRow(c: JSONObject, email: Boolean) {
    Column(Modifier.fillMaxWidth().padding(vertical = 12.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Text(c.optString("name"), style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.Medium, maxLines = 2,
                overflow = TextOverflow.Ellipsis, modifier = Modifier.weight(1f))
            Status(c.optString("status"), if (c.optString("status") in listOf("running", "sending")) Good else MaterialTheme.colorScheme.onSurfaceVariant,
                Modifier.padding(start = 10.dp))
        }
        if (c.optLong("started_at") > 0) Text(Fmt.day(c.optLong("started_at")), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Row(Modifier.padding(top = 10.dp)) {
            MiniStat(tr("পাঠানো", "Sent"), c.optInt("sent"), Modifier.weight(1f))
            MiniStat(if (email) tr("খুলেছে", "Opened") else tr("ডেলিভারি", "Delivered"), if (email) c.optInt("opened") else c.optInt("delivered"), Modifier.weight(1f))
            MiniStat(tr("ক্লিক", "Clicked"), c.optInt("clicked"), Modifier.weight(1f))
            MiniStat(tr("কিনেছে", "Bought"), c.optInt("bought"), Modifier.weight(1f))
        }
        val sent = c.optInt("sent").coerceAtLeast(1)
        Bar(c.optInt("bought").toFloat() / sent * 5f, Modifier.padding(top = 10.dp))
        if (c.optInt("failed") + c.optInt("queued") > 0) Text(
            tr("ব্যর্থ ${c.optInt("failed")} · অপেক্ষায় ${c.optInt("queued")}", "Failed ${c.optInt("failed")} · waiting ${c.optInt("queued")}"),
            style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 6.dp),
        )
    }
    Hairline()
}

@Composable
private fun MiniStat(label: String, value: Int, modifier: Modifier) {
    Column(modifier) {
        Text(label, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1)
        Text(Fmt.num(value), style = MaterialTheme.typography.titleSmall)
    }
}
