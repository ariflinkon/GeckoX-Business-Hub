<?php

namespace App\Filament\Widgets;

use App\Models\CheckoutCart;
use App\Models\Lead;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BusinessStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Business today';

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $month = now()->startOfMonth();
        $paid = fn () => Order::where('payment_status', 'paid');
        $daily = fn ($q, string $col, string $agg = 'count') => collect(range(13, 0))->map(fn ($d) => (float) (clone $q)->whereDate($col, now()->subDays($d))->{$agg}(...($agg === 'sum' ? ['amount'] : [])))->all();
        $revenue = (float) $paid()->where('paid_at', '>=', $month)->sum('amount');
        $lastMonth = (float) $paid()->whereBetween('paid_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()])->sum('amount');
        $change = $lastMonth > 0 ? round(($revenue - $lastMonth) * 100 / $lastMonth) : null;
        $open = CheckoutCart::where('status', 'open')->where('created_at', '>=', now()->subDays(7));
        $toVerify = Order::where('payment_method', 'manual')->where('payment_status', 'pending')->count();

        return [
            Stat::make('Revenue this month', money($revenue))
                ->icon('heroicon-o-banknotes')
                ->description($change === null ? $paid()->where('paid_at', '>=', $month)->count().' paid orders' : ($change >= 0 ? '+' : '').$change.'% vs the same days last month')
                ->descriptionIcon($change !== null ? ($change >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down') : null)
                ->descriptionColor($change !== null && $change < 0 ? 'danger' : 'success')
                ->chart($daily($paid(), 'paid_at', 'sum'))->chartColor('success')
                ->extraAttributes(['class' => 'gx-stat gx-tone-green']),
            Stat::make('Orders (7 days)', $paid()->where('paid_at', '>=', now()->subDays(7))->count())
                ->icon('heroicon-o-shopping-bag')
                ->description(Order::where('created_at', '>=', now()->subDays(7))->count().' started, '.$paid()->where('paid_at', '>=', now()->subDays(7))->count().' paid')
                ->chart($daily($paid(), 'paid_at'))->chartColor('info')
                ->url(route('filament.admin.resources.orders.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-sky']),
            Stat::make('New enquiries (7 days)', Lead::where('created_at', '>=', now()->subDays(7))->count())
                ->icon('heroicon-o-inbox-arrow-down')
                ->description(Lead::where('status', 'new')->count().' not contacted yet')->descriptionColor('warning')
                ->chart($daily(Lead::query(), 'created_at'))->chartColor('warning')
                ->url(route('filament.admin.resources.leads.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-amber']),
            Stat::make('Unfinished checkouts (7 days)', (clone $open)->count())
                ->icon('heroicon-o-shopping-cart')
                ->description(money((float) (clone $open)->sum('amount')).' not paid yet')->descriptionColor('danger')
                ->url(route('filament.admin.resources.checkout-carts.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-rose']),
            Stat::make('Payments to verify', $toVerify)
                ->icon('heroicon-o-clock')
                ->description($toVerify ? 'Manual bKash / Nagad payments waiting' : 'Nothing waiting')->descriptionColor($toVerify ? 'danger' : 'success')
                ->url(route('filament.admin.resources.orders.index'))
                ->extraAttributes(['class' => 'gx-stat '.($toVerify ? 'gx-tone-rose' : 'gx-tone-leaf')]),
            Stat::make('Licences issued (30 days)', Order::whereNotNull('license_key')->where('paid_at', '>=', now()->subDays(30))->count())
                ->icon('heroicon-o-key')
                ->description(($w = Order::where('payment_status', 'paid')->where('status', 'processing')->count()) ? $w.' waiting for the licence server' : 'All issued')
                ->descriptionColor($w ? 'warning' : 'success')
                ->extraAttributes(['class' => 'gx-stat gx-tone-violet']),
        ];
    }
}
