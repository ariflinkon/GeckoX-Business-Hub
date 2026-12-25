<?php

use App\Support\Menu;
use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The sales pages of ten online tools, written to sell: what goes wrong today, what the software does about it on its real
 * screens, how to start, the packages and the questions. The pharmacy and the factory have had theirs already; the factory
 * only gets its new name here. The texts are in database/content/sales_pages, one file for each tool.
 *
 * Each part is replaced only while it is still the text the earlier migrations wrote. What an administrator changed stays.
 */
return new class extends Migration
{
    /** Fingerprints of the texts before this one. */
    private const BEFORE = [
        'geckox-diag' => ['name' => 'e72f9d98f2993ab16b519458dbe3acbb', 'tagline' => 'e5e93426269ea142cd80faef295c0769', 'landing' => '31473acbdac788cab303a507918cc50f', 'faqs' => '9ed8029e1c1bcad751b60874706cd85a'],
        'geckox-estimate' => ['name' => '09964b8e7bfd62fb7863b090c73e4f6c', 'tagline' => '613f3e3fb8f4ab53dad363bf8419f4c2', 'landing' => '48d74dc32b1087fd2955eba245410bc8', 'faqs' => 'd7fbd40135beb01d6012c4d0ab9e5739'],
        'geckox-farm' => ['name' => 'af7c813cbf927c2d9925be0cb9c1ae35', 'tagline' => '406669761a752c795704370ccf355092', 'landing' => '9230858ae29d02723273a339333af470', 'faqs' => 'bc48b0e121d3862fb0d8ae75ef8a24bd'],
        'geckox-jewel' => ['name' => '41af9c418b36a83181053ef209195f12', 'tagline' => '2fd1917a474dc44872fa454fe95f7fc3', 'landing' => '14e827768f6dabe31b4d777588cb7133', 'faqs' => 'ddba4086108162986667e48906e31ea3'],
        'geckox-karkhana' => ['name' => '62362e4be60e249bd8a36be0f6628ee4'],
        'geckox-mudi' => ['tagline' => 'b896db52842ab7bd211a948cd0be22b7', 'landing' => '5f0a94bcf0fa90a28083fc81019bbbb3', 'faqs' => 'b1e2cdf25a0e5b96583e1a348b151130'],
        'geckox-rent' => ['name' => '992dc8904954780a15990de67d5a8558', 'tagline' => '3c09fbdc104c8bdc271d36e8c48e3518', 'landing' => '9871be149f709b775494b63194221a2d', 'faqs' => '3f8bc455345e07596372ec8e304e315f'],
        'geckox-salon' => ['name' => 'fc3231caa40aa6c7f2ff668f1f86d3b0', 'tagline' => 'afeabdcb839c4739033cdd653589a798', 'landing' => '128a7bf9f6c259321502a9aa5ebb638a', 'faqs' => 'e40dabb01c0f50535820bc12c268329d'],
        'geckox-sitelog' => ['name' => '4e0b38ae7e0401a5e0ec2717e22f8c13', 'tagline' => 'e9a3e51a32fd16cfb1138e938662f08d', 'landing' => 'b6d54fd22025f227e33f2201f6ad7945', 'faqs' => '388db2fb3c68a89638c1e8cb3480b7bb'],
        'geckox-tender' => ['name' => '0f759525e58ae9cffcdafbc581fafd93', 'tagline' => '251dbd3f8ee9bc8b7477ef030cd9a378', 'landing' => 'f70dbb73499959ba4ecb65e54957fe68', 'faqs' => '836aad8076bcc9da4acb24b28abdc717'],
        'geckox-travel' => ['name' => '61fc78de62abeb2b9ec19e683b4f9340', 'tagline' => 'af69992b36f25299c7d2c9b6f03b3f65', 'landing' => '65746136bab527ebe5b5528729a0689a', 'faqs' => '151b5a84e8402061f3508a5693c22dd4'],
    ];

    /** The user renamed this one by hand, close to the name it has now. */
    private const NAMES = ['geckox-sitelog' => ['Construction Site Manage System']];

    private const TRIAL_DAYS = ['geckox-rent' => 14, 'geckox-jewel' => 14, 'geckox-mudi' => 14, 'geckox-diag' => 14, 'geckox-farm' => 14];

    public function up(): void
    {
        foreach (self::BEFORE as $code => $before) {
            $product = DB::table('products')->where('license_product_code', $code)->first();
            if ($product === null) {
                continue;
            }
            $set = [];
            foreach ($this->content($code, $product) as $column => $value) {
                $old = $product->$column;
                $same = isset($before[$column]) ? self::print($old) === $before[$column] : blank($old);
                if ($same || ($column === 'name' && in_array(json_decode((string) $old, true)['en'] ?? null, self::NAMES[$code] ?? [], true))) {
                    $set[$column] = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
                }
            }
            $set === [] || DB::table('products')->where('id', $product->id)->update($set + ['updated_at' => now()]);
        }
        Menu::flush();
        PageCache::flush();
    }

    public function down(): void
    {
        // Texts. Nothing depends on the earlier ones.
    }

    /** The form of the admin adds its empty fields when it saves, so only what holds something counts. */
    private static function print(?string $json): string
    {
        return md5(json_encode(self::filled(json_decode((string) $json, true)), JSON_UNESCAPED_UNICODE));
    }

    private static function filled(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $value = array_filter(array_map(self::filled(...), $value), fn ($v) => ! in_array($v, [null, '', false, []], true));
        array_is_list($value) || ksort($value);

        return $value;
    }

    /** @return array<string, mixed> */
    private function content(string $code, object $product): array
    {
        $page = require database_path("content/sales_pages/$code.php");
        $picture = fn (string $name): string => "/images/tools/$code/$name.jpg";
        $set = isset($page['name']) ? ['name' => self::both($page['name'])] : [];
        if (! isset($page['problem'])) {
            return $set;
        }
        $logo = "/images/tools/$code.svg";

        return $set + [
            'cover' => $picture($page['cover'] ?? 'cover'),
            'tagline' => self::both($page['tagline']),
            'landing' => $this->blocks($code, $page, $picture, json_decode((string) $product->landing, true) ?: []),
            'faqs' => $this->questions($code, json_decode((string) $product->faqs, true) ?: []),
        ] + (is_file(public_path($logo)) ? ['logo' => $logo] : []) + (isset($page['demo']) ? ['demo_url' => $page['demo']] : []);
    }

    /** @return list<array{type: string, data: array<string, mixed>}> */
    private function blocks(string $code, array $page, Closure $picture, array $old): array
    {
        $problem = $page['problem'];
        $blocks = [['problem_solution', [
            'heading' => self::both($problem['heading']),
            'before_label' => self::both($problem['before']),
            'after_label' => self::both(['With this software', 'এই সফটওয়্যারে']),
            'problems' => array_map(self::line(...), $problem['problems']),
            'solutions' => array_map(self::line(...), $problem['solutions']),
        ]]];
        $samples = array_map(fn (string $type) => [$type, []], $page['middle'] ?? []);
        if ($page['middle_first'] ?? false) {
            array_push($blocks, ...$samples);
            $samples = [];
        }
        foreach ($page['show'] as $i => [$image, $heading, $body, $points]) {
            $blocks[] = ['media_text', [
                'background' => $i % 2 ? 'paper' : 'surface',
                'heading' => self::both($heading),
                'body' => ['en' => "<p>$body[0]</p>", 'bn' => "<p>$body[1]</p>"],
                'points' => array_map(self::line(...), $points),
                'image' => $picture($image), 'image_whole' => true, 'image_side' => $i % 2 ? 'left' : 'right',
            ]];
        }
        if ($try = $page['try'] ?? null) {
            $blocks[] = ['cta', [
                'style' => 'accent',
                'heading' => self::both($try), 'text' => self::both(array_slice($try, 2)),
                'primary_label' => self::both(array_slice($try, 4)), 'primary_url' => $try[6],
            ]];
        }
        array_push($blocks, ...$samples);
        $blocks[] = ['product_features', ['heading' => self::both($page['features'])]];
        if ($page['gallery'] !== []) {
            $blocks[] = ['gallery', [
                'background' => 'surface', 'heading' => self::both($page['invented']),
                'images' => array_map(fn (array $shot) => ['image' => $picture($shot[0]), 'caption' => self::both(array_slice($shot, 1))], $page['gallery']),
            ]];
        }
        if ($page['keep_steps'] ?? false) {
            $steps = collect($old)->firstWhere('type', 'steps')['data'] ?? null;
        } else {
            $steps = ['heading' => self::both(['Start in three steps', 'তিন ধাপে শুরু']), 'items' => array_map(
                fn (array $s) => ['icon' => $s[0], 'title' => self::both($s[1]), 'text' => self::both($s[2])], $page['steps'])];
        }
        $steps && $blocks[] = ['steps', $steps];
        $blocks[] = ['product_pricing', ['background' => 'surface', 'heading' => self::both($page['pricing']), 'subheading' => self::both(array_slice($page['pricing'], 2))]];
        $blocks[] = ['guarantee', [
            'icon' => 'shield-check',
            'title' => self::both(['Your records stay yours', 'আপনার হিসাব আপনারই থাকবে']),
            'text' => self::both(['When a package ends, nothing is deleted. You can still open and read what you saved, and go on when you renew.', 'প্যাকেজ শেষ হলেও কিছু মুছে যায় না। আগের সব হিসাব খুলে দেখতে পারবেন, নবায়ন করলে আবার কাজ চলবে।']),
        ]];
        $blocks[] = ['product_faq', []];
        $days = self::TRIAL_DAYS[$code] ?? 7;
        $blocks[] = ['cta', [
            'style' => 'primary',
            'heading' => self::both($page['cta']), 'text' => self::both(array_slice($page['cta'], 2)),
            'primary_label' => self::both(["Start free for $days days", strtr((string) $days, ['7' => '৭', '1' => '১', '4' => '৪']).' দিন ফ্রি চালান']), 'primary_url' => '#trial',
            'secondary_label' => self::both(['See the packages', 'প্যাকেজ দেখুন']), 'secondary_url' => '#pricing',
        ]];

        return array_map(fn (array $b) => ['type' => $b[0], 'data' => $b[1]], $blocks);
    }

    /** The questions the page had, between the two everybody asks before paying. */
    private function questions(string $code, array $old): array
    {
        $ask = fn (array $question, array $answer): array => ['question' => self::both($question), 'answer' => self::both($answer)];
        $days = self::TRIAL_DAYS[$code] ?? 7;
        $bn = $days === 7 ? '৭' : '১৪';

        return [
            $ask(['Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'], ["Yes. The first $days days are free. No payment is taken to begin, and nothing is charged when they end.", "যাবে। প্রথম $bn দিন ফ্রি। শুরু করতে টাকা লাগে না, মেয়াদ শেষে নিজে থেকে কোনো টাকাও কাটে না।"]),
            ...$old,
            $ask(['How do I pay, and when does it start?', 'টাকা দেব কীভাবে, কখন চালু হবে?'], ['Choose a package and pay on this website with bKash, Nagad, Rocket or a card. It starts when the payment is confirmed. It is a one-time payment for the term you choose and never renews by itself.', 'প্যাকেজ বেছে এই ওয়েবসাইটেই বিকাশ, নগদ, রকেট বা কার্ডে টাকা দিন। পেমেন্ট নিশ্চিত হলেই চালু। যত মাসের জন্য নেবেন তত মাসের টাকা একবারই, নিজে থেকে আর কাটবে না।']),
            $ask(['Who helps me if I get stuck?', 'কোথাও আটকে গেলে কে সাহায্য করবে?'], ['Call or write to us on WhatsApp, in Bangla or English.', 'আমাদের ফোন করুন বা WhatsApp-এ লিখুন, বাংলা বা ইংরেজিতে।']),
        ];
    }

    /** @return array{en: string, bn: string} */
    private static function both(array $pair): array
    {
        return ['en' => $pair[0], 'bn' => $pair[1]];
    }

    /** @return array{text: array{en: string, bn: string}} */
    private static function line(array $pair): array
    {
        return ['text' => self::both($pair)];
    }
};
