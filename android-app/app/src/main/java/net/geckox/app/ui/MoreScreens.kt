package net.geckox.app.ui

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.KeyboardArrowRight
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Surface
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import net.geckox.app.BuildConfig
import net.geckox.app.data.AdminApi
import net.geckox.app.data.Site
import net.geckox.app.data.Store
import net.geckox.app.data.str
import net.geckox.app.data.tr
import org.json.JSONObject

@Composable
fun MoreScreen(nav: Nav, site: Site?) {
    val sites by Store.sites.collectAsState()
    GxScaffold(title = tr("আরও", "More")) { pad ->
        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            if (site != null) MenuRow(tr("কাস্টমার", "Customers"), tr("সব ক্লায়েন্ট, কে কত কিনেছেন", "All clients and what they bought")) { nav.push(Route.Customers(site.id)) }
            MenuRow(tr("ওয়েবসাইট যোগ করুন", "Add website"), tr("QR স্ক্যান করে আরেকটি ওয়েবসাইট যুক্ত করুন", "Scan a QR to connect another website")) { nav.push(Route.AddSite) }
            sites.forEach { s -> MenuRow(s.name, s.host) { nav.push(Route.SiteDetail(s.id)) } }
            MenuRow(tr("সেটিংস", "Settings"), tr("থিম, ভাষা, লক", "Theme, language, lock")) { nav.push(Route.Settings) }
            Text("GeckoX " + BuildConfig.VERSION_NAME, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 16.dp))
        }
    }
}

@Composable
private fun MenuRow(title: String, sub: String?, onClick: () -> Unit) {
    Surface(shape = RoundedCornerShape(16.dp), color = MaterialTheme.colorScheme.surfaceContainerLow, modifier = Modifier.fillMaxWidth().clickable(onClick = onClick)) {
        Row(Modifier.padding(horizontal = 16.dp, vertical = 14.dp), verticalAlignment = Alignment.CenterVertically) {
            Column(Modifier.weight(1f)) {
                Text(title, style = MaterialTheme.typography.titleSmall)
                if (sub != null) Text(sub, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1, overflow = TextOverflow.Ellipsis)
            }
            Icon(Icons.AutoMirrored.Outlined.KeyboardArrowRight, null)
        }
    }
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
        val a = r.optJSONArray("customers")
        for (i in 0 until (a?.length() ?: 0)) rows.add(a!!.getJSONObject(i))
        more = r.optBoolean("has_more"); total = r.optInt("total")
        r
    }
    GxScaffold(title = tr("কাস্টমার", "Customers"), subtitle = site.name, onBack = { nav.back() }) { pad ->
        LazyColumn(Modifier.padding(pad).fillMaxSize(), contentPadding = PaddingValues(bottom = 32.dp)) {
            item {
                OutlinedTextField(query, { query = it }, singleLine = true, leadingIcon = { Icon(Icons.Outlined.Search, null) },
                    placeholder = { Text(tr("নাম, ফোন, ইমেইল, প্রতিষ্ঠান", "Name, phone, e-mail, business")) },
                    keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search), keyboardActions = KeyboardActions(onSearch = { applied = query.trim() }),
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 6.dp))
            }
            item { ChipRow(listOf("new" to tr("নতুন আগে", "Newest"), "revenue" to tr("বেশি কেনা আগে", "Top buyers")), sort, { sort = it }) }
            item { Text(tr("মোট $total জন", "$total in total"), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(horizontal = 20.dp, vertical = 8.dp)) }
            items(rows, key = { it.optLong("id") }) { c ->
                Surface(shape = RoundedCornerShape(16.dp), color = MaterialTheme.colorScheme.surfaceContainerLow,
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 5.dp)
                        .clickable { nav.push(Route.CustomerOrders(site.id, c.optLong("id"), c.str("name") ?: c.optString("email"))) }) {
                    Column(Modifier.padding(14.dp)) {
                        Row {
                            Text(c.str("name") ?: "—", style = MaterialTheme.typography.titleSmall, modifier = Modifier.weight(1f), maxLines = 1, overflow = TextOverflow.Ellipsis)
                            Text(Fmt.money(c.optDouble("revenue")), style = MaterialTheme.typography.titleSmall)
                        }
                        Text(listOfNotNull(c.str("phone"), c.str("email"), c.str("company")).joinToString(" · "), style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 2, overflow = TextOverflow.Ellipsis)
                        Text(tr("${c.optInt("orders")} টি পেইড অর্ডার", "${c.optInt("orders")} paid order(s)") +
                            (if (c.optLong("last_order_at") > 0) " · " + tr("শেষ অর্ডার ", "last order ") + Fmt.day(c.optLong("last_order_at")) else ""),
                            style = MaterialTheme.typography.bodySmall, modifier = Modifier.padding(top = 4.dp))
                    }
                }
            }
            when {
                load.loading -> item { Loading() }
                load.error != null -> item { ErrorBox(load.error!!) { load.reload() } }
                rows.isEmpty() -> item { Empty(tr("কোনো কাস্টমার নেই", "No customers")) }
                more -> item { Column(Modifier.padding(16.dp)) { OutlinedButton(onClick = { page++ }, modifier = Modifier.fillMaxWidth()) { Text(tr("আরও দেখুন", "Load more")) } } }
            }
        }
    }
}

@Composable
fun SettingsScreen(nav: Nav, activity: MainActivity) {
    val prefs by Store.prefs.collectAsState()
    GxScaffold(title = tr("সেটিংস", "Settings"), onBack = { nav.back() }) { pad ->
        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState()).padding(vertical = 8.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Text(tr("থিম", "Theme"), style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(horizontal = 20.dp))
            ChipRow(listOf("system" to tr("ফোনের মতো", "Like the phone"), "light" to tr("লাইট", "Light"), "dark" to tr("ডার্ক", "Dark")), prefs.theme, {
                Store.setPrefs(prefs.copy(theme = it))
            })
            Text(tr("ভাষা", "Language"), style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(start = 20.dp, end = 20.dp, top = 8.dp))
            ChipRow(listOf("bn" to "বাংলা", "en" to "English"), prefs.lang, { Store.setPrefs(prefs.copy(lang = it)) })
            Block(Modifier.padding(horizontal = 16.dp).padding(top = 8.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Column(Modifier.weight(1f)) {
                        Text(tr("ফোনের লক দিয়ে খুলুন", "Open with the phone's lock"), style = MaterialTheme.typography.bodyLarge)
                        Text(
                            if (activity.canLock()) tr("অর্ডার ও রিপোর্ট দেখতে আঙুলের ছাপ/পিন লাগবে", "Fingerprint or PIN needed to see orders and reports")
                            else tr("ফোনে স্ক্রিন লক চালু নেই", "This phone has no screen lock"),
                            style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                    Switch(checked = prefs.lock, onCheckedChange = { Store.setPrefs(prefs.copy(lock = it)) })
                }
            }
        }
    }
}
