package net.geckox.app.ui

import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.gestures.detectTapGestures
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.KeyboardArrowRight
import androidx.compose.material.icons.filled.ArrowDropDown
import androidx.compose.material.icons.outlined.ErrorOutline
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.StrokeJoin
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.platform.LocalConfiguration
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import net.geckox.app.data.ApiException
import net.geckox.app.data.Site
import net.geckox.app.data.Store
import net.geckox.app.data.tr
import org.json.JSONArray
import org.json.JSONObject

// ------------------------------------------------------------------ data loading

/** Loads data in the background; [reload] runs it again. */
class Load<T> {
    var data by mutableStateOf<T?>(null)
    var error by mutableStateOf<String?>(null)
    var loading by mutableStateOf(true)
    var tick by mutableIntStateOf(0)
    fun reload() { tick++ }
}

@Composable
fun <T> rememberLoad(vararg keys: Any?, block: suspend () -> T): Load<T> {
    val state = remember(*keys) { Load<T>() }
    LaunchedEffect(*keys, state.tick) {
        state.loading = true
        state.error = null
        try {
            state.data = block()
        } catch (e: ApiException) {
            state.error = friendly(e)
        } catch (e: Exception) {
            state.error = e.message ?: tr("কিছু একটা সমস্যা হয়েছে", "Something went wrong")
        }
        state.loading = false
    }
    return state
}

fun friendly(e: ApiException): String = when (e.code) {
    "NETWORK" -> tr("ইন্টারনেট সংযোগ নেই বা ওয়েবসাইটে পৌঁছানো যাচ্ছে না।", "No connection, or the website can't be reached.")
    "UNAUTHORIZED" -> tr("এই ফোনটি ওয়েবসাইট থেকে বিচ্ছিন্ন। অ্যাডমিন থেকে আবার যুক্ত করুন।", "This phone was disconnected. Connect it again from the admin.")
    "TOO_MANY" -> tr("খুব দ্রুত চেষ্টা হচ্ছে, একটু পরে আবার চেষ্টা করুন।", "Too many tries. Wait a moment.")
    else -> e.message ?: e.code
}

fun JSONArray?.objects(): List<JSONObject> = if (this == null) emptyList() else (0 until length()).map { getJSONObject(it) }

// ------------------------------------------------------------------ screen size

/** Phone (< 600 dp), tablet portrait / big phone landscape (600–839), tablet landscape (≥ 840). */
enum class Width { Compact, Medium, Expanded }

@Composable
fun width(): Width {
    val w = LocalConfiguration.current.screenWidthDp
    return when {
        w >= 840 -> Width.Expanded
        w >= 600 -> Width.Medium
        else -> Width.Compact
    }
}

@Composable
fun isWide() = width() != Width.Compact

/** Horizontal page padding: 16 dp on phones, more on tablets. */
@Composable
fun gutter(): Dp = when (width()) { Width.Compact -> 16.dp; Width.Medium -> 24.dp; Width.Expanded -> 32.dp }

/** Keeps content at a readable width on tablets, centred. */
@Composable
fun Centered(maxWidth: Dp = 1120.dp, content: @Composable () -> Unit) {
    Box(Modifier.fillMaxWidth(), contentAlignment = Alignment.TopCenter) {
        Box(Modifier.widthIn(max = maxWidth).fillMaxWidth()) { content() }
    }
}

/** Two columns on tablets, one on phones. */
@Composable
fun Columns2(left: @Composable ColumnScope.() -> Unit, right: @Composable ColumnScope.() -> Unit, gap: Dp = 28.dp) {
    if (isWide()) {
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(gap)) {
            Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(gap), content = left)
            Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(gap), content = right)
        }
    } else {
        Column(Modifier.fillMaxWidth(), verticalArrangement = Arrangement.spacedBy(gap)) { left(); right() }
    }
}

// ------------------------------------------------------------------ building blocks (flat, no borders, small corners)

/** A titled section on the page background: title row, then content. No box around it. */
@Composable
fun Section(title: String?, modifier: Modifier = Modifier, action: (@Composable () -> Unit)? = null, content: @Composable ColumnScope.() -> Unit) {
    Column(modifier.fillMaxWidth()) {
        if (title != null) {
            Row(Modifier.fillMaxWidth().heightIn(min = 36.dp).padding(bottom = 6.dp), verticalAlignment = Alignment.CenterVertically) {
                Text(title, style = MaterialTheme.typography.titleMedium, modifier = Modifier.weight(1f))
                action?.invoke()
            }
        }
        content()
    }
}

/** A tonal panel for charts and highlights. */
@Composable
fun Panel(modifier: Modifier = Modifier, color: Color = MaterialTheme.colorScheme.surfaceContainerLow, padding: Dp = 16.dp, content: @Composable ColumnScope.() -> Unit) {
    Surface(modifier = modifier.fillMaxWidth(), shape = Corner, color = color) {
        Column(Modifier.padding(padding), content = content)
    }
}

@Composable
fun Hairline(modifier: Modifier = Modifier) = HorizontalDivider(modifier, thickness = 0.5.dp, color = MaterialTheme.colorScheme.outlineVariant)

/** One KPI: small label, big number, optional note. Flat tile. */
@Composable
fun Kpi(label: String, value: String, modifier: Modifier = Modifier, note: String? = null, noteColor: Color = Color.Unspecified, onClick: (() -> Unit)? = null) {
    Column(
        modifier.clip(Corner).background(MaterialTheme.colorScheme.surfaceContainerLow)
            .let { if (onClick != null) it.clickable(onClick = onClick) else it }.padding(horizontal = 14.dp, vertical = 12.dp),
    ) {
        Text(label, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1, overflow = TextOverflow.Ellipsis)
        Text(value, style = NumStyle, maxLines = 1, overflow = TextOverflow.Ellipsis, modifier = Modifier.padding(top = 4.dp))
        if (note != null) Text(note, style = MaterialTheme.typography.bodySmall, maxLines = 1, overflow = TextOverflow.Ellipsis,
            color = if (noteColor == Color.Unspecified) MaterialTheme.colorScheme.onSurfaceVariant else noteColor, modifier = Modifier.padding(top = 2.dp))
    }
}

data class KpiItem(val label: String, val value: String, val note: String? = null, val noteColor: Color = Color.Unspecified, val onClick: (() -> Unit)? = null)

/** KPI tiles: 2 a row on phones, 4 on tablets. */
@Composable
fun KpiGrid(items: List<KpiItem>, columns: Int = if (isWide()) 4 else 2) {
    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
        items.chunked(columns).forEach { row ->
            Row(Modifier.height(IntrinsicSize.Min), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                row.forEach { Kpi(it.label, it.value, Modifier.weight(1f).fillMaxHeight(), it.note, it.noteColor, it.onClick) }
                repeat(columns - row.size) { Spacer(Modifier.weight(1f)) }
            }
        }
    }
}

/** Status: a coloured dot and a word. */
@Composable
fun Status(text: String, color: Color, modifier: Modifier = Modifier) {
    Row(modifier, verticalAlignment = Alignment.CenterVertically) {
        Box(Modifier.size(8.dp).clip(CircleShape).background(color))
        Text(text, style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(start = 6.dp), maxLines = 1)
    }
}

/** Small square-cornered tag. */
@Composable
fun Tag(text: String, color: Color) {
    Text(
        text, style = MaterialTheme.typography.labelMedium, color = color, fontWeight = FontWeight.SemiBold, maxLines = 1,
        modifier = Modifier.clip(SmallCorner).background(color.copy(alpha = 0.12f)).padding(horizontal = 7.dp, vertical = 2.dp),
    )
}

fun paymentColor(status: String): Color = when (status) {
    "paid" -> Good
    "pending" -> Warn
    "refunded" -> Color(0xFF6D4C9F)
    else -> Bad
}

/** Text tabs with an underline: channel, kind, chart range. Scrolls sideways when they don't fit. */
@Composable
fun <T> Tabs(options: List<Pair<T, String>>, selected: T, onSelect: (T) -> Unit, modifier: Modifier = Modifier, onDark: Boolean = false) {
    val active = if (onDark) Spark else MaterialTheme.colorScheme.onBackground
    val idle = if (onDark) Color.White.copy(alpha = 0.6f) else MaterialTheme.colorScheme.onSurfaceVariant
    val line = if (onDark) Spark else MaterialTheme.colorScheme.primary
    Row(modifier.horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(18.dp)) {
        options.forEach { (value, label) ->
            val on = value == selected
            Column(Modifier.clickable { onSelect(value) }.padding(top = 6.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                Text(label, style = MaterialTheme.typography.labelLarge, color = if (on) active else idle,
                    fontWeight = if (on) FontWeight.SemiBold else FontWeight.Medium, modifier = Modifier.padding(bottom = 6.dp))
                Box(Modifier.height(2.dp).width(if (on) 24.dp else 0.dp).background(line))
            }
        }
    }
}

/** A row of choice chips that scrolls sideways. */
@Composable
fun <T> ChipRow(options: List<Pair<T, String>>, selected: T, onSelect: (T) -> Unit, modifier: Modifier = Modifier, padding: Dp = gutter()) {
    Row(modifier.fillMaxWidth().horizontalScroll(rememberScrollState()).padding(horizontal = padding), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
        options.forEach { (value, label) ->
            FilterChip(selected = value == selected, onClick = { onSelect(value) }, label = { Text(label, style = MaterialTheme.typography.labelLarge) },
                shape = SmallCorner)
        }
    }
}

@Composable
fun Loading(modifier: Modifier = Modifier) {
    Box(modifier.fillMaxWidth().padding(40.dp), contentAlignment = Alignment.Center) { CircularProgressIndicator(strokeWidth = 3.dp) }
}

@Composable
fun ErrorBox(message: String, onRetry: () -> Unit) {
    Column(Modifier.fillMaxWidth().padding(32.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        Icon(Icons.Outlined.ErrorOutline, null, tint = MaterialTheme.colorScheme.error, modifier = Modifier.size(32.dp))
        Text(message, style = MaterialTheme.typography.bodyLarge, textAlign = TextAlign.Center, modifier = Modifier.padding(vertical = 12.dp))
        GxButton(tr("আবার চেষ্টা করুন", "Try again"), onRetry)
    }
}

@Composable
fun Empty(title: String, text: String? = null, action: (@Composable () -> Unit)? = null) {
    Column(Modifier.fillMaxWidth().padding(horizontal = 32.dp, vertical = 40.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        Text(title, style = MaterialTheme.typography.titleMedium, textAlign = TextAlign.Center)
        if (text != null) Text(text, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant,
            textAlign = TextAlign.Center, modifier = Modifier.padding(top = 6.dp).widthIn(max = 460.dp))
        if (action != null) { Spacer(Modifier.height(16.dp)); action() }
    }
}

// ------------------------------------------------------------------ buttons (Material buttons are pill-shaped by default)

@Composable
fun GxButton(text: String, onClick: () -> Unit, modifier: Modifier = Modifier, enabled: Boolean = true, colors: ButtonColors = ButtonDefaults.buttonColors(),
             icon: (@Composable () -> Unit)? = null) {
    Button(onClick, modifier.heightIn(min = 44.dp), enabled = enabled, shape = SmallCorner, colors = colors) {
        if (icon != null) { icon(); Spacer(Modifier.width(8.dp)) }
        Text(text)
    }
}

@Composable
fun GxOutlined(text: String, onClick: () -> Unit, modifier: Modifier = Modifier, enabled: Boolean = true, icon: (@Composable () -> Unit)? = null) {
    OutlinedButton(onClick, modifier.heightIn(min = 44.dp), enabled = enabled, shape = SmallCorner) {
        if (icon != null) { icon(); Spacer(Modifier.width(8.dp)) }
        Text(text)
    }
}

@Composable
fun GxTonal(text: String, onClick: () -> Unit, modifier: Modifier = Modifier, enabled: Boolean = true, icon: (@Composable () -> Unit)? = null) {
    FilledTonalButton(onClick, modifier.heightIn(min = 44.dp), enabled = enabled, shape = SmallCorner) {
        if (icon != null) { icon(); Spacer(Modifier.width(8.dp)) }
        Text(text)
    }
}

@Composable
fun GxText(text: String, onClick: () -> Unit, color: Color = Color.Unspecified, enabled: Boolean = true) {
    TextButton(onClick, enabled = enabled, shape = SmallCorner) { Text(text, color = color) }
}

// ------------------------------------------------------------------ rows

/** A list row: title, optional subtitle, trailing content; hairline under it. */
@Composable
fun ListRow(
    title: String, sub: String? = null, modifier: Modifier = Modifier, divider: Boolean = true, chevron: Boolean = false,
    leading: (@Composable () -> Unit)? = null, onClick: (() -> Unit)? = null, trailing: (@Composable () -> Unit)? = null,
) {
    Column(modifier.fillMaxWidth()) {
        Row(
            Modifier.fillMaxWidth().let { if (onClick != null) it.clickable(onClick = onClick) else it }.heightIn(min = 52.dp).padding(vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            if (leading != null) { leading(); Spacer(Modifier.width(12.dp)) }
            Column(Modifier.weight(1f)) {
                Text(title, style = MaterialTheme.typography.bodyLarge, maxLines = 2, overflow = TextOverflow.Ellipsis)
                if (sub != null) Text(sub, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 2, overflow = TextOverflow.Ellipsis)
            }
            if (trailing != null) Box(Modifier.padding(start = 12.dp)) { trailing() }
            if (chevron) Icon(Icons.AutoMirrored.Outlined.KeyboardArrowRight, null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(start = 4.dp))
        }
        if (divider) Hairline()
    }
}

/** Label on the left, value on the right; hairline under it. Tappable values show in the brand colour. */
@Composable
fun StatRow(label: String, value: String?, sub: String? = null, divider: Boolean = true, strong: Boolean = false, onClick: (() -> Unit)? = null) {
    if (value.isNullOrBlank()) return
    Column {
        Row(Modifier.fillMaxWidth().let { if (onClick != null) it.clickable(onClick = onClick) else it }.padding(vertical = 11.dp), verticalAlignment = Alignment.Top) {
            Text(label, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.weight(1f).padding(end = 12.dp))
            Column(horizontalAlignment = Alignment.End, modifier = Modifier.weight(1.2f, fill = false)) {
                Text(value, style = MaterialTheme.typography.bodyMedium, textAlign = TextAlign.End,
                    fontWeight = if (strong) FontWeight.SemiBold else FontWeight.Medium,
                    color = if (onClick != null) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurface)
                if (sub != null) Text(sub, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.End)
            }
        }
        if (divider) Hairline()
    }
}

/** A ranked line: position, name, value, thin share bar. */
@Composable
fun RankRow(rank: Int, name: String, value: String, share: Float, sub: String? = null) {
    Row(Modifier.fillMaxWidth().padding(vertical = 8.dp), verticalAlignment = Alignment.Top) {
        Text("$rank", style = MaterialTheme.typography.labelLarge, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.width(26.dp))
        Column(Modifier.weight(1f)) {
            Row(verticalAlignment = Alignment.Top) {
                Column(Modifier.weight(1f)) {
                    Text(name, style = MaterialTheme.typography.bodyMedium, maxLines = 2, overflow = TextOverflow.Ellipsis)
                    if (sub != null) Text(sub, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1, overflow = TextOverflow.Ellipsis)
                }
                Text(value, style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold, modifier = Modifier.padding(start = 12.dp))
            }
            Bar(share, Modifier.padding(top = 6.dp))
        }
    }
}

@Composable
fun Bar(share: Float, modifier: Modifier = Modifier, color: Color = MaterialTheme.colorScheme.primary, height: Dp = 4.dp) {
    Box(modifier.fillMaxWidth().height(height).clip(SmallCorner).background(MaterialTheme.colorScheme.surfaceContainerHighest)) {
        Box(Modifier.fillMaxWidth(share.coerceIn(0.01f, 1f)).height(height).background(color))
    }
}

/** Two-part split bar with a legend (products vs services, etc.). */
@Composable
fun SplitBar(a: Pair<String, Double>, b: Pair<String, Double>, format: (Double) -> String, colorA: Color = MaterialTheme.colorScheme.primary,
             colorB: Color = Warn) {
    val total = (a.second + b.second).takeIf { it > 0 } ?: 1.0
    val share = (a.second / total).toFloat()
    Row(Modifier.fillMaxWidth().height(10.dp).clip(SmallCorner).background(MaterialTheme.colorScheme.surfaceContainerHighest)) {
        if (a.second > 0) Box(Modifier.weight(share.coerceAtLeast(0.001f)).fillMaxHeight().background(colorA))
        if (b.second > 0) Box(Modifier.weight((1f - share).coerceAtLeast(0.001f)).fillMaxHeight().background(colorB))
    }
    Row(Modifier.fillMaxWidth().padding(top = 10.dp)) {
        Legend(a.first, format(a.second), "${Math.round(a.second / total * 100)}%", colorA, Modifier.weight(1f))
        Legend(b.first, format(b.second), "${Math.round(b.second / total * 100)}%", colorB, Modifier.weight(1f))
    }
}

@Composable
private fun Legend(label: String, value: String, pct: String, color: Color, modifier: Modifier) {
    Column(modifier) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Box(Modifier.size(8.dp).background(color))
            Text("$label · $pct", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(start = 6.dp))
        }
        Text(value, style = MaterialTheme.typography.titleSmall, modifier = Modifier.padding(top = 2.dp))
    }
}

/** Funnel: each step's bar is its share of the first step. */
@Composable
fun Funnel(steps: List<Pair<String, Int>>, color: Color = MaterialTheme.colorScheme.primary) {
    val top = steps.maxOfOrNull { it.second }?.takeIf { it > 0 } ?: 1
    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        steps.forEachIndexed { i, (label, n) ->
            Column {
                Row(verticalAlignment = Alignment.Bottom) {
                    Text(label, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
                    Text(Fmt.num(n), style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold)
                    if (i > 0 && steps[0].second > 0) Text("  ${n * 100 / steps[0].second}%", style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Bar(n.toFloat() / top, Modifier.padding(top = 5.dp), color = color.copy(alpha = (1f - i * 0.14f).coerceAtLeast(0.35f)), height = 8.dp)
            }
        }
    }
}

// ------------------------------------------------------------------ growth chart

data class Point(val label: String, val value: Double, val orders: Int = 0)

/**
 * Area chart for growth: a line with a soft fill, faint guide lines, first/middle/last labels. Tap a point to read it.
 * [onDark] draws it for the deep green hero band.
 */
@Composable
fun AreaChart(points: List<Point>, modifier: Modifier = Modifier, height: Dp = 180.dp, onDark: Boolean = false, format: (Double) -> String = { Fmt.money(it) }) {
    if (points.isEmpty()) return
    val line = if (onDark) Spark else MaterialTheme.colorScheme.primary
    val guide = if (onDark) Color.White.copy(alpha = 0.10f) else MaterialTheme.colorScheme.outlineVariant
    val muted = if (onDark) Color.White.copy(alpha = 0.65f) else MaterialTheme.colorScheme.onSurfaceVariant
    val strong = if (onDark) Color.White else MaterialTheme.colorScheme.onSurface
    var picked by remember(points) { mutableIntStateOf(-1) }
    val max = points.maxOf { it.value }.coerceAtLeast(1.0)
    val shown = points.getOrNull(picked) ?: points.last()

    Column(modifier) {
        Row(verticalAlignment = Alignment.Bottom) {
            Text(shown.label, style = MaterialTheme.typography.bodySmall, color = muted, modifier = Modifier.weight(1f))
            Text(format(shown.value) + if (shown.orders > 0) " · " + tr("${shown.orders} অর্ডার", "${shown.orders} orders") else "",
                style = MaterialTheme.typography.labelLarge, color = strong)
        }
        Canvas(
            Modifier.fillMaxWidth().height(height).padding(top = 10.dp).pointerInput(points) {
                detectTapGestures { o ->
                    val step = if (points.size > 1) size.width.toFloat() / (points.size - 1) else 0f
                    picked = if (step == 0f) 0 else Math.round(o.x / step).coerceIn(0, points.lastIndex)
                }
            },
        ) {
            val w = size.width
            val h = size.height
            for (g in 0..3) {
                val y = h * g / 3f
                drawLine(guide, Offset(0f, y), Offset(w, y), strokeWidth = 1f)
            }
            val step = if (points.size > 1) w / (points.size - 1) else 0f
            fun y(v: Double) = (h - (v.coerceAtLeast(0.0) / max * (h - 6f)) - 2f).toFloat()
            val path = Path()
            points.forEachIndexed { i, p ->
                val x = i * step
                if (i == 0) path.moveTo(x, y(p.value)) else {
                    // Smooth: cubic through midpoints.
                    val px = (i - 1) * step
                    val mid = (px + x) / 2f
                    path.cubicTo(mid, y(points[i - 1].value), mid, y(p.value), x, y(p.value))
                }
            }
            val fill = Path().apply {
                addPath(path)
                lineTo(if (points.size > 1) w else 0f, h)
                lineTo(0f, h)
                close()
            }
            drawPath(fill, Brush.verticalGradient(listOf(line.copy(alpha = if (onDark) 0.35f else 0.25f), line.copy(alpha = 0f))))
            drawPath(path, line, style = Stroke(width = 2.5.dp.toPx(), cap = StrokeCap.Round, join = StrokeJoin.Round))
            val sel = if (picked in points.indices) picked else points.lastIndex
            val sx = sel * step
            drawLine(line.copy(alpha = 0.5f), Offset(sx, 0f), Offset(sx, h), strokeWidth = 1f)
            drawCircle(line, radius = 4.5.dp.toPx(), center = Offset(sx, y(points[sel].value)))
            drawCircle(if (onDark) Pine else Color.White, radius = 2.dp.toPx(), center = Offset(sx, y(points[sel].value)))
        }
        Row(Modifier.fillMaxWidth().padding(top = 6.dp)) {
            Text(points.first().label, style = MaterialTheme.typography.labelSmall, color = muted, modifier = Modifier.weight(1f))
            if (points.size > 2) Text(points[points.size / 2].label, style = MaterialTheme.typography.labelSmall, color = muted, textAlign = TextAlign.Center, modifier = Modifier.weight(1f))
            Text(points.last().label, style = MaterialTheme.typography.labelSmall, color = muted, textAlign = TextAlign.End, modifier = Modifier.weight(1f))
        }
    }
}

fun seriesPoints(d: JSONObject?): List<Point> = d?.optJSONArray("series").objects().map { Point(it.optString("label"), it.optDouble("revenue"), it.optInt("orders")) }

/** Small bar chart (orders per day/month). */
@Composable
fun Bars(values: List<Double>, modifier: Modifier = Modifier, height: Dp = 64.dp, color: Color = MaterialTheme.colorScheme.primary) {
    if (values.isEmpty()) return
    val max = values.max().coerceAtLeast(1.0)
    Canvas(modifier.fillMaxWidth().height(height)) {
        val gap = if (values.size > 40) 1f else 3.dp.toPx()
        val w = ((size.width - gap * (values.size - 1)) / values.size).coerceAtLeast(1f)
        values.forEachIndexed { i, v ->
            val h = (v / max * size.height).toFloat().coerceAtLeast(1.5f)
            drawRect(color, topLeft = Offset(i * (w + gap), size.height - h), size = Size(w, h))
        }
    }
}

// ------------------------------------------------------------------ website switcher

/** Which website the business screens show (only websites connected with admin access). */
@Composable
fun SitePicker(sites: List<Site>, current: Site?, onPick: (Site) -> Unit, modifier: Modifier = Modifier) {
    if (current == null) return
    var open by remember { mutableStateOf(false) }
    Box(modifier) {
        Row(
            Modifier.clip(SmallCorner).let { if (sites.size > 1) it.clickable { open = true } else it }.padding(vertical = 4.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Text(current.name, style = MaterialTheme.typography.titleLarge, maxLines = 1, overflow = TextOverflow.Ellipsis, modifier = Modifier.weight(1f, fill = false))
            if (sites.size > 1) Icon(Icons.Filled.ArrowDropDown, tr("ওয়েবসাইট বদলান", "Switch website"))
        }
        DropdownMenu(expanded = open, onDismissRequest = { open = false }) {
            sites.forEach { s ->
                DropdownMenuItem(text = { Column { Text(s.name); Text(s.host, style = MaterialTheme.typography.bodySmall) } }, onClick = { open = false; onPick(s) })
            }
        }
    }
}

fun adminSites(): List<Site> = Store.sites.value.filter { it.hasAdmin }
