<?php

namespace App\Filament\Resources\CheckoutCarts\Widgets;

use App\Models\CheckoutCart;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RecoveryStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $since = now()->subDays(30);
        $all = CheckoutCart::where('created_at', '>=', $since);
        $started = (clone $all)->count();
        $bought = (clone $all)->where('status', 'converted')->count();
        $won = (clone $all)->where('recovered', true)->count();
        $open = CheckoutCart::where('status', 'open')->where('created_at', '>=', now()->subDays(7));

        return [
            Stat::make('Waiting (7 days)', (string) (clone $open)->count())->description('৳'.number_format((float) (clone $open)->sum('amount')).' not paid yet')->color('warning'),
            Stat::make('Finished (30 days)', $started ? round($bought / $started * 100).'%' : '—')->description("$bought of $started checkouts were paid"),
            Stat::make('Won back by reminders', (string) $won)->description('৳'.number_format((float) (clone $all)->where('recovered', true)->sum('amount')).' in 30 days')->color('success'),
        ];
    }
}
