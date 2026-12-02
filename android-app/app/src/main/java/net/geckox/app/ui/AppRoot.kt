package net.geckox.app.ui

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.BarChart
import androidx.compose.material.icons.outlined.Campaign
import androidx.compose.material.icons.outlined.Home
import androidx.compose.material.icons.outlined.Lock
import androidx.compose.material.icons.outlined.MoreHoriz
import androidx.compose.material.icons.outlined.ReceiptLong
import androidx.compose.material3.Button
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.unit.dp
import net.geckox.app.data.Site
import net.geckox.app.data.Store
import net.geckox.app.data.tr

sealed interface Route {
    data class OrderDetail(val siteId: String, val number: String) : Route
    data class NewOrder(val siteId: String) : Route
    data object AddSite : Route
    data class SiteDetail(val siteId: String) : Route
    data class Customers(val siteId: String) : Route
    data class CustomerOrders(val siteId: String, val userId: Long, val name: String) : Route
    data object Settings : Route
}

enum class Tab { Home, Orders, Reports, Campaigns, More }

class Nav(private val stack: MutableList<Route>) {
    fun push(r: Route) { stack.add(r) }
    fun back() { if (stack.isNotEmpty()) stack.removeAt(stack.lastIndex) }
    fun replace(r: Route) { back(); push(r) }
}

@Composable
fun AppRoot(activity: MainActivity) {
    val locked by activity.locked
    if (locked) {
        LockScreen { activity.unlock() }
        return
    }
    val sites by Store.sites.collectAsState()
    val stack = remember { mutableStateListOf<Route>() }
    val nav = remember { Nav(stack) }
    var tab by remember { mutableStateOf(Tab.Home) }
    var siteId by remember { mutableStateOf<String?>(null) }
    var ordersStatus by remember { mutableStateOf("all") }
    val admins = sites.filter { it.hasAdmin }
    val site: Site? = admins.firstOrNull { it.id == siteId } ?: admins.firstOrNull()

    val open by activity.openRequest
    LaunchedEffect(open) {
        val o = open ?: return@LaunchedEffect
        if (o.startsWith("orders:")) {
            siteId = o.removePrefix("orders:")
            ordersStatus = "attention"
            stack.clear()
            tab = Tab.Orders
        }
        activity.openRequest.value = null
    }

    BackHandler(enabled = stack.isNotEmpty()) { nav.back() }
    BackHandler(enabled = stack.isEmpty() && tab != Tab.Home) { tab = Tab.Home }

    val top = stack.lastOrNull()
    if (top != null) {
        when (top) {
            is Route.OrderDetail -> OrderDetailScreen(nav, top.siteId, top.number)
            is Route.NewOrder -> NewOrderScreen(nav, top.siteId)
            Route.AddSite -> AddSiteScreen(nav)
            is Route.SiteDetail -> SiteDetailScreen(nav, top.siteId)
            is Route.Customers -> CustomersScreen(nav, top.siteId)
            is Route.CustomerOrders -> OrdersScreen(nav, Store.site(top.siteId), emptyList(), {}, "all", {}, userId = top.userId, title = top.name)
            Route.Settings -> SettingsScreen(nav, activity)
        }
        return
    }

    Scaffold(
        bottomBar = {
            NavigationBar {
                fun item(t: Tab, icon: ImageVector, label: String) = Triple(t, icon, label)
                listOf(
                    item(Tab.Home, Icons.Outlined.Home, tr("হোম", "Home")),
                    item(Tab.Orders, Icons.Outlined.ReceiptLong, tr("অর্ডার", "Orders")),
                    item(Tab.Reports, Icons.Outlined.BarChart, tr("রিপোর্ট", "Reports")),
                    item(Tab.Campaigns, Icons.Outlined.Campaign, tr("ক্যাম্পেইন", "Campaigns")),
                    item(Tab.More, Icons.Outlined.MoreHoriz, tr("আরও", "More")),
                ).forEach { (t, icon, label) ->
                    NavigationBarItem(selected = tab == t, onClick = { tab = t }, icon = { Icon(icon, null) }, label = { Text(label, maxLines = 1) })
                }
            }
        },
    ) { pad ->
        Column(Modifier.padding(bottom = pad.calculateBottomPadding()).fillMaxSize()) {
            val pick: (Site) -> Unit = { siteId = it.id }
            when (tab) {
                Tab.Home -> HomeScreen(nav, sites) { id -> siteId = id; ordersStatus = "attention"; tab = Tab.Orders }
                Tab.Orders -> if (site == null) NoAdmin(nav) else OrdersScreen(nav, site, admins, pick, ordersStatus, { ordersStatus = it })
                Tab.Reports -> if (site == null) NoAdmin(nav) else ReportsScreen(nav, site, admins, pick)
                Tab.Campaigns -> if (site == null) NoAdmin(nav) else CampaignsScreen(site, admins, pick)
                Tab.More -> MoreScreen(nav, site)
            }
        }
    }
}

@Composable
fun NoAdmin(nav: Nav) {
    Column(Modifier.fillMaxSize(), verticalArrangement = Arrangement.Center) {
        Empty(
            tr("অর্ডার ও রিপোর্ট দেখতে ওয়েবসাইট যুক্ত করুন", "Connect a website to see orders and reports"),
            tr("ওয়েবসাইটের অ্যাডমিনে Settings → Mobile app → Connect a phone চাপুন, তারপর QR স্ক্যান করুন।",
                "In the website admin open Settings → Mobile app → Connect a phone, then scan the QR."),
        ) { Button(onClick = { nav.push(Route.AddSite) }) { Text(tr("ওয়েবসাইট যোগ করুন", "Add website")) } }
    }
}

@Composable
fun LockScreen(onUnlock: () -> Unit) {
    LaunchedEffect(Unit) { onUnlock() }
    Column(Modifier.fillMaxSize().padding(32.dp), verticalArrangement = Arrangement.Center, horizontalAlignment = Alignment.CenterHorizontally) {
        Icon(Icons.Outlined.Lock, null, modifier = Modifier.size(48.dp), tint = MaterialTheme.colorScheme.primary)
        Text(tr("GeckoX লক করা আছে", "GeckoX is locked"), style = MaterialTheme.typography.titleLarge, modifier = Modifier.padding(top = 16.dp))
        Button(onClick = onUnlock, modifier = Modifier.padding(top = 20.dp)) { Text(tr("আনলক করুন", "Unlock")) }
    }
}
