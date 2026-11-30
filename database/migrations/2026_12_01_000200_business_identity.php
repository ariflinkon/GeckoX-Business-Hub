<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Business identity from the trade license (public fields only) for the footer and search-engine schema.
 * Only fills values that are empty or still the old placeholders, so anything typed in the admin is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('settings')->where('key', 'general')->first();
        if (! $row) {
            return;      // fresh install: config/geckox.php defaults already hold these values
        }
        $g = json_decode((string) $row->value, true) ?: [];
        $placeholders = ['phone' => ['+880 1XXX-XXXXXX', ''], 'address.en' => ['Dhaka, Bangladesh', '']];

        if (in_array((string) ($g['phone'] ?? ''), $placeholders['phone'], true)) {
            $g['phone'] = '+880 1590-152757';
        }
        if (in_array((string) ($g['address']['en'] ?? ''), $placeholders['address.en'], true)) {
            $g['address'] = ['en' => '40/5 Gohalikandi, Mymensingh Sadar, Mymensingh, Bangladesh', 'bn' => '৪০/৫ গোহালিকান্দি, ময়মনসিংহ সদর, ময়মনসিংহ, বাংলাদেশ'];
        }
        $g += [
            'street' => '40/5 Gohalikandi',
            'city' => 'Mymensingh',
            'region' => 'Mymensingh Division',
            'legal_name' => 'GeckoX Technology',
            'trade_license_no' => '2026-03445',
            'trade_license_authority' => ['en' => 'Mymensingh City Corporation', 'bn' => 'ময়মনসিংহ সিটি কর্পোরেশন'],
            'trade_license_valid_until' => '2027-06-30',
        ];
        DB::table('settings')->where('key', 'general')->update(['value' => json_encode($g, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);

        // The light EPS banner (white card) reads better on the dark footer.
        $pay = DB::table('settings')->where('key', 'payment')->first();
        if ($pay) {
            $p = json_decode((string) $pay->value, true) ?: [];
            $p += ['footer_badge' => true, 'footer_badge_style' => 'light'];
            DB::table('settings')->where('key', 'payment')->update(['value' => json_encode($p, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }
        cache()->forget('geckox.settings');
    }

    public function down(): void
    {
        // Values stay; they are ordinary editable settings.
    }
};
