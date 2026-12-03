package net.geckox.app.ui

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Add
import androidx.compose.material.icons.outlined.Refresh
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import net.geckox.app.data.AdminApi
import net.geckox.app.data.Period
import net.geckox.app.data.Site
import net.geckox.app.data.str
import net.geckox.app.data.tr
import org.json.JSONObject

/**
 * Home: how the business is growing. Revenue chart on a deep green band, the numbers that matter, what needs a
 * decision, what sold, latest orders. Gateway and website status live on the More page.
 */
@Composable
fun HomeScreen(nav: Nav, site: Site, admins: List<Site>, onPickSite: (Site) -> Unit, openOrders: (String) -> Unit) {
    var range by remember { mutableStateOf("30d") }
    val load = rememberLoad(site.id, range) { AdminApi.summary(site, Period(range)) }
    val recent = rememberLoad(site.id, load.tick) { AdminApi.orders(site, null, null, null, 1).optJSONArray("orders").objects().take(6) }
    val g = gutter()

    GxScaffold(
        title = site.name,
        titleContent = { SitePicker(admins, site, onPickSite) },
        actions = {
            IconButton(onClick = { load.reload() }) { Icon(Icons.Outlined.Refresh, tr("রিফ্রেশ", "Refresh")) }
            IconButton(onClick = { nav.push(Route.NewOrder(site.id)) }) { Icon(Icons.Outlined.Add, tr("নতুন অর্ডার", "New order")) }
        },
    ) { pad ->
        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState())) {
            Centered {
                Column(Modifier.padding(horizontal = g).padding(top = 4.dp, bottom = 32.dp), verticalArrangement = Arrangement.spacedBy(24.dp)) {
                    val d = load.data
                    Hero(d, range, { range = it }, load.loading && d == null)
                    if (d == null) {
                        if (load.error != null) ErrorBox(load.error!!) { load.reload() }
                        return@Column
                    }
                    val s = d.optJSONObject("summary") ?: JSONObject()
                    val att = d.optJSONObject("attention") ?: JSONObject()
                    val waiting = att.optInt("product") + att.optInt("service")
                    KpiGrid(listOf(
                        KpiItem(tr("পেইড অর্ডার", "Paid orders"), Fmt.num(s.optInt("orders")), tr("আজ নতুন ${att.optInt("today_orders")}", "${att.optInt("today_orders")} new today")),
                        KpiItem(tr("গড় অর্ডার", "Average order"), Fmt.money(Math.round(s.optDouble("average")).toDouble())),
                        KpiItem(tr("নতুন কাস্টমার", "New customers"), Fmt.num(s.optInt("new_customers")), tr("মোট ${s.optInt("customers")} জন কিনেছেন", "${s.optInt("customers")} bought")),
                        KpiItem(tr("অনুমোদন বাকি", "Needs approval"), Fmt.num(waiting),
                            if (waiting > 0) tr("দেখতে চাপুন", "Tap to review") else tr("সব ঠিক আছে", "All clear"),
                            if (waiting > 0) Warn else Good, onClick = { openOrders("attention") }),
                    ))
                    Columns2(
                        left = {
                            val products = d.optJSONObject("products") ?: JSONObject()
                            val services = d.optJSONObject("services") ?: JSONObject()
                            Section(tr("প্রোডাক্ট বনাম সার্ভিস", "Products vs services")) {
                                SplitBar(tr("প্রোডাক্ট", "Products") to products.optDouble("revenue"), tr("সার্ভিস", "Services") to services.optDouble("revenue"), { Fmt.money(it) })
                            }
                            val top = d.optJSONArray("by_product").objects().take(5)
                            Section(tr("সবচেয়ে বেশি বিক্রি", "Best sellers")) {
                                if (top.isEmpty()) Muted(tr("এই সময়ে বিক্রি নেই", "No sales in this period"))
                                val max = top.maxOfOrNull { it.optDouble("revenue") }?.takeIf { it > 0 } ?: 1.0
                                top.forEachIndexed { i, p ->
                                    RankRow(i + 1, p.optString("name"), Fmt.money(p.optDouble("revenue")), (p.optDouble("revenue") / max).toFloat(),
                                        tr("${p.optInt("orders")} টি অর্ডার", "${p.optInt("orders")} orders"))
                                }
                            }
                            d.optJSONObject("recurring")?.let { r ->
                                Section(tr("নিয়মিত আয়", "Recurring revenue")) {
                                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                        Kpi("MRR", Fmt.money(r.optDouble("mrr")), Modifier.weight(1f), tr("প্রতি মাসে", "per month"))
                                        Kpi(tr("৩০ দিনে রিনিউ", "Renewals, 30 days"), Fmt.num(r.optInt("due")), Modifier.weight(1f), Fmt.money(r.optDouble("due_value")))
                                    }
                                }
                            }
                        },
                        right = {
                            Section(tr("সাম্প্রতিক অর্ডার", "Latest orders"), action = { GxText(tr("সব দেখুন", "See all"), { openOrders("all") }) }) {
                                val rows = recent.data
                                when {
                                    rows == null && recent.loading -> Loading()
                                    rows.isNullOrEmpty() -> Muted(tr("এখনো কোনো অর্ডার নেই", "No orders yet"))
                                    else -> rows.orEmpty().let { list -> list.forEachIndexed { i, o ->
                                        OrderLine(o, divider = i < list.lastIndex) { nav.push(Route.OrderDetail(site.id, o.optString("number"))) }
                                    } }
                                }
                            }
                        },
                    )
                }
            }
        }
    }
}

/** Deep green band: net revenue for the period, change, and the growth line. */
@Composable
private fun Hero(d: JSONObject?, range: String, onRange: (String) -> Unit, loading: Boolean) {
    val s = d?.optJSONObject("summary")
    val change = if (s == null || s.isNull("change")) null else s.optInt("change")
    Column(Modifier.fillMaxWidth().clip(Corner).background(Pine).padding(horizontal = 18.dp, vertical = 16.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Text(tr("নেট আয়", "Net revenue"), style = MaterialTheme.typography.labelLarge, color = Color.White.copy(alpha = 0.75f), modifier = Modifier.weight(1f))
            Tabs(listOf("7d" to tr("৭ দিন", "7D"), "30d" to tr("৩০ দিন", "30D"), "90d" to tr("৯০ দিন", "90D"), "12m" to tr("১২ মাস", "12M")),
                range, onRange, onDark = true)
        }
        Row(Modifier.padding(top = 6.dp), verticalAlignment = Alignment.Bottom) {
            Text(if (s == null) "—" else Fmt.money(s.optDouble("net")), style = BigNumStyle, color = Color.White, maxLines = 1, overflow = TextOverflow.Ellipsis,
                modifier = Modifier.weight(1f, fill = false))
            if (change != null) Text(changeText(change), style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.SemiBold,
                color = if (change >= 0) Spark else Color(0xFFFFB4A9), modifier = Modifier.padding(start = 10.dp, bottom = 6.dp))
        }
        Text(
            if (s == null) " " else tr("মোট বিক্রি ${Fmt.money(s.optDouble("gross"))} · রিফান্ড ${Fmt.money(s.optDouble("refunds"))}",
                "Gross ${Fmt.money(s.optDouble("gross"))} · refunds ${Fmt.money(s.optDouble("refunds"))}") +
                (if (change != null) tr(" · আগের সময়ের তুলনায়", " · vs previous period") else ""),
            style = MaterialTheme.typography.bodySmall, color = Color.White.copy(alpha = 0.65f),
        )
        val points = seriesPoints(d)
        if (loading || points.isEmpty()) Box(Modifier.fillMaxWidth().height(if (isWide()) 240.dp else 190.dp), contentAlignment = Alignment.Center) {
            if (loading) CircularProgressIndicator(color = Spark, strokeWidth = 3.dp)
        } else AreaChart(points, Modifier.padding(top = 14.dp), height = if (isWide()) 210.dp else 160.dp, onDark = true)
    }
}

@Composable
fun Muted(text: String) = Text(text, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(vertical = 8.dp))

/** A compact order line: customer and item, amount and status. */
@Composable
fun OrderLine(o: JSONObject, divider: Boolean = true, selected: Boolean = false, onClick: () -> Unit) {
    val ps = o.optString("payment_status")
    Column(Modifier.fillMaxWidth().let { if (selected) it.background(MaterialTheme.colorScheme.secondaryContainer) else it }) {
        Row(Modifier.fillMaxWidth().clip(SmallCorner).clickable(onClick = onClick).padding(vertical = 11.dp), verticalAlignment = Alignment.CenterVertically) {
            Column(Modifier.weight(1f)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(o.str("customer") ?: "—", style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.Medium, maxLines = 1,
                        overflow = TextOverflow.Ellipsis, modifier = Modifier.weight(1f, fill = false))
                    if (o.optBoolean("needs_approval")) Box(Modifier.padding(start = 8.dp)) { Tag(tr("অনুমোদন", "Approve"), Warn) }
                }
                Text(listOfNotNull(o.str("item"), Fmt.day(o.optLong("created_at"))).joinToString(" · "), style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1, overflow = TextOverflow.Ellipsis)
            }
            Column(horizontalAlignment = Alignment.End, modifier = Modifier.padding(start = 12.dp)) {
                Text(Fmt.money(o.optDouble("amount"), o.optString("currency", "BDT")), style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.SemiBold)
                Status(Fmt.payment(ps), paymentColor(ps))
            }
        }
        if (divider) Hairline()
    }
}
