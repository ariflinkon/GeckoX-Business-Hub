<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

/** Shortcuts on the dashboard so the most-used screens are one click away. */
class QuickLinks extends Widget
{
    protected string $view = 'filament.widgets.quick-links';

    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function getLinks(): array
    {
        $links = [
            ['Website pages', 'Edit Home, About, Pricing, landing pages', 'filament.admin.resources.pages.index', 'heroicon-o-document-duplicate', 'leaf'],
            ['Add a new page', 'Build a page or ad landing page from blocks', 'filament.admin.resources.pages.create', 'heroicon-o-document-plus', 'leaf'],
            ['Packages & products', 'Prices, plans and sales pages', 'filament.admin.resources.products.index', 'heroicon-o-cube', 'violet'],
            ['Services', 'Studio and Technology services', 'filament.admin.resources.services.index', 'heroicon-o-briefcase', 'violet'],
            ['Orders', 'Payments and licences', 'filament.admin.resources.orders.index', 'heroicon-o-shopping-bag', 'sky'],
            ['Leads', 'Enquiries and quote requests', 'filament.admin.resources.leads.index', 'heroicon-o-inbox-arrow-down', 'amber'],
            ['Campaigns', 'E-mail, SMS and WhatsApp', 'filament.admin.resources.marketing-campaigns.index', 'heroicon-o-paper-airplane', 'rose'],
            ['Contacts', 'Customers, subscribers, tags', 'filament.admin.resources.contacts.index', 'heroicon-o-user-group', 'rose'],
            ['License server', 'Open the License Panel admin (signed in)', 'license-server', 'heroicon-o-key', 'green'],
            ['Menus', 'Header and footer links', 'filament.admin.resources.menu-items.index', 'heroicon-o-bars-3', 'spark'],
            ['Colours & fonts', 'Theme and brand settings', 'filament.admin.pages.appearance-settings', 'heroicon-o-swatch', 'spark'],
        ];

        return array_values(array_filter(array_map(function ($l) {
            try {
                return ['label' => $l[0], 'hint' => $l[1], 'url' => route($l[2]), 'icon' => $l[3], 'tone' => $l[4], 'external' => $l[2] === 'license-server'];
            } catch (\Throwable) {
                return null;
            }
        }, $links)));
    }
}
