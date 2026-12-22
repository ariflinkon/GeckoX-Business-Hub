<?php

use App\Support\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * GeckoX Site Log grew from a daily log into software for the whole of a contractor's work: money, bills, people, store, schedule
 * and drawings. The product page and the packages say so. Words an administrator changed stay, and prices are not touched.
 * The AI that reads receipts and voice is still off, so nothing here promises it. Neither are the e-mailed reports.
 */
return new class extends Migration
{
    private const CODE = 'geckox-sitelog';

    /** The line of every package after which the new ones come. */
    private const AFTER = 'Unlimited logs and PDFs';

    public function up(): void
    {
        $product = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($product === null) {
            return;
        }
        $set = [];
        foreach (['tagline', 'seo'] as $column) {
            $old = json_decode((string) $product->$column, true) ?? [];
            $new = $this->replaced($old);
            if ($new !== $old) {
                $set[$column] = $this->json($new);
            }
        }
        foreach (['features' => $this->features(), 'faqs' => $this->faqs()] as $column => $more) {
            $old = json_decode((string) $product->$column, true) ?? [];
            $have = array_map(fn (array $entry): ?string => $entry['title']['en'] ?? $entry['question']['en'] ?? null, $old);
            $add = array_values(array_filter($more, fn (array $entry): bool => ! in_array($entry['title']['en'] ?? $entry['question']['en'], $have, true)));
            if ($add !== []) {
                $set[$column] = $this->json([...$old, ...$add]);
            }
        }
        if ($set !== []) {
            DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
        }
        $lines = $this->lines();
        foreach (DB::table('plans')->where('product_id', $product->id)->get() as $plan) {
            $old = json_decode((string) $plan->features, true) ?? [];
            $words = array_map(fn (array $line): ?string => $line['text']['en'] ?? null, $old);
            $at = array_search(self::AFTER, $words, true);
            $add = array_values(array_filter($lines[$plan->license_plan] ?? [], fn (array $line): bool => ! in_array($line['text']['en'], $words, true)));
            if ($at !== false && $add !== []) {
                array_splice($old, $at + 1, 0, $add);
                DB::table('plans')->where('id', $plan->id)->update(['features' => $this->json($old), 'updated_at' => now()]);
            }
        }
        Menu::flush();
    }

    /** @param array<string, mixed> $value @return array<string, mixed> */
    private function replaced(array $value): array
    {
        if (is_string($value['en'] ?? null)) {
            return array_replace($value, $this->texts()[$value['en']] ?? []);
        }

        return array_map(fn (mixed $entry): mixed => is_array($entry) ? $this->replaced($entry) : $entry, $value);
    }

    private function json(mixed $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
    }

    /** @return array{en: string, bn: string} */
    private function raw(string $en, string $bn): array
    {
        return ['en' => $en, 'bn' => $bn];
    }

    /** @return array<string, array{en: string, bn: string}> */
    private function texts(): array
    {
        return [
            'Write the day\'s work on your phone, add photos, and send a daily site report as a PDF in your company\'s name.' => $this->raw(
                'Daily logs, accounts, bills, attendance, store, schedule and drawings of your construction projects, in one place, in Bangla.',
                'নির্মাণকাজের দৈনিক লগ, টাকার হিসাব, বিল, হাজিরা, স্টোর, শিডিউল ও ড্রয়িং। সব এক জায়গায়, বাংলায়।',
            ),
            'Construction daily site report software' => $this->raw('Construction project management software', 'কনস্ট্রাকশন প্রজেক্ট ম্যানেজমেন্ট সফটওয়্যার'),
            'Daily construction site reports in Bangla or English, with photos. Company-branded PDF, WhatsApp summary, materials ledger and monthly summary.' => $this->raw(
                'Construction software for contractors in Bangladesh: daily site reports, expenses, running bills, BOQ, attendance and wages, stock, Gantt schedule and profit by project.',
                'বাংলাদেশের ঠিকাদারদের জন্য কনস্ট্রাকশন সফটওয়্যার: দৈনিক রিপোর্ট, খরচ, চলতি বিল, BOQ, হাজিরা ও মজুরি, স্টক, গ্যান্ট শিডিউল ও প্রজেক্টের লাভ-ক্ষতি।',
            ),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function features(): array
    {
        $feature = fn (string $icon, array $title, array $text): array => compact('icon', 'title', 'text');

        return [
            $feature('banknotes', $this->raw('Every taka in the books', 'প্রতিটি টাকার হিসাব'), $this->raw(
                'Site expenses with receipts, cash and bank books, cheques, party ledgers, and profit or loss by project.',
                'রসিদসহ সাইটের খরচ, নগদ ও ব্যাংক বই, চেক, পার্টির লেজার, আর প্রতিটি প্রজেক্টের লাভ-ক্ষতি।',
            )),
            $feature('receipt-percent', $this->raw('BOQ and running bills', 'BOQ ও চলতি বিল'), $this->raw(
                'Bring the BOQ from Excel, keep the measurement book, and make RA bills with retention, TDS, VDS and advance recovery.',
                'Excel থেকে BOQ আনুন, মেজারমেন্ট বুক রাখুন, আর রিটেনশন, TDS, VDS ও অগ্রিম সমন্বয়সহ RA বিল বানান।',
            )),
            $feature('user-group', $this->raw('Attendance and wages', 'হাজিরা ও মজুরি'), $this->raw(
                'Mark who came with one press. Overtime, food money, advances and the weekly wage sheet add up by themselves.',
                'এক চাপে হাজিরা দিন। ওভারটাইম, খোরাকি, অগ্রিম ও সাপ্তাহিক মজুরি শিটের হিসাব নিজে থেকে হয়।',
            )),
            $feature('cube', $this->raw('Store and buying', 'স্টোর ও কেনাকাটা'), $this->raw(
                'Requisition, supplier quotes, purchase order, goods receipt and stock, with a warning when a material runs low.',
                'চাহিদাপত্র, দরের তুলনা, ক্রয়াদেশ, মাল গ্রহণ ও স্টক। মাল কমে গেলে আগেই জানতে পারবেন।',
            )),
            $feature('calendar-days', $this->raw('Schedule and progress', 'শিডিউল ও অগ্রগতি'), $this->raw(
                'Gantt chart with dependencies, milestones, S-curve and the next two weeks, so you see a delay early.',
                'এক কাজের সাথে আরেক কাজ যুক্ত গ্যান্ট চার্ট, মাইলস্টোন, S-কার্ভ ও সামনের দুই সপ্তাহের কাজ। দেরি আগেই চোখে পড়ে।',
            )),
            $feature('map', $this->raw('Drawings, tests and letters', 'ড্রয়িং, টেস্ট ও চিঠি'), $this->raw(
                'The latest drawing for everyone, snags marked on the drawing, lab tests with dates, RFIs and ready letters.',
                'সবার হাতে সর্বশেষ ড্রয়িং, ড্রয়িংয়ের ওপরেই ত্রুটি চিহ্ন, তারিখসহ ল্যাব টেস্ট, RFI ও তৈরি চিঠি।',
            )),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function faqs(): array
    {
        $faq = fn (array $question, array $answer): array => compact('question', 'answer');

        return [
            $faq($this->raw('Can I hide the money from my engineer?', 'ইঞ্জিনিয়ারের কাছ থেকে টাকার হিসাব লুকানো যাবে?'), $this->raw(
                'Yes. You choose for each person whether they see money. A storekeeper only sees materials, and an accountant only reads the daily logs.',
                'যাবে। কে টাকার হিসাব দেখবে তা প্রত্যেকের জন্য আলাদা করে ঠিক করবেন। স্টোরকিপার শুধু মালামাল দেখেন, আর হিসাবরক্ষক দৈনিক লগ শুধু পড়তে পারেন।',
            )),
            $faq($this->raw('Can I take my accounts to Excel or Tally?', 'হিসাব Excel বা Tally-তে নেওয়া যাবে?'), $this->raw(
                'Yes. Reports download as PDF, Excel and CSV from the Pro package, and there is a file that Tally can import.',
                'যাবে। Pro প্যাকেজ থেকে রিপোর্ট PDF, Excel ও CSV-তে নামানো যায়, আর Tally-তে ইমপোর্ট করার ফাইলও আছে।',
            )),
        ];
    }

    /** What each package adds. @return array<string, list<array<string, mixed>>> */
    private function lines(): array
    {
        $line = fn (string $en, string $bn): array => ['text' => $this->raw($en, $bn), 'included' => true];
        $starter = [
            $line('Expenses, cash and bank books', 'খরচ, নগদ ও ব্যাংকের হিসাব'), $line('Attendance, food money and wage sheet', 'হাজিরা, খোরাকি ও মজুরি শিট'),
            $line('Dashboard, tasks, contract facts and quotations', 'ড্যাশবোর্ড, টাস্ক, চুক্তির তথ্য ও কোটেশন'),
        ];
        $pro = [
            $line('Party ledgers, cheques and payment approval', 'পার্টির লেজার, চেক ও পেমেন্ট অনুমোদন'), $line('Store, goods receipts and low stock alerts', 'স্টোর, মাল গ্রহণ ও স্টক কমার সতর্কতা'),
            $line('Gantt schedule, S-curve and bar bending schedule', 'গ্যান্ট শিডিউল, S-কার্ভ ও রডের শিডিউল (BBS)'),
            $line('Drawings, snags, lab tests, RFIs, safety and letters', 'ড্রয়িং, ত্রুটি, ল্যাব টেস্ট, RFI, নিরাপত্তা ও চিঠি'), $line('Machines, fuel and servicing', 'যন্ত্র, জ্বালানি ও সার্ভিসিং'),
            $line('Accountant and storekeeper logins, Excel and Tally', 'হিসাবরক্ষক ও স্টোরকিপারের লগইন, Excel ও Tally'),
        ];
        $business = [
            $line('BOQ, measurement book, running bills and variations', 'BOQ, মেজারমেন্ট বুক, চলতি বিল ও ভেরিয়েশন'), $line('Budget, cash forecast, profit and project comparison', 'বাজেট, টাকার পূর্বাভাস, লাভ-ক্ষতি ও প্রজেক্ট তুলনা'),
            $line('Requisition, quotes, purchase orders and wastage', 'চাহিদাপত্র, দরের তুলনা, ক্রয়াদেশ ও অপচয়ের হিসাব'), $line('Subcontracts, salaries and staff attendance', 'সাব-কন্ট্রাক্ট, বেতন ও স্টাফের হাজিরা'),
            $line('A page for the client with a PIN, and flat sales', 'পিনসহ ক্লায়েন্টের পেজ ও ফ্ল্যাট বিক্রি'), $line('Change history, API and webhooks', 'পরিবর্তনের ইতিহাস, API ও Webhook'),
        ];

        return [
            'starter' => $starter,
            'pro' => [$line('Everything in Starter, and:', 'স্টার্টারের সব, সাথে:'), ...$pro],
            'business' => [$line('Everything in Pro, and:', 'প্রো-র সব, সাথে:'), ...$business],
        ];
    }

    public function down(): void
    {
        // The words stay: the software keeps what they describe.
    }
};
