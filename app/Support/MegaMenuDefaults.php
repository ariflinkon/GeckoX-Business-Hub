<?php

namespace App\Support;

use App\Models\MenuItem;

/**
 * Starting icons and categories for the header mega menu. Applied once (migration and seeder) to items
 * that have none yet; everything stays editable in Admin → Menus.
 */
class MegaMenuDefaults
{
    public const GROUPS = [
        'ads' => ['en' => 'Advertising', 'bn' => 'বিজ্ঞাপন'],
        'content' => ['en' => 'Content & brand', 'bn' => 'কনটেন্ট ও ব্র্যান্ড'],
        'growth' => ['en' => 'Growth', 'bn' => 'গ্রোথ'],
        'web' => ['en' => 'Websites', 'bn' => 'ওয়েবসাইট'],
        'software' => ['en' => 'Software & apps', 'bn' => 'সফটওয়্যার ও অ্যাপ'],
        'support' => ['en' => 'Design & support', 'bn' => 'ডিজাইন ও সাপোর্ট'],
    ];

    /** url => [heroicon, group key or null for the highlight column] */
    public const ITEMS = [
        '/studio' => ['sparkles', null],
        '/studio/pricing' => ['tag', null],
        '/services/meta-ads' => ['megaphone', 'ads'],
        '/services/google-ads' => ['magnifying-glass-circle', 'ads'],
        '/services/tiktok-ads' => ['video-camera', 'ads'],
        '/services/influencer-marketing' => ['user-group', 'ads'],
        '/services/social-media-management' => ['chat-bubble-left-right', 'content'],
        '/services/content-creative' => ['camera', 'content'],
        '/services/branding-design' => ['swatch', 'content'],
        '/services/seo' => ['arrow-trending-up', 'growth'],
        '/services/email-sms-marketing' => ['envelope-open', 'growth'],
        '/services/marketing-strategy' => ['presentation-chart-line', 'growth'],
        '/technology' => ['sparkles', null],
        '/technology/pricing' => ['tag', null],
        '/cost-calculator' => ['calculator', null],
        '/services/business-website' => ['building-office-2', 'web'],
        '/services/ecommerce-website' => ['shopping-bag', 'web'],
        '/services/portfolio-website' => ['photo', 'web'],
        '/services/blog-website' => ['newspaper', 'web'],
        '/services/landing-page' => ['rocket-launch', 'web'],
        '/services/education-website' => ['academic-cap', 'web'],
        '/services/web-application' => ['window', 'software'],
        '/services/custom-software' => ['cpu-chip', 'software'],
        '/services/mobile-app-development' => ['device-phone-mobile', 'software'],
        '/services/saas-development' => ['cloud', 'software'],
        '/services/ui-ux-design' => ['paint-brush', 'support'],
        '/services/api-integration' => ['puzzle-piece', 'support'],
        '/services/maintenance-hosting' => ['wrench-screwdriver', 'support'],
    ];

    public static function apply(): void
    {
        MenuItem::where('location', 'header')->whereNotNull('parent_id')->get()->each(function (MenuItem $item) {
            [$icon, $group] = self::ITEMS[$item->url] ?? [null, null];
            $changes = [];
            if (! $item->icon && $icon) {
                $changes['icon'] = $icon;
            }
            if (empty($item->group) && $group) {
                $changes['group'] = self::GROUPS[$group];
            }
            if ($changes) {
                $item->update($changes);
            }
        });
        Menu::flush();
    }

    /** Heroicons offered in the admin picker. */
    public const ICONS = [
        'sparkles', 'megaphone', 'magnifying-glass-circle', 'video-camera', 'user-group', 'chat-bubble-left-right', 'camera', 'swatch',
        'arrow-trending-up', 'envelope-open', 'presentation-chart-line', 'building-office-2', 'shopping-bag', 'shopping-cart', 'photo',
        'newspaper', 'rocket-launch', 'academic-cap', 'window', 'cpu-chip', 'device-phone-mobile', 'cloud', 'paint-brush', 'puzzle-piece',
        'wrench-screwdriver', 'tag', 'calculator', 'code-bracket', 'command-line', 'server-stack', 'shield-check', 'key', 'chart-bar',
        'chart-pie', 'globe-alt', 'light-bulb', 'cube', 'briefcase', 'credit-card', 'banknotes', 'bolt', 'film', 'pencil-square',
        'document-text', 'book-open', 'lifebuoy', 'phone', 'map-pin', 'heart', 'star', 'gift', 'users', 'cog-6-tooth', 'squares-2x2',
        'computer-desktop', 'table-cells', 'server', 'arrow-right',
        'building-storefront', 'clipboard-document-list', 'scissors', 'beaker', 'truck', 'home-modern', 'scale', 'queue-list',
    ];

    /** @return array<string, string> icon name => the icon with its name, for an admin select that allows HTML */
    public static function iconOptions(): array
    {
        return collect(MegaMenuDefaults::ICONS)->mapWithKeys(fn ($i) => [$i => '<span style="display:inline-flex;align-items:center;gap:.5rem">'.svg('heroicon-o-'.$i, '', ['style' => 'width:18px;height:18px'])->toHtml().e($i).'</span>'])->all();
    }
}
