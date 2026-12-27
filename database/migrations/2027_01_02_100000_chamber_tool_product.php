<?php

use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ChamberDesk under Products, Cloud software: product page /doctor-chamber-software, a 14-day free trial and three packages for 1, 6 and 12
 * months. The product is made hidden and the packages have no price and are off sale: prices are set in Admin → Software → Prices, and switching
 * the product on is the go-live step. Only adds; a product that exists already is left alone.
 */
return new class extends Migration
{
    private const CODE = 'geckox-chamber';

    private const SLUG = 'doctor-chamber-software';

    public function up(): void
    {
        ProductNicheDefaults::apply();
        if (DB::table('products')->where('license_product_code', self::CODE)->orWhere('slug', self::SLUG)->exists()) {
            return;
        }
        $now = now();
        $raw = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $json = fn ($value) => json_encode($value, JSON_UNESCAPED_UNICODE);
        $feature = fn (string $icon, array $title, array $text) => compact('icon', 'title', 'text');
        $faq = fn (array $question, array $answer) => compact('question', 'answer');

        $product = DB::table('products')->insertGetId([
            'division' => 'technology', 'type' => 'saas', 'slug' => self::SLUG,
            'product_category_id' => DB::table('product_categories')->where('slug', 'cloud')->value('id'),
            'product_niche_id' => DB::table('product_niches')->where('slug', 'medical')->value('id'),
            'license_product_code' => self::CODE, 'license_kind' => 'subscription', 'hosting' => 'cloud',
            'name' => $json($raw('ChamberDesk', 'চেম্বারডেস্ক')),
            'logo' => '/images/tools/'.self::CODE.'.svg',
            'tagline' => $json($raw('Serials, prescriptions and money of a doctor\'s chamber, on the phone and on the computer.', 'ডাক্তারের চেম্বারের সিরিয়াল, প্রেসক্রিপশন আর টাকার হিসাব, মোবাইলে ও কম্পিউটারে।')),
            'features' => $json([
                $feature('queue-list', $raw('Serial and live queue', 'সিরিয়াল ও লাইভ কিউ'), $raw('The assistant adds patients, and the waiting room screen shows the running number.', 'সহকারী রোগী তোলেন, ওয়েটিং রুমের স্ক্রিনে চলতি নম্বর দেখা যায়।')),
                $feature('document-text', $raw('Prescription', 'প্রেসক্রিপশন'), $raw('Write and print the prescription. The old ones stay with the patient.', 'প্রেসক্রিপশন লিখে প্রিন্ট করুন। আগেরগুলো রোগীর সাথেই থাকে।')),
                $feature('banknotes', $raw('Fees and dues', 'ফি ও বাকি'), $raw('Fee, payment, due and handover of the day, with the share of each chamber.', 'ফি, পেমেন্ট, বাকি ও দিনের টাকা বুঝিয়ে দেওয়া, চেম্বারের ভাগসহ।')),
                $feature('users', $raw('Each person sees own work', 'যার যার কাজ'), $raw('Doctor, assistant and receptionist sign in with their own PIN.', 'ডাক্তার, সহকারী ও রিসেপশনিস্ট নিজের PIN দিয়ে ঢোকেন।')),
            ]),
            'faqs' => $json([
                $faq($raw('Can I use it before I pay?', 'টাকা দেওয়ার আগে চালিয়ে দেখা যাবে?'), $raw('Yes. The first 14 days are free and no payment is taken to begin.', 'যাবে। প্রথম ১৪ দিন ফ্রি, শুরু করতে টাকা লাগে না।')),
                $faq($raw('What happens when my package ends?', 'প্যাকেজ শেষ হলে কী হবে?'), $raw('Everything saved can still be opened. New entries stop until you renew.', 'আগের সব তথ্য দেখা যাবে। নবায়ন না করা পর্যন্ত শুধু নতুন এন্ট্রি বন্ধ থাকবে।')),
            ]),
            'landing' => $json([
                ['type' => 'product_features', 'data' => ['heading' => $raw('What a chamber needs all day', 'চেম্বারে সারাদিন যা লাগে')]],
                ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $raw('The phone, the computer, or both', 'মোবাইল, কম্পিউটার, নাকি দুটোই'), 'subheading' => $raw('Choose what suits your chamber.', 'আপনার চেম্বারে যেটা মানায় বেছে নিন।')]],
                ['type' => 'product_faq', 'data' => []],
            ]),
            'seo' => $json(['title' => $raw('Doctor chamber software for Bangladesh', 'ডাক্তার চেম্বার সিরিয়াল ও প্রেসক্রিপশন সফটওয়্যার'), 'description' => $raw('Serials, prescriptions, fees and reports for doctors\' chambers in Bangladesh, in Bangla. 14 days free.', 'চেম্বারের সিরিয়াল, প্রেসক্রিপশন, ফি ও রিপোর্ট, বাংলায়। ১৪ দিন ফ্রি।')]),
            'is_featured' => false, 'is_active' => false, 'sort' => 620, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $packages = ['mobile' => $raw('Mobile', 'মোবাইল'), 'web' => $raw('Cloud', 'ক্লাউড'), 'both' => $raw('Mobile + Cloud', 'মোবাইল + ক্লাউড')];
        $base = ['product_id' => $product, 'requires_license' => true, 'license_hosting' => 'cloud', 'price_bdt' => 0, 'created_at' => $now, 'updated_at' => $now];
        $sort = 1;
        DB::table('plans')->insert($base + [
            'name' => $json($raw('14-day free trial', '১৪ দিনের ফ্রি ট্রায়াল')), 'billing_period' => 'one_time', 'license_plan' => 'both', 'license_months' => null,
            'is_trial' => true, 'is_popular' => false, 'is_active' => true, 'sort' => $sort++,
        ]);
        foreach (['monthly' => 1, 'half_yearly' => 6, 'yearly' => 12] as $period => $months) {
            foreach ($packages as $code => $name) {
                DB::table('plans')->insert($base + [
                    'name' => $json($name), 'billing_period' => $period, 'license_plan' => $code, 'license_months' => $months,
                    'is_trial' => false, 'is_popular' => $code === 'both', 'is_active' => false, 'sort' => $sort++,
                ]);
            }
        }
        Menu::flush();
    }

    public function down(): void
    {
        DB::table('products')->where('license_product_code', self::CODE)->update(['is_active' => false]);
        Menu::flush();
    }
};
