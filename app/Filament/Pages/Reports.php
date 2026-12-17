<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Services\Reports as ReportData;
use App\Support\Sheets\Sheet;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use UnitEnum;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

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
                $this->reportExport('orders', 'Paid orders in this period', fn (string $f) => $this->exportOrders($f)),
                $this->reportExport('products', 'Sales by product', fn (string $f) => $this->exportRows('product', $f)),
                $this->reportExport('sources', 'Sales by source', fn (string $f) => $this->exportRows('source', $f)),
            ])->label('Export')->icon('heroicon-m-arrow-down-tray')->button()->color('gray'),
        ];
    }

    protected function reportExport(string $name, string $label, \Closure $download): Action
    {
        return Action::make($name)->label($label)->icon('heroicon-o-arrow-down-tray')
            ->modalHeading('Export: '.$label)->modalDescription('For the period you picked: '.(ReportData::RANGES[$this->range] ?? $this->range).'.')
            ->schema([ToggleButtons::make('format')->label('File type')->options(Sheet::FORMATS)->default('xlsx')->inline()->required()])
            ->modalSubmitActionLabel('Download')
            ->action(fn (array $data) => $download($data['format']));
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

    protected function exportOrders(string $format)
    {
        [$from, $to] = ReportData::period($this->range);

        return Sheet::download('orders-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d'), $format,
            ['customer', 'phone', 'email', 'order', 'paid_at', 'item', 'amount', 'refunded', 'net', 'method', 'renewal', 'source', 'campaign'],
            function () use ($from, $to) {
                $rows = Order::whereIn('payment_status', ['paid', 'refunded'])->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->lazy(500);
                foreach ($rows as $o) {
                    yield [
                        $o->customer_name, $o->phone, $o->email, $o->number, $o->paid_at?->format('Y-m-d H:i'), $o->item_name, (float) $o->amount, (float) $o->refunded_amount,
                        (float) $o->amount - (float) $o->refunded_amount, $o->manual_method ?: $o->payment_method, $o->is_renewal ? 'yes' : 'no',
                        $o->utm['source'] ?? $o->utm['utm_source'] ?? '', $o->utm['campaign'] ?? $o->utm['utm_campaign'] ?? '',
                    ];
                }
            }, false);
    }

    protected function exportRows(string $kind, string $format)
    {
        $r = app(ReportData::class);
        [$from, $to] = ReportData::period($this->range);
        $orders = $r->paidOrders($from, $to);
        $rows = $kind === 'product' ? $r->byProduct($orders) : $r->bySource($orders);

        return Sheet::download($kind.'s-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d'), $format,
            $kind === 'product' ? ['product', 'orders', 'revenue', 'refunds'] : ['source', 'orders', 'revenue'],
            function () use ($rows) {
                foreach ($rows as $row) {
                    yield array_values((array) $row);
                }
            }, false);
    }
}
