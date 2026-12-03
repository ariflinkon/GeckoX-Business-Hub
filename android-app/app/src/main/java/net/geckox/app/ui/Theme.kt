package net.geckox.app.ui

import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Shapes
import androidx.compose.material3.Typography
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp

// GeckoX brand (Superside-style): Pine, Leaf, Spark, Cloud.
val Pine = Color(0xFF0A211F)
val Leaf = Color(0xFF2A4E45)
val Spark = Color(0xFFD8FF85)
val Cloud = Color(0xFFF7F9F2)
val Ink = Color(0xFF0B0D0C)
val Night = Color(0xFF0A0B0B)
val Good = Color(0xFF2E7D32)
val Warn = Color(0xFFB26A00)
val Bad = Color(0xFFC62828)

private val LightColors = lightColorScheme(
    primary = Leaf, onPrimary = Color.White, primaryContainer = Spark, onPrimaryContainer = Pine,
    secondary = Leaf, onSecondary = Color.White, secondaryContainer = Color(0xFFE6EEDF), onSecondaryContainer = Pine,
    background = Cloud, onBackground = Ink, surface = Cloud, onSurface = Ink,
    surfaceVariant = Color(0xFFEDF1E8), onSurfaceVariant = Color(0xFF4F615C),
    surfaceContainerLowest = Color.White, surfaceContainerLow = Color(0xFFFFFFFF), surfaceContainer = Color(0xFFF0F3EB),
    surfaceContainerHigh = Color(0xFFEAEEE4), surfaceContainerHighest = Color(0xFFE3E8DD),
    outline = Color(0xFFC9D2C5), outlineVariant = Color(0xFFE2E7DE), error = Bad,
)

private val DarkColors = darkColorScheme(
    primary = Spark, onPrimary = Pine, primaryContainer = Leaf, onPrimaryContainer = Spark,
    secondary = Spark, onSecondary = Pine, secondaryContainer = Color(0xFF1E2B27), onSecondaryContainer = Spark,
    background = Night, onBackground = Color(0xFFEDEFEA), surface = Night, onSurface = Color(0xFFEDEFEA),
    surfaceVariant = Color(0xFF1A1E1C), onSurfaceVariant = Color(0xFFA9B4AE),
    surfaceContainerLowest = Color(0xFF070808), surfaceContainerLow = Color(0xFF131615), surfaceContainer = Color(0xFF161A18),
    surfaceContainerHigh = Color(0xFF1C211F), surfaceContainerHighest = Color(0xFF242A27),
    outline = Color(0xFF3A433F), outlineVariant = Color(0xFF262C29), error = Color(0xFFFF8A80),
)

// Material 3 sizes, nothing under 12sp: body 16/14, titles 22/18/16, labels 14/13.
private val base = Typography()
private val GxType = Typography(
    headlineSmall = base.headlineSmall.copy(fontWeight = FontWeight.SemiBold),
    titleLarge = base.titleLarge.copy(fontWeight = FontWeight.SemiBold),
    titleMedium = base.titleMedium.copy(fontWeight = FontWeight.SemiBold, fontSize = 17.sp),
    titleSmall = base.titleSmall.copy(fontWeight = FontWeight.SemiBold, fontSize = 15.sp),
    bodyLarge = base.bodyLarge,
    bodyMedium = base.bodyMedium.copy(fontSize = 15.sp, lineHeight = 21.sp),
    bodySmall = base.bodySmall.copy(fontSize = 13.sp, lineHeight = 18.sp),
    labelLarge = base.labelLarge.copy(fontSize = 15.sp),
    labelMedium = base.labelMedium.copy(fontSize = 13.sp),
    labelSmall = base.labelSmall.copy(fontSize = 12.sp),
)

// Small, sharp corners everywhere (4–8 dp): buttons, chips, fields, dialogs, menus.
private val GxShapes = Shapes(
    extraSmall = RoundedCornerShape(3.dp),
    small = RoundedCornerShape(4.dp),
    medium = RoundedCornerShape(6.dp),
    large = RoundedCornerShape(8.dp),
    extraLarge = RoundedCornerShape(8.dp),
)

@Composable
fun GxTheme(dark: Boolean, content: @Composable () -> Unit) {
    MaterialTheme(colorScheme = if (dark) DarkColors else LightColors, typography = GxType, shapes = GxShapes, content = content)
}

/** Corner radius for panels and tiles. */
val Corner = RoundedCornerShape(6.dp)
val SmallCorner = RoundedCornerShape(4.dp)

val NumStyle = TextStyle(fontWeight = FontWeight.Bold, fontSize = 22.sp, letterSpacing = (-0.3).sp)
val BigNumStyle = TextStyle(fontWeight = FontWeight.Bold, fontSize = 34.sp, lineHeight = 40.sp, letterSpacing = (-0.8).sp)
