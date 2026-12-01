<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

/** Greeting band at the top of the dashboard with the day's main shortcuts. */
class WelcomeBanner extends Widget
{
    protected string $view = 'filament.widgets.welcome-banner';

    protected static bool $isLazy = false;

    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    public function greeting(): string
    {
        $h = (int) now()->timezone((string) setting('general.timezone', 'Asia/Dhaka'))->format('G');

        return match (true) {
            $h < 5 => 'Working late',
            $h < 12 => 'Good morning',
            $h < 17 => 'Good afternoon',
            default => 'Good evening',
        };
    }

    public function actions(): array
    {
        $links = [
            ['New campaign', 'filament.admin.resources.marketing-campaigns.create', 'heroicon-m-paper-airplane', true],
            ['Orders', 'filament.admin.resources.orders.index', 'heroicon-m-shopping-bag', false],
            ['Unfinished checkouts', 'filament.admin.resources.checkout-carts.index', 'heroicon-m-shopping-cart', false],
            ['View website', null, 'heroicon-m-globe-alt', false],
        ];

        return array_values(array_filter(array_map(function ($l) {
            try {
                return ['label' => $l[0], 'url' => $l[1] ? route($l[1]) : url('/'), 'icon' => $l[2], 'main' => $l[3], 'external' => $l[1] === null];
            } catch (\Throwable) {
                return null;
            }
        }, $links)));
    }
}
