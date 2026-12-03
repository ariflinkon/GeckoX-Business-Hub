package net.geckox.app.ui

import net.geckox.app.data.Period
import net.geckox.app.data.tr
import java.text.NumberFormat
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.TimeZone

object Fmt {
    private val whole = NumberFormat.getIntegerInstance(Locale.US)

    fun money(v: Double, currency: String = "BDT"): String {
        val s = if (v % 1.0 == 0.0) whole.format(v.toLong()) else String.format(Locale.US, "%,.2f", v)
        return if (currency == "USD") "$$s" else "৳$s"
    }

    fun num(v: Number): String = whole.format(v.toLong())

    fun date(ts: Long): String = if (ts <= 0) "—" else SimpleDateFormat("d MMM yyyy, h:mm a", Locale.US).format(Date(ts * 1000))

    fun day(ts: Long): String = if (ts <= 0) "—" else SimpleDateFormat("d MMM yyyy", Locale.US).format(Date(ts * 1000))

    /** "2 min ago" style, from milliseconds. */
    fun ago(ms: Long): String {
        if (ms <= 0) return tr("এখনো না", "never")
        val s = (System.currentTimeMillis() - ms) / 1000
        return when {
            s < 60 -> tr("এইমাত্র", "just now")
            s < 3600 -> tr("${s / 60} মিনিট আগে", "${s / 60} min ago")
            s < 86400 -> tr("${s / 3600} ঘণ্টা আগে", "${s / 3600} h ago")
            else -> tr("${s / 86400} দিন আগে", "${s / 86400} days ago")
        }
    }

    fun payment(status: String): String = when (status) {
        "paid" -> tr("পেইড", "Paid")
        "pending" -> tr("পেন্ডিং", "Pending")
        "failed" -> tr("ব্যর্থ", "Failed")
        "cancelled" -> tr("বাতিল", "Cancelled")
        "refunded" -> tr("রিফান্ড", "Refunded")
        else -> status
    }

    fun period(p: String): String = when (p) {
        "monthly" -> tr("মাসিক", "Monthly")
        "quarterly" -> tr("৩ মাস", "Quarterly")
        "half_yearly" -> tr("৬ মাস", "Half-yearly")
        "yearly" -> tr("বাৎসরিক", "Yearly")
        "lifetime" -> tr("লাইফটাইম", "Lifetime")
        "one_time" -> tr("এককালীন", "One time")
        else -> p
    }
}

val RANGES = listOf("today", "7d", "this_month", "last_month", "30d", "90d", "this_year", "12m", "all")

fun rangeLabel(r: String): String = when (r) {
    "today" -> tr("আজ", "Today")
    "7d" -> tr("৭ দিন", "7 days")
    "this_month" -> tr("এই মাস", "This month")
    "last_month" -> tr("গত মাস", "Last month")
    "30d" -> tr("৩০ দিন", "30 days")
    "90d" -> tr("৯০ দিন", "90 days")
    "this_year" -> tr("এই বছর", "This year")
    "last_year" -> tr("গত বছর", "Last year")
    "12m" -> tr("১২ মাস", "12 months")
    "all" -> tr("সব সময়", "All time")
    else -> r
}

/** "1 Nov – 15 Nov 2026" for a custom period, else the preset's name. */
fun periodLabel(p: Period): String {
    if (p.range != "custom" || p.from == null || p.to == null) return rangeLabel(p.range)
    return try {
        val inF = SimpleDateFormat("yyyy-MM-dd", Locale.US)
        val a = inF.parse(p.from)!!
        val b = inF.parse(p.to)!!
        SimpleDateFormat("d MMM", Locale.US).format(a) + " – " + SimpleDateFormat("d MMM yyyy", Locale.US).format(b)
    } catch (e: Exception) {
        "${p.from} – ${p.to}"
    }
}

/** UTC millis from the date picker → yyyy-MM-dd. */
fun pickerDate(ms: Long): String = SimpleDateFormat("yyyy-MM-dd", Locale.US).apply { timeZone = TimeZone.getTimeZone("UTC") }.format(Date(ms))

/** "+12%" / "−4%". */
fun changeText(change: Int): String = (if (change >= 0) "▲ " else "▼ ") + Math.abs(change) + "%"
