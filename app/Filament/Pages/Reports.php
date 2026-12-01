<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Services\Reports as ReportData;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use UnitEnum;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Reports';

    protected string $view = 'filament.pages.reports';

    #[Url]
    public string $range = 'this_month';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function updatedRange(): void
    {
        $this->range = array_key_exists($this->range, ReportData::RANGES) ? $this->range : 'this_month';
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('orders')->label('Paid orders in this period')->icon('heroicon-o-arrow-down-tray')->action(fn () => $this->exportOrders()),
                Action::make('products')->label('Sales by product')->icon('heroicon-o-arrow-down-tray')->action(fn () => $this->exportRows('product')),
                Action::make('sources')->label('Sales by source')->icon('heroicon-o-arrow-down-tray')->action(fn () => $this->exportRows('source')),
            ])->label('Export CSV')->icon('heroicon-m-arrow-down-tray')->button()->color('gray'),
        ];
    }

    public function getViewData(): array
    {
        $r = app(ReportData::class);
        [$from, $to] = ReportData::period($this->range);
        $orders = $r->paidOrders($from, $to);

        return [
            'ranges' => ReportData::RANGES, 'from' => $from, 'to' => $to,
            'sum' => $r->summary($from, $to), 'months' => $r->months(), 'recurring' => $r->recurring(),
            'products' => $r->byProduct($orders), 'sources' => $r->bySource($orders), 'methods' => $r->byMethod($orders),
            'pipe' => $r->pipeline($from, $to), 'marketing' => $r->marketing($from, $to),
        ];
    }

    protected function exportOrders()
    {
        [$from, $to] = ReportData::period($this->range);

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['order', 'paid_at', 'customer', 'email', 'item', 'amount', 'refunded', 'net', 'method', 'renewal', 'source', 'campaign']);
            Order::whereIn('payment_status', ['paid', 'refunded'])->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')
                ->chunk(500, fn ($rows) => $rows->each(fn (Order $o) => fputcsv($out, [
                    $o->number, $o->paid_at?->format('Y-m-d H:i'), $o->customer_name, $o->email, $o->item_name, $o->amount, $o->refunded_amount,
                    (float) $o->amount - (float) $o->refunded_amount, $o->manual_method ?: $o->payment_method, $o->is_renewal ? 'yes' : 'no',
                    $o->utm['source'] ?? $o->utm['utm_source'] ?? '', $o->utm['campaign'] ?? $o->utm['utm_campaign'] ?? '',
                ])));
            fclose($out);
        }, 'orders-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.csv');
    }

    protected function exportRows(string $kind)
    {
        $r = app(ReportData::class);
        [$from, $to] = ReportData::period($this->range);
        $orders = $r->paidOrders($from, $to);
        $rows = $kind === 'product' ? $r->byProduct($orders) : $r->bySource($orders);

        return response()->streamDownload(function () use ($rows, $kind) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $kind === 'product' ? ['product', 'orders', 'revenue', 'refunds'] : ['source', 'orders', 'revenue']);
            foreach ($rows as $row) {
                fputcsv($out, array_values($row));
            }
            fclose($out);
        }, $kind.'s-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.csv');
    }
}
