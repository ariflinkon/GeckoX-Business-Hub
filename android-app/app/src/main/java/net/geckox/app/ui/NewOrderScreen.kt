package net.geckox.app.ui

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ArrowDropDown
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.input.KeyboardCapitalization
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import kotlinx.coroutines.launch
import net.geckox.app.data.AdminApi
import net.geckox.app.data.ApiException
import net.geckox.app.data.Store
import net.geckox.app.data.str
import net.geckox.app.data.tr
import org.json.JSONArray
import org.json.JSONObject

/** A new order typed in on the phone: a phone or shop sale, paid now (cash, bKash…) or left pending. */
@Composable
fun NewOrderScreen(nav: Nav, siteId: String) {
    val site = Store.site(siteId) ?: return
    val scope = rememberCoroutineScope()
    val catalog = rememberLoad(siteId) { AdminApi.catalog(site) }
    var kind by remember { mutableStateOf("product") }
    var product by remember { mutableStateOf<JSONObject?>(null) }
    var plan by remember { mutableStateOf<JSONObject?>(null) }
    var name by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var company by remember { mutableStateOf("") }
    var amount by remember { mutableStateOf("") }
    var paid by remember { mutableStateOf(true) }
    var method by remember { mutableStateOf("Cash") }
    var trx by remember { mutableStateOf("") }
    var note by remember { mutableStateOf("") }
    var busy by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    val bn = Store.prefs.value.lang != "en"

    fun label(o: JSONObject) = (if (bn) o.str("name_bn") else null) ?: o.str("name") ?: "—"

    GxScaffold(title = tr("নতুন অর্ডার", "New order"), subtitle = site.name, onBack = { nav.back() }) { pad ->
        val data = catalog.data
        if (data == null) {
            Column(Modifier.padding(pad)) { if (catalog.loading) Loading() else ErrorBox(catalog.error ?: "") { catalog.reload() } }
            return@GxScaffold
        }
        val products = data.optJSONArray("products") ?: JSONArray()
        val list = (0 until products.length()).map { products.getJSONObject(it) }.filter { it.optString("kind") == kind }
        val methods = data.optJSONArray("methods")?.let { a -> (0 until a.length()).map { a.getString(it) } } ?: listOf("Cash")

        Column(Modifier.padding(pad).fillMaxSize().verticalScroll(rememberScrollState())) { Centered(maxWidth = 720.dp) {
        Column(Modifier.padding(vertical = 8.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            Tabs(listOf("product" to tr("প্রোডাক্ট", "Product"), "service" to tr("সার্ভিস প্যাকেজ", "Service package")), kind, {
                kind = it; product = null; plan = null; amount = ""
            }, Modifier.padding(horizontal = 16.dp))
            Column(Modifier.padding(horizontal = 16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                Picker(tr("কী বিক্রি হলো", "What was sold"), product?.let { label(it) }, list.map { label(it) + if (!it.optBoolean("active", true)) tr(" (বন্ধ)", " (hidden)") else "" }) { i ->
                    product = list[i]
                    val plans = list[i].optJSONArray("plans")
                    plan = if (plans != null && plans.length() == 1) plans.getJSONObject(0) else null
                    amount = plan?.let { Fmt.num(it.optDouble("price")).replace(",", "") } ?: ""
                }
                product?.optJSONArray("plans")?.let { plans ->
                    val ps = (0 until plans.length()).map { plans.getJSONObject(it) }
                    Picker(tr("প্ল্যান", "Plan"), plan?.let { label(it) + " · " + Fmt.period(it.optString("period")) },
                        ps.map { label(it) + " · " + Fmt.period(it.optString("period")) + " · " + Fmt.money(it.optDouble("price")) }) { i ->
                        plan = ps[i]
                        amount = Fmt.num(ps[i].optDouble("price")).replace(",", "")
                    }
                }
                Text(tr("কাস্টমার", "Customer"), style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(top = 6.dp))
                Field(name, { name = it }, tr("নাম", "Name"), cap = KeyboardCapitalization.Words)
                Field(phone, { phone = it }, tr("ফোন", "Phone"), type = KeyboardType.Phone)
                Field(email, { email = it }, tr("ইমেইল (লাইসেন্স ও অ্যাকাউন্ট এখানে যাবে)", "E-mail (license and account go here)"), type = KeyboardType.Email)
                Field(company, { company = it }, tr("প্রতিষ্ঠান (ঐচ্ছিক)", "Business (optional)"), cap = KeyboardCapitalization.Words)

                Text(tr("পেমেন্ট", "Payment"), style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(top = 6.dp))
                Field(amount, { amount = it.filter { c -> c.isDigit() || c == '.' } }, tr("দাম (৳)", "Price (৳)"), type = KeyboardType.Decimal)
                Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.fillMaxWidth()) {
                    Column(Modifier.weight(1f)) {
                        Text(tr("টাকা পেয়েছি", "Money received"), style = MaterialTheme.typography.bodyLarge)
                        Text(if (paid) tr("সাথে সাথে পেইড হবে, লাইসেন্স ইমেইলে যাবে", "Marked paid now; the license is e-mailed")
                            else tr("পেন্ডিং থাকবে; কাস্টমারকে অনলাইন পেমেন্ট লিংক দিতে পারবেন", "Stays pending; you get an online payment link for the customer"),
                            style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                    Switch(checked = paid, onCheckedChange = { paid = it })
                }
            }
            ChipRow(methods.map { it to it }, method, { method = it })
            Column(Modifier.padding(horizontal = 16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                if (method != "Cash") Field(trx, { trx = it.uppercase() }, "TrxID", cap = KeyboardCapitalization.Characters)
                Field(note, { note = it }, tr("নোট (ঐচ্ছিক)", "Note (optional)"), single = false)
                error?.let { Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodyMedium) }
                Button(
                    onClick = {
                        busy = true; error = null
                        val body = JSONObject().put("plan_id", plan!!.getLong("id")).put("customer_name", name.trim()).put("phone", phone.trim())
                            .put("email", email.trim()).put("company", company.trim().ifBlank { null } ?: JSONObject.NULL)
                            .put("paid", paid).put("method", method).put("trx", trx.trim().ifBlank { null } ?: JSONObject.NULL)
                            .put("note", note.trim().ifBlank { null } ?: JSONObject.NULL)
                        amount.toDoubleOrNull()?.let { body.put("amount", it) }
                        scope.launch {
                            try {
                                val r = AdminApi.createOrder(site, body)
                                nav.replace(Route.OrderDetail(site.id, r.getJSONObject("order").getString("number"), fresh = !paid))
                            } catch (e: ApiException) {
                                error = friendly(e)
                            }
                            busy = false
                        }
                    },
                    enabled = !busy && plan != null && name.isNotBlank() && phone.length >= 6 && email.contains("@"),
                    shape = SmallCorner,
                    modifier = Modifier.fillMaxWidth().height(52.dp),
                ) {
                    if (busy) CircularProgressIndicator(Modifier.height(22.dp)) else Text(tr("অর্ডার তৈরি করুন", "Create order"))
                }
                Text(tr("নতুন কাস্টমার হলে ওয়েবসাইটে তাঁর অ্যাকাউন্ট খুলে যাবে; তিনি Google দিয়ে বা পাসওয়ার্ড রিসেট করে ঢুকতে পারবেন।",
                    "A new customer gets an account on the website; they sign in with Google or by resetting the password."),
                    style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(bottom = 24.dp))
            }
        }
        } }
    }
}

@Composable
private fun Field(value: String, onChange: (String) -> Unit, label: String, type: KeyboardType = KeyboardType.Text,
                  cap: KeyboardCapitalization = KeyboardCapitalization.Sentences, single: Boolean = true) {
    OutlinedTextField(value, onChange, label = { Text(label) }, singleLine = single, minLines = if (single) 1 else 2, shape = SmallCorner,
        keyboardOptions = KeyboardOptions(keyboardType = type, capitalization = cap), modifier = Modifier.fillMaxWidth())
}

/** A tappable field that opens a list. */
@Composable
private fun Picker(label: String, value: String?, options: List<String>, onPick: (Int) -> Unit) {
    var open by remember { mutableStateOf(false) }
    Box {
        OutlinedTextField(
            value ?: "", {}, readOnly = true, enabled = false, label = { Text(label) },
            trailingIcon = { Icon(Icons.Filled.ArrowDropDown, null) },
            colors = androidx.compose.material3.OutlinedTextFieldDefaults.colors(
                disabledTextColor = MaterialTheme.colorScheme.onSurface, disabledBorderColor = MaterialTheme.colorScheme.outline,
                disabledLabelColor = MaterialTheme.colorScheme.onSurfaceVariant, disabledTrailingIconColor = MaterialTheme.colorScheme.onSurfaceVariant,
            ),
            modifier = Modifier.fillMaxWidth().clickable { open = true },
        )
        DropdownMenu(expanded = open, onDismissRequest = { open = false }) {
            if (options.isEmpty()) DropdownMenuItem(text = { Text(tr("কিছু নেই", "Nothing here")) }, onClick = { open = false })
            options.forEachIndexed { i, o -> DropdownMenuItem(text = { Text(o) }, onClick = { open = false; onPick(i) }) }
        }
    }
}
