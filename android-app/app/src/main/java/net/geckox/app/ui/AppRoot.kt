package net.geckox.app.ui

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ReceiptLong
import androidx.compose.material.icons.outlined.BarChart
import androidx.compose.material.icons.outlined.Campaign
import androidx.compose.material.icons.outlined.Lock
import androidx.compose.material.icons.outlined.MoreHoriz
import androidx.compose.material.icons.outlined.QrCodeScanner
import androidx.compose.material.icons.outlined.SpaceDashboard
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import net.geckox.app.data.Site
import net.geckox.app.data.Store
import net.geckox.app.data.tr

sealed interface Route {
    data class OrderDetail(val siteId: String, val number: String, val fresh: Boolean = false) : Route
    data class NewOrder(val siteId: String) : Route
    data object AddSite : Route
    data class SiteDetail(val siteId: String) : Route
    data class Customers(val siteId: String) : Route
    data class CustomerOrders(val siteId: String, val userId: Long, val name: String) : Route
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
    var openOrder by remember { mutableStateOf<String?>(null) }
    val admins = sites.filter { it.hasAdmin }
    val site: Site? = admins.firstOrNull { it.id == siteId } ?: admins.firstOrNull()
    val w = width()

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
            is Route.OrderDetail -> OrderDetailScreen(nav, top.siteId, top.number, fresh = top.fresh)
            is Route.NewOrder -> NewOrderScreen(nav, top.siteId)
            Route.AddSite -> AddSiteScreen(nav)
            is Route.SiteDetail -> SiteDetailScreen(nav, top.siteId)
            is Route.Customers -> CustomersScreen(nav, top.siteId)
            is Route.CustomerOrders -> OrdersScreen(nav, Store.site(top.siteId), emptyList(), {}, "all", {}, userId = top.userId, title = top.name)
        }
        return
    }

    val pick: (Site) -> Unit = { siteId = it.id; openOrder = null }
    val items = listOf(
        Triple(Tab.Home, Icons.Outlined.SpaceDashboard, tr("হোম", "Home")),
        Triple(Tab.Orders, Icons.AutoMirrored.Outlined.ReceiptLong, tr("অর্ডার", "Orders")),
        Triple(Tab.Reports, Icons.Outlined.BarChart, tr("রিপোর্ট", "Reports")),
        Triple(Tab.Campaigns, Icons.Outlined.Campaign, tr("ক্যাম্পেইন", "Campaigns")),
        Triple(Tab.More, Icons.Outlined.MoreHoriz, tr("আরও", "More")),
    )

    @Composable
    fun Body(modifier: Modifier) {
        Box(modifier) {
            when (tab) {
                Tab.Home -> if (site == null) NoAdmin(nav, sites.isNotEmpty()) else HomeScreen(nav, site, admins, pick,
                    openOrders = { status -> ordersStatus = status; tab = Tab.Orders })
                Tab.Orders -> if (site == null) NoAdmin(nav, sites.isNotEmpty()) else if (w == Width.Expanded) {
                    // Tablet landscape: list on the left, the order on the right.
                    Row(Modifier.fillMaxSize()) {
                        Box(Modifier.width(420.dp).fillMaxHeight()) {
                            OrdersScreen(nav, site, admins, pick, ordersStatus, { ordersStatus = it }, onOpen = { openOrder = it }, selected = openOrder)
                        }
                        VerticalDivider(thickness = 0.5.dp, color = MaterialTheme.colorScheme.outlineVariant)
                        Box(Modifier.weight(1f).fillMaxHeight()) {
                            val n = openOrder
                            if (n == null) Empty(tr("একটি অর্ডার বেছে নিন", "Pick an order"), tr("বাঁ দিকের তালিকা থেকে যেকোনো অর্ডারে চাপুন।", "Tap any order in the list."))
                            else key(site.id, n) { OrderDetailScreen(nav, site.id, n, embedded = true) }
                        }
                    }
                } else OrdersScreen(nav, site, admins, pick, ordersStatus, { ordersStatus = it })
                Tab.Reports -> if (site == null) NoAdmin(nav, sites.isNotEmpty()) else ReportsScreen(nav, site, admins, pick)
                Tab.Campaigns -> if (site == null) NoAdmin(nav, sites.isNotEmpty()) else CampaignsScreen(site, admins, pick)
                Tab.More -> MoreScreen(nav, site, activity)
            }
        }
    }

    if (w != Width.Compact) {
        // Tablet: navigation rail on the left.
        Row(Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)) {
            NavigationRail(
                containerColor = MaterialTheme.colorScheme.surfaceContainerLow,
                header = {
                    Text("GX", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary,
                        modifier = Modifier.padding(vertical = 12.dp))
                },
                modifier = Modifier.fillMaxHeight(),
            ) {
                Spacer(Modifier.weight(1f))
                items.forEach { (t, icon, label) ->
                    NavigationRailItem(selected = tab == t, onClick = { tab = t }, icon = { Icon(icon, null) }, label = { Text(label, maxLines = 1) })
                }
                Spacer(Modifier.weight(1f))
            }
            Body(Modifier.weight(1f).fillMaxHeight())
        }
    } else {
        Scaffold(
            bottomBar = {
                NavigationBar(containerColor = MaterialTheme.colorScheme.surfaceContainerLow, tonalElevation = 0.dp) {
                    items.forEach { (t, icon, label) ->
                        NavigationBarItem(selected = tab == t, onClick = { tab = t }, icon = { Icon(icon, null) }, label = { Text(label, maxLines = 1) })
                    }
                }
            },
        ) { pad ->
            Body(Modifier.padding(bottom = pad.calculateBottomPadding()).fillMaxSize())
        }
    }
}

@Composable
fun NoAdmin(nav: Nav, smsOnly: Boolean) {
    Column(Modifier.fillMaxSize().statusBarsPadding(), verticalArrangement = Arrangement.Center) {
        Empty(
            tr("অর্ডার ও রিপোর্ট দেখতে ওয়েবসাইট যুক্ত করুন", "Connect a website to see orders and reports"),
            (if (smsOnly) tr("SMS গেটওয়ের অবস্থা \"আরও\" পাতায় আছে। ", "The SMS gateway's status is on the More page. ") else "") +
                tr("ওয়েবসাইটের অ্যাডমিনে Outreach → Channel Settings → SMS → Connect a phone চাপুন, তারপর QR স্ক্যান করুন।",
                    "In the website admin open Outreach → Channel Settings → SMS → Connect a phone, then scan the QR."),
        ) {
            GxButton(tr("QR স্ক্যান করে যুক্ত করুন", "Scan QR to connect"), { nav.push(Route.AddSite) }, icon = { Icon(Icons.Outlined.QrCodeScanner, null) })
        }
    }
}

@Composable
fun LockScreen(onUnlock: () -> Unit) {
    LaunchedEffect(Unit) { onUnlock() }
    Column(Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background).padding(32.dp), verticalArrangement = Arrangement.Center,
        horizontalAlignment = Alignment.CenterHorizontally) {
        Icon(Icons.Outlined.Lock, null, modifier = Modifier.size(40.dp), tint = MaterialTheme.colorScheme.primary)
        Text(tr("GeckoX লক করা আছে", "GeckoX is locked"), style = MaterialTheme.typography.titleLarge, modifier = Modifier.padding(top = 16.dp))
        GxButton(tr("আনলক করুন", "Unlock"), onUnlock, Modifier.padding(top = 20.dp))
    }
}
