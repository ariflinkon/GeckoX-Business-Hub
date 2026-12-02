<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Service;
use App\Support\MegaMenuDefaults;
use App\Support\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        MenuItem::query()->delete();
        $t = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];

        $add = function (string $location, array $label, string $url, int $sort, ?int $parent = null, ?array $description = null) {
            return MenuItem::create([
                'location' => $location, 'parent_id' => $parent, 'label' => $label, 'description' => $description,
                'url' => $url, 'sort' => $sort, 'is_active' => true, 'new_tab' => false,
            ]);
        };

        // Header
        $studio = $add('header', $t('Studio', 'স্টুডিও'), '/studio', 1);
        $tech = $add('header', $t('Technology', 'টেকনোলজি'), '/technology', 2);

        foreach (['studio' => $studio, 'technology' => $tech] as $division => $parent) {
            $i = 0;
            $add('header', $division === 'studio' ? $t('GeckoX Studio overview', 'GeckoX স্টুডিও পরিচিতি') : $t('GeckoX Technology overview', 'GeckoX টেকনোলজি পরিচিতি'),
                '/'.$division, $i++, $parent->id,
                $division === 'studio' ? $t('Ads, strategy and creative under one roof.', 'বিজ্ঞাপন, স্ট্র্যাটেজি আর ক্রিয়েটিভ এক জায়গায়।')
                    : $t('Websites, apps, software and our SaaS products.', 'ওয়েবসাইট, অ্যাপ, সফটওয়্যার আর আমাদের SaaS প্রোডাক্ট।'));

            foreach (Service::where('division', $division)->where('is_active', true)->orderBy('sort')->get() as $service) {
                $excerpt = $service->excerpt ?? [];
                $add('header', $service->title, '/services/'.$service->slug, $i++, $parent->id, [
                    'en' => str($excerpt['en'] ?? '')->limit(70)->toString(),
                    'bn' => str($excerpt['bn'] ?? '')->limit(70)->toString(),
                ]);
            }
        }

        foreach (['studio' => $studio, 'technology' => $tech] as $division => $parent) {
            $add('header', $t('Packages & pricing', 'প্যাকেজ ও দাম'), '/'.$division.'/pricing', 99, $parent->id,
                $t('Fixed prices you can pay for online.', 'নির্দিষ্ট দাম, অনলাইনে পেমেন্ট করা যায়।'));
        }
        $add('header', $t('Website cost calculator', 'ওয়েবসাইট খরচ ক্যালকুলেটর'), '/cost-calculator', 100, $tech->id,
            $t('See a price range in 30 seconds.', '৩০ সেকেন্ডে দামের ধারণা নিন।'));

        foreach ([
            [$t('Products', 'প্রোডাক্ট'), '/products'],
            [$t('Pricing', 'মূল্য'), '/pricing'],
            [$t('Work', 'কাজ'), '/work'],
            [$t('About', 'আমাদের কথা'), '/about'],
            [$t('Blog', 'ব্লগ'), '/blog'],
        ] as $i => [$label, $url]) {
            $item = $add('header', $label, $url, 3 + $i);
            if ($url === '/products') {
                $item->update(['source' => 'products']); // dropdown filled from the product catalog
            }
        }

        // Footer columns
        foreach (['studio' => 'footer_studio', 'technology' => 'footer_technology'] as $division => $location) {
            foreach (Service::where('division', $division)->where('is_active', true)->orderBy('sort')->limit(6)->get() as $i => $service) {
                $add($location, $service->title, '/services/'.$service->slug, $i);
            }
        }
        $add('footer_technology', $t('Our products', 'আমাদের প্রোডাক্ট'), '/products', 10);
        $add('footer_studio', $t('Packages & pricing', 'প্যাকেজ ও দাম'), '/studio/pricing', 10);
        $add('footer_technology', $t('Packages & pricing', 'প্যাকেজ ও দাম'), '/technology/pricing', 11);
        $add('footer_technology', $t('Cost calculator', 'খরচ ক্যালকুলেটর'), '/cost-calculator', 12);

        foreach ([
            [$t('About us', 'আমাদের সম্পর্কে'), '/about'],
            [$t('Our work', 'আমাদের কাজ'), '/work'],
            [$t('Pricing', 'মূল্য তালিকা'), '/pricing'],
            [$t('Careers', 'ক্যারিয়ার'), '/careers'],
            [$t('Blog', 'ব্লগ'), '/blog'],
            [$t('FAQ', 'প্রশ্নোত্তর'), '/faq'],
            [$t('Get a quote', 'কোটেশন নিন'), '/get-a-quote'],
            [$t('Contact', 'যোগাযোগ'), '/contact'],
            [$t('Client login', 'ক্লায়েন্ট লগইন'), '/account'],
        ] as $i => [$label, $url]) {
            $add('footer_company', $label, $url, $i);
        }

        foreach ([
            [$t('Privacy policy', 'গোপনীয়তা নীতি'), '/privacy-policy'],
            [$t('Terms of service', 'সেবার শর্তাবলি'), '/terms'],
            [$t('Refund policy', 'রিফান্ড নীতি'), '/refund-policy'],
        ] as $i => [$label, $url]) {
            $add('footer_legal', $label, $url, $i);
        }

        Menu::flush();
        MegaMenuDefaults::apply();
    }
}
