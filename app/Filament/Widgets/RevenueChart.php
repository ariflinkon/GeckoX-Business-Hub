<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Support\AdminCache;
use Filament\Widgets\ChartWidget;

/** Paid revenue per day, with the previous period dashed for comparison. */
class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Revenue';

    protected ?string $maxHeight = '260px';

    public ?string $filter = '30';

    protected function getFilters(): ?array
    {
        return ['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days'];
    }

    protected static bool $isLazy = false;

    protected function getData(): array
    {
        return AdminCache::remember('dash:revenue:'.(int) $this->filter, fn () => $this->build());
    }

    protected function build(): array
    {
        $days = (int) ($this->filter ?: 30);
        $from = now()->subDays($days - 1)->startOfDay();
        $sum = fn ($start) => Order::where('payment_status', 'paid')->where('paid_at', '>=', $start)->where('paid_at', '<', $start->copy()->addDays($days))
            ->get(['paid_at', 'amount'])->groupBy(fn ($o) => (int) $start->diffInDays($o->paid_at))->map->sum('amount');
        $now = $sum($from);
        $before = $sum($from->copy()->subDays($days));
        $leaf = '#3F8F75'; // a lighter Leaf that reads on both the light and dark admin

        return [
            'datasets' => [
                [
                    'label' => 'Revenue (৳)',
                    'data' => collect(range(0, $days - 1))->map(fn ($i) => round((float) ($now[$i] ?? 0)))->all(),
                    'borderColor' => $leaf, 'backgroundColor' => $leaf.'22', 'fill' => true, 'tension' => .35, 'pointRadius' => 0, 'borderWidth' => 2.5,
                ],
                [
                    'label' => 'Previous period',
                    'data' => collect(range(0, $days - 1))->map(fn ($i) => round((float) ($before[$i] ?? 0)))->all(),
                    'borderColor' => '#94A3B8', 'borderDash' => [5, 5], 'fill' => false, 'tension' => .35, 'pointRadius' => 0, 'borderWidth' => 1.5,
                ],
            ],
            'labels' => collect(range(0, $days - 1))->map(fn ($i) => $from->copy()->addDays($i)->format('j M'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => true, 'position' => 'bottom']], 'scales' => ['x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 8]], 'y' => ['beginAtZero' => true]]];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
