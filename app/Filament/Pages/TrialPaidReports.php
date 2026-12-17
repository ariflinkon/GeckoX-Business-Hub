<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Services\Reports as ReportData;
use App\Services\TrialPaidReports as ReportService;
use App\Support\Sheets\Sheet;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Throwable;
use UnitEnum;

/**
 * Sales & Orders → Reports → Trial & paid: trials (taken, active, expired, converted, conversion rate) and paid sales
 * (licenses vs other products vs services, new vs renewals, revenue per currency), by product and date range, with export.
 */
class TrialPaidReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?string $navigationParentItem = 'Reports';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Trial & paid';

    protected static ?string $title = 'Trial & paid reports';

    protected static ?string $slug = 'trial-paid-reports';

    protected string $view = 'filament.pages.trial-paid-reports';

    #[Url]
    public string $tab = 'trials';

    #[Url]
    public string $range = '30d';

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    #[Url]
    public ?int $product = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function updatedTab(): void
    {
        $this->tab = in_array($this->tab, ['trials', 'paid'], true) ? $this->tab : 'trials';
    }

    public function updatedRange(): void
    {
        if ($this->range !== 'custom') {
            $this->range = array_key_exists($this->range, ReportData::RANGES) ? $this->range : '30d';
            [$f, $t] = ReportData::period($this->range);
            [$this->from, $this->to] = [$f->toDateString(), $t->toDateString()];
        }
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    public function period(): array
    {
        if ($this->range === 'custom') {
            try {
                $from = CarbonImmutable::parse((string) $this->from)->startOfDay();
                $to = CarbonImmutable::parse((string) ($this->to ?: 'today'))->endOfDay();

                return $from->lte($to) ? [$from, $to] : [$to->startOfDay(), $from->endOfDay()];
            } catch (Throwable) {
                // fall through to the preset
            }
        }

        return ReportData::period(array_key_exists($this->range, ReportData::RANGES) ? $this->range : '30d');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Export')->icon('heroicon-m-arrow-down-tray')->color('gray')
                ->modalHeading(fn () => 'Export: '.($this->tab === 'paid' ? 'paid orders' : 'trials'))
                ->modalDescription(fn () => 'The rows behind this report, for the dates and product you picked.')
                ->schema([ToggleButtons::make('format')->label('File type')->options(Sheet::FORMATS)->default('csv')->inline()->required()])
                ->modalSubmitActionLabel('Download')
                ->action(fn (array $data) => $this->tab === 'paid' ? $this->exportPaid($data['format']) : $this->exportTrials($data['format'])),
        ];
    }

    public function getViewData(): array
    {
        [$from, $to] = $this->period();
        $r = app(ReportService::class);
        $data = ['ranges' => ReportData::RANGES, 'start' => $from, 'end' => $to,
            'productOptions' => Product::query()->orderBy('sort')->get(['id', 'name'])->mapWithKeys(fn ($p) => [$p->id => $p->tr('name', 'en')])->all()];

        if ($this->tab === 'paid') {
            $orders = $r->paidOrders($from, $to, $this->product);

            return $data + ['paid' => $r->paidSummary($orders), 'recent' => $orders->take(12)];
        }
        $trials = $r->trials($from, $to, $this->product);

        return $data + ['trial' => $r->trialSummary($trials), 'recent' => $trials->take(12)];
    }

    protected function fileName(string $what): string
    {
        [$from, $to] = $this->period();

        return $what.'-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d');
    }

    protected function exportTrials(string $format)
    {
        [$from, $to] = $this->period();
        $rows = app(ReportService::class)->trials($from, $to, $this->product);

        return Sheet::download($this->fileName('trials'), $format,
            ['started', 'product', 'customer', 'email', 'source', 'license', 'expires', 'state', 'converted_at', 'days_to_convert'],
            function () use ($rows) {
                foreach ($rows as $t) {
                    yield [$t['started_at']->format('Y-m-d H:i'), $t['product'], $t['customer'], $t['email'], $t['source'], (string) $t['license_id'],
                        $t['expires_at']?->format('Y-m-d') ?? '', $t['state'], $t['converted_at']?->format('Y-m-d') ?? '', $t['days_to_convert'] ?? ''];
                }
            }, false);
    }

    protected function exportPaid(string $format)
    {
        [$from, $to] = $this->period();
        $orders = app(ReportService::class)->paidOrders($from, $to, $this->product);

        return Sheet::download($this->fileName('paid-orders'), $format,
            ['paid_at', 'order', 'customer', 'email', 'item', 'type', 'sale', 'currency', 'amount', 'discount', 'coupon', 'refunded', 'method'],
            function () use ($orders) {
                foreach ($orders as $o) {
                    yield [$o->paid_at?->format('Y-m-d H:i'), $o->number, $o->customer_name, $o->email, $o->item_name, ReportService::kindOf($o),
                        $o->is_renewal ? 'renewal' : 'new', $o->currency ?: 'BDT', (float) $o->amount, (float) $o->discount, (string) $o->coupon_code,
                        (float) $o->refunded_amount, $o->manual_method ?: $o->payment_method];
                }
            }, false);
    }
}
