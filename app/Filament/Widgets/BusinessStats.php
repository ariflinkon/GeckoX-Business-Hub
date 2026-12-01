<?php

namespace App\Filament\Widgets;

use App\Models\CheckoutCart;
use App\Models\Lead;
use App\Models\Order;
use App\Support\AdminCache;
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

    /** Shown with the page itself: one request instead of one per widget (each is a full app start on shared hosting). */
    protected static bool $isLazy = false;

    /** Every number on the card, counted once and kept for a moment (see AdminCache). */
    protected function numbers(): array
    {
        return AdminCache::remember('dash:business', function () {
            $month = now()->startOfMonth();
            $week = now()->subDays(7);
            $paid = fn () => Order::where('payment_status', 'paid');
            $open = fn () => CheckoutCart::where('status', 'open')->where('created_at', '>=', $week);

            return [
                'revenue' => (float) $paid()->where('paid_at', '>=', $month)->sum('amount'),
                'month_orders' => $paid()->where('paid_at', '>=', $month)->count(),
                'last_month' => (float) $paid()->whereBetween('paid_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()])->sum('amount'),
                'paid_7' => $paid()->where('paid_at', '>=', $week)->count(),
                'started_7' => Order::where('created_at', '>=', $week)->count(),
                'leads_7' => Lead::where('created_at', '>=', $week)->count(),
                'leads_new' => Lead::where('status', 'new')->count(),
                'carts' => $open()->count(),
                'carts_sum' => (float) $open()->sum('amount'),
                'verify' => Order::where('payment_method', 'manual')->where('payment_status', 'pending')->count(),
                'licences' => Order::whereNotNull('license_key')->where('paid_at', '>=', now()->subDays(30))->count(),
                'waiting' => Order::where('payment_status', 'paid')->where('status', 'processing')->count(),
                'chart_revenue' => self::daily($paid(), 'paid_at', 'sum(amount)'),
                'chart_orders' => self::daily($paid(), 'paid_at', 'count(*)'),
                'chart_leads' => self::daily(Lead::query(), 'created_at', 'count(*)'),
            ];
        });
    }

    /** The last 14 days, oldest first, in one grouped query (DATE() works on MySQL and SQLite). */
    protected static function daily($query, string $col, string $agg): array
    {
        $from = now()->subDays(13)->startOfDay();
        $rows = $query->where($col, '>=', $from)->selectRaw("date($col) as d, $agg as v")->groupBy('d')->pluck('v', 'd');

        return collect(range(13, 0))->map(fn ($n) => (float) ($rows[now()->subDays($n)->toDateString()] ?? 0))->all();
    }

    protected function getStats(): array
    {
        $x = $this->numbers();
        $revenue = $x['revenue'];
        $lastMonth = $x['last_month'];
        $change = $lastMonth > 0 ? round(($revenue - $lastMonth) * 100 / $lastMonth) : null;
        $toVerify = $x['verify'];
        $w = $x['waiting'];

        return [
            Stat::make('Revenue this month', money($revenue))
                ->icon('heroicon-o-banknotes')
                ->description($change === null ? $x['month_orders'].' paid orders' : ($change >= 0 ? '+' : '').$change.'% vs the same days last month')
                ->descriptionIcon($change !== null ? ($change >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down') : null)
                ->descriptionColor($change !== null && $change < 0 ? 'danger' : 'success')
                ->chart($x['chart_revenue'])->chartColor('success')
                ->extraAttributes(['class' => 'gx-stat gx-tone-green']),
            Stat::make('Orders (7 days)', $x['paid_7'])
                ->icon('heroicon-o-shopping-bag')
                ->description($x['started_7'].' started, '.$x['paid_7'].' paid')
                ->chart($x['chart_orders'])->chartColor('info')
                ->url(route('filament.admin.resources.orders.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-sky']),
            Stat::make('New enquiries (7 days)', $x['leads_7'])
                ->icon('heroicon-o-inbox-arrow-down')
                ->description($x['leads_new'].' not contacted yet')->descriptionColor('warning')
                ->chart($x['chart_leads'])->chartColor('warning')
                ->url(route('filament.admin.resources.leads.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-amber']),
            Stat::make('Unfinished checkouts (7 days)', $x['carts'])
                ->icon('heroicon-o-shopping-cart')
                ->description(money($x['carts_sum']).' not paid yet')->descriptionColor('danger')
                ->url(route('filament.admin.resources.checkout-carts.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-rose']),
            Stat::make('Payments to verify', $toVerify)
                ->icon('heroicon-o-clock')
                ->description($toVerify ? 'Manual bKash / Nagad payments waiting' : 'Nothing waiting')->descriptionColor($toVerify ? 'danger' : 'success')
                ->url(route('filament.admin.resources.orders.index'))
                ->extraAttributes(['class' => 'gx-stat '.($toVerify ? 'gx-tone-rose' : 'gx-tone-leaf')]),
            Stat::make('Licences issued (30 days)', $x['licences'])
                ->icon('heroicon-o-key')
                ->description($w ? $w.' waiting for the licence server' : 'All issued')
                ->descriptionColor($w ? 'warning' : 'success')
                ->extraAttributes(['class' => 'gx-stat gx-tone-violet']),
        ];
    }
}
