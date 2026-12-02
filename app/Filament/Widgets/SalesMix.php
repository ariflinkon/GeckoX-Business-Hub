<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Support\AdminCache;
use Filament\Widgets\ChartWidget;

/** Where the money came from in the last 90 days: revenue by product. */
class SalesMix extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Sales by product (90 days)';

    protected ?string $maxHeight = '260px';

    protected static bool $isLazy = false;

    protected function getData(): array
    {
        return AdminCache::remember('dash:mix', fn () => $this->build());
    }

    protected function build(): array
    {
        $rows = Order::with('product')->where('payment_status', 'paid')->where('paid_at', '>=', now()->subDays(90))->get(['product_id', 'amount'])
            ->groupBy('product_id')->map(fn ($g) => ['name' => $g->first()->product?->tr('name', 'en') ?? 'Other', 'sum' => (float) $g->sum('amount')])
            ->sortByDesc('sum')->values();
        $top = $rows->take(5);
        if ($rows->count() > 5) {
            $top->push(['name' => 'Other', 'sum' => $rows->slice(5)->sum('sum')]);
        }
        $colors = ['#3F8F75', '#9BD400', '#0EA5E9', '#F59E0B', '#F43F5E', '#8B5CF6'];

        return [
            'datasets' => [[
                'data' => $top->pluck('sum')->map(fn ($v) => round($v))->all() ?: [1],
                'backgroundColor' => $top->isEmpty() ? ['#E5E8E3'] : array_slice($colors, 0, $top->count()),
                'borderWidth' => 0, 'hoverOffset' => 6,
            ]],
            'labels' => $top->pluck('name')->all() ?: ['No sales yet'],
        ];
    }

    protected function getOptions(): array
    {
        return ['cutout' => '68%', 'plugins' => ['legend' => ['position' => 'right']], 'scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
