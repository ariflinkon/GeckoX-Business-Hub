package net.geckox.app.data

/** Bangla or English text, following the language picked in the app (Bangla by default). */
fun tr(bn: String, en: String): String = if (Store.prefs.value.lang == "en") en else bn
