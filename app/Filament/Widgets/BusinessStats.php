<?php

namespace App\Filament\Widgets;

use App\Models\Lead;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BusinessStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $month = now()->startOfMonth();
        $paid = Order::where('payment_status', 'paid')->where('paid_at', '>=', $month);
        $trend = collect(range(13, 0))->map(fn ($d) => (float) Order::where('payment_status', 'paid')->whereDate('paid_at', now()->subDays($d))->sum('amount'))->all();
        $leadTrend = collect(range(13, 0))->map(fn ($d) => Lead::whereDate('created_at', now()->subDays($d))->count())->all();

        return [
            Stat::make('Revenue this month', '৳'.number_format((float) (clone $paid)->sum('amount')))
                ->description((clone $paid)->count().' paid orders')->chart($trend)->color('success'),
            Stat::make('New leads (7 days)', Lead::where('created_at', '>=', now()->subDays(7))->count())
                ->description(Lead::where('status', 'new')->count().' not contacted yet')->chart($leadTrend)->color('warning'),
            Stat::make('Payments to verify', Order::where('payment_method', 'manual')->where('payment_status', 'pending')->count())
                ->description('Manual bKash / Nagad payments')->color('danger'),
            Stat::make('Licenses issued (30 days)', Order::whereNotNull('license_key')->where('paid_at', '>=', now()->subDays(30))->count())
                ->description(Order::where('payment_status', 'paid')->where('status', 'processing')->count().' waiting for the dashboard'),
        ];
    }
}
