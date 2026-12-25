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
        'geckox-diag' => ['name' => 'ae5fdef1f3326a6b7f5a297a6547858a', 'tagline' => '4e407aa693ded1d31bdbbc74c528d6c1', 'landing' => '3fa25e9531bdd5713386ba8d48c4dd2d', 'faqs' => '33e5fe7ec4e65c352ea9692fa1690865'],
        'geckox-estimate' => ['name' => '0573e54c7aca795057d07023477f56a6', 'tagline' => 'bd4a04ad281c2ba622ffee0b6145ff0d', 'landing' => 'aaf1df00c5610df7193242d7e31a448e', 'faqs' => '9c139f5d0d0a53087f0de9603fab0d3e'],
        'geckox-farm' => ['name' => 'ddfcb3a7d2c2138ff73654785f010937', 'tagline' => 'a98d5da4ac1fea8025fa56d3c1b2ccc8', 'landing' => 'ea72c55389ad630a188cd24590bf039b', 'faqs' => 'f5d53c2d31956135c8ca35c16baa4a42'],
        'geckox-jewel' => ['name' => 'a502f01d8a92313fca3ce028886727aa', 'tagline' => 'b14f1fe467ad6611236c95a5e2cb4b9e', 'landing' => 'e649ffd168238be078510cf986170dc4', 'faqs' => '74e4b734942312f396e03d45750c264d'],
        'geckox-karkhana' => ['name' => 'eba4d9b83a3f53045d4e6294074e3fa8'],
        'geckox-mudi' => ['tagline' => '6bf8b2fcbe7e0a7b8199d8f8f179d429', 'landing' => '85a2e8bdf8124df6ad9d42140c709605', 'faqs' => 'f82d773239203d8f870605feac66cf14'],
        'geckox-rent' => ['name' => '465b750d783ef1f21cd371ea27e9b1b8', 'tagline' => 'd6017f8063decd225eb4f1e1bedd37cd', 'landing' => '8f6f5e6e7646352abda93752a2ea8ae6', 'faqs' => '724ec3e15b72a3b9a60e5615f7b9e691'],
        'geckox-salon' => ['name' => '6607d343138674b5e69696f068db2118', 'tagline' => 'fe34323b3083c01da5e8de744fee8c54', 'landing' => '3ee04a21e0f59405dd51144477fa6c40', 'faqs' => '617a130d30a274c62c56525dc615aa77'],
        'geckox-sitelog' => ['name' => '4cde8549f2211d032d1c9e7fe0869a00', 'tagline' => '74f5233e6c4e7f7d8e5242c0663c6f30', 'landing' => 'ed83b152739c44f0889c1a989e54e8e6', 'faqs' => '5bc1a5ea4186672798256f7b8b6fcf5b'],
        'geckox-tender' => ['name' => 'aabae9e9bc6439557b9d421229cdd930', 'tagline' => 'e7b790853a28f750650d8d9d273fad50', 'landing' => 'a85071f2058a392ca73f1dd5dc35aacc', 'faqs' => '0872114ae78322744835b4c2f95ccbcb'],
        'geckox-travel' => ['name' => 'f41a8f61bbce4e7604cbb2a16100bbc3', 'tagline' => 'faaae1caa78f7f917da601a0c7ddd484', 'landing' => 'ee4165ecd34c3d4fa38884aa3527860f', 'faqs' => '5d4e0e905882c2b244f5cf9cd32b29e0'],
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

    private static function print(?string $json): string
    {
        return md5(json_encode(json_decode((string) $json, true), JSON_UNESCAPED_UNICODE));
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
