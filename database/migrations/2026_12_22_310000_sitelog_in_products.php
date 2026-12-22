<?php

use App\Support\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * GeckoX Site Log is cloud software and belongs under Products, not among the small tools. No package has the voice and photo
 * AI for now, so the page and the packages do not promise it. Only words that are still as we wrote them are replaced.
 */
return new class extends Migration
{
    private const CODE = 'geckox-sitelog';

    public function up(): void
    {
        $product = DB::table('products')->where('license_product_code', self::CODE)->first();
        if ($product === null) {
            return;
        }
        $set = [];
        $tools = DB::table('product_categories')->where('slug', 'tools')->value('id');
        $cloud = DB::table('product_categories')->where('slug', 'cloud')->where('menu', 'products')->value('id');
        if ($cloud !== null && $product->product_category_id === $tools) {
            $set['product_category_id'] = $cloud;
        }
        $texts = $this->texts();
        $set += $this->replaced($product, ['tagline', 'features', 'faqs', 'seo'], $texts);
        if ($set !== []) {
            DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
        }
        foreach (DB::table('plans')->where('product_id', $product->id)->get() as $plan) {
            $set = $this->replaced($plan, ['summary', 'features'], $texts);
            if ($set !== []) {
                DB::table('plans')->where('id', $plan->id)->update($set + ['updated_at' => now()]);
            }
        }
        Menu::flush();
    }

    /**
     * @param  list<string>  $columns
     * @param  array<string, array<string, mixed>|null>  $texts
     * @return array<string, string>
     */
    private function replaced(object $row, array $columns, array $texts): array
    {
        $set = [];
        foreach ($columns as $column) {
            $old = json_decode((string) $row->$column, true);
            if (! is_array($old)) {
                continue;
            }
            $new = $this->walk($old, $texts);
            if ($new !== $old) {
                $set[$column] = json_encode($new, JSON_UNESCAPED_UNICODE);
            }
        }

        return $set;
    }

    /**
     * Looks for our own English words: as a text, or as the text, the title or the question of an entry.
     *
     * @param  array<array-key, mixed>  $value
     * @param  array<string, array<string, mixed>|null>  $texts
     * @return array<array-key, mixed>|null null takes the entry out
     */
    private function walk(array $value, array $texts): ?array
    {
        $words = $value['answer']['en'] ?? (isset($value['title'], $value['icon']) ? $value['text']['en'] ?? null : $value['text']['en'] ?? $value['en'] ?? null);
        if (is_string($words) && array_key_exists($words, $texts)) {
            return $texts[$words] === null ? null : array_replace($value, $texts[$words]);
        }
        $new = [];
        foreach ($value as $key => $entry) {
            $entry = is_array($entry) ? $this->walk($entry, $texts) : $entry;
            if ($entry !== null || $value[$key] === null) {
                $new[$key] = $entry;
            }
        }

        return array_is_list($value) ? array_values($new) : $new;
    }

    /** @return array<string, array<string, mixed>|null> English words as they were => what takes their place */
    private function texts(): array
    {
        $raw = fn (string $en, string $bn): array => ['en' => $en, 'bn' => $bn];
        $feature = fn (string $icon, array $title, array $text): array => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer): array => compact('question', 'answer');

        return [
            'Speak for a few minutes, add photos, check the draft, and send a branded daily site report as a PDF.' => $raw(
                'Write the day\'s work on your phone, add photos, and send a daily site report as a PDF in your company\'s name.',
                'ফোনেই দিনের কাজ লিখুন, ছবি দিন, আর কোম্পানির নামে দৈনিক সাইট রিপোর্ট PDF পাঠিয়ে দিন।',
            ),
            'Say what was done, who worked and what arrived. On a noisy site, type a short note instead.' => $feature('pencil-square', $raw('The day\'s log in a few minutes', 'কয়েক মিনিটে দিনের লগ'), $raw(
                'Work, manpower, materials, machines and delays, each in its own place. Yesterday\'s people and machines can be carried over.',
                'কাজ, জনবল, মালামাল, যন্ত্রপাতি ও বিলম্ব, প্রতিটি আলাদা জায়গায়। গতকালের জনবল ও যন্ত্রপাতি এক চাপে আনা যায়।',
            )),
            'Take several photos at once. Each gets a draft caption in Bangla and English, which you can change.' => $feature('camera', $raw('Photos with captions', 'ছবি, সাথে ক্যাপশন'), $raw(
                'Take several photos at once and write a line under each. They are printed in the report.',
                'একসাথে কয়েকটি ছবি তুলুন, প্রতিটির নিচে এক লাইন লিখুন। রিপোর্টে সেভাবেই ছাপা হয়।',
            )),
            'Every figure shows the voice note or photo it came from. What was not said is marked as not mentioned, never guessed.' => $feature('clipboard-document-check', $raw('Nothing goes out before approval', 'অনুমোদন ছাড়া কিছু যায় না'), $raw(
                'The engineer writes, the owner or manager checks and approves. Until then the PDF is marked as a draft.',
                'ইঞ্জিনিয়ার লেখেন, মালিক বা ম্যানেজার দেখে অনুমোদন করেন। তার আগে PDF-এ "খসড়া" লেখা থাকে।',
            )),
            'Yes. The voice note and photos are kept on your phone first and sent when the connection returns. Making the draft and the PDF needs a connection.' => ['answer' => $raw(
                'Yes. Your note and photos are kept on your phone first and sent when the connection returns. Making the PDF needs a connection.',
                'চলবে। আপনার নোট ও ছবি আগে ফোনেই জমা থাকে, নেট ফিরলে পাঠানো হয়। PDF তৈরি করতে নেট লাগে।',
            )],
            'It is told to leave out what it did not hear, and to mark what is unclear. It can still make mistakes, so a person must check and approve before the report is final.' => $faq($raw('Do I have to install anything?', 'কিছু ইনস্টল করতে হবে?'), $raw(
                'No. It is cloud software: GeckoX keeps it running, and you open it in the browser of your phone or computer with your geckox.net account.',
                'না। এটি ক্লাউড সফটওয়্যার, GeckoX-এর সার্ভারে চলে। আপনার geckox.net অ্যাকাউন্ট দিয়ে মোবাইল বা কম্পিউটারের ব্রাউজার থেকে খুলবেন।',
            )),
            'Your own team. The notes and photos are processed by an AI provider to make the draft. Our staff cannot open them unless you allow it for a limited time.' => $faq($raw('Who can see my logs and photos?', 'আমার লগ ও ছবি কে দেখতে পারে?'), $raw(
                'Your own team, and whoever you send a report to. Our staff cannot open them unless you allow it for a limited time.',
                'আপনার নিজের দল, আর যাঁকে আপনি রিপোর্ট পাঠান। আপনি সীমিত সময়ের জন্য অনুমতি না দিলে আমাদের কর্মীরা তা খুলতে পারেন না।',
            )),
            'You can go on writing logs by hand and making PDFs without a limit. AI logs start again on the 1st of the month.' => $faq($raw('Is there a limit on logs?', 'কয়টি লগ লেখা যায়?'), $raw(
                'No. Write as many logs and make as many PDFs as you like. The package sets the number of active projects, users, photos per log and the storage.',
                'যত খুশি। লগ ও PDF-এর কোনো সীমা নেই। প্যাকেজ অনুযায়ী ঠিক হয় কয়টি চলমান প্রজেক্ট, কতজন ব্যবহারকারী, প্রতি লগে কয়টি ছবি ও কত জায়গা।',
            )),
            'Construction daily site report from voice and photos' => $raw('Construction daily site report software', 'কনস্ট্রাকশনের দৈনিক সাইট রিপোর্ট সফটওয়্যার'),
            'Make a daily construction site report in Bangla or English from voice notes and photos. Company-branded PDF, WhatsApp summary, materials ledger and monthly summary.' => $raw(
                'Daily construction site reports in Bangla or English, with photos. Company-branded PDF, WhatsApp summary, materials ledger and monthly summary.',
                'ছবিসহ বাংলা বা ইংরেজিতে দৈনিক সাইট রিপোর্ট। কোম্পানির নামে PDF, WhatsApp সারাংশ, মালামালের হিসাব ও মাসিক রিপোর্ট।',
            ),
            'Pro, with 15 AI logs and 45 voice minutes' => $raw('Everything in Pro', 'Pro-র সব সুবিধা'),
            '15 AI logs and 45 voice minutes' => null,
            '30 AI logs and 90 voice minutes a month' => null,
            '150 AI logs and 450 voice minutes a month' => null,
            '500 AI logs and 1,500 voice minutes a month' => null,
            'Unlimited hand-written logs and PDFs' => ['text' => $raw('Unlimited logs and PDFs', 'লগ ও PDF যত খুশি')],
        ];
    }

    public function down(): void
    {
        // The words stay. Only the menu goes back.
        $tools = DB::table('product_categories')->where('slug', 'tools')->value('id');
        if ($tools !== null) {
            DB::table('products')->where('license_product_code', self::CODE)->update(['product_category_id' => $tools]);
        }
        Menu::flush();
    }
};
