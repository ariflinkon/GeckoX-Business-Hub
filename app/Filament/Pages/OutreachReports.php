<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Automations\AutomationResource;
use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Services\Marketing\OutreachReport;
use App\Services\SmsGateway;
use App\Support\Sheets\Sheet;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Outreach → Reports: how campaigns and automations did on WhatsApp, SMS and e-mail. "All" adds the channels up and
 * compares them side by side; picking one channel narrows every number, chart and row to it. The per-message log
 * (who got what, when it was seen, what they bought) is one click away in MessageReports.
 */
class OutreachReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Reports';

    protected static ?string $title = 'Outreach reports';

    protected static ?string $slug = 'outreach-reports';

    protected string $view = 'filament.pages.outreach-reports';

    public const CHANNELS = ['all' => 'All channels'] + OutreachReport::CHANNELS;

    public const KINDS = ['all' => 'Campaigns & automations', 'campaign' => 'Campaigns', 'automation' => 'Automations'];

    #[Url]
    public string $channel = 'all';

    #[Url]
    public string $range = '30d';

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    #[Url]
    public string $kind = 'all';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->channel = array_key_exists($this->channel, self::CHANNELS) ? $this->channel : 'all';
        $this->range = array_key_exists($this->range, MessageReports::ranges()) ? $this->range : '30d';
        $this->kind = array_key_exists($this->kind, self::KINDS) ? $this->kind : 'all';
    }

    public function updated(string $property): void
    {
        $this->mount();
    }

    /** null = every channel */
    protected function picked(): ?string
    {
        return $this->channel === 'all' ? null : $this->channel;
    }

    protected function sources(): Collection
    {
        [$from, $to] = MessageReports::periodFor($this->range, $this->from, $this->to);

        return once(fn () => app(OutreachReport::class)->sources($from, $to, $this->picked(), $this->kind === 'all' ? null : $this->kind));
    }

    public static function editUrl(array $row): ?string
    {
        if (! $row['id'] || $row['deleted']) {
            return null;
        }

        return ($row['kind'] === 'campaign' ? BroadcastResource::class : AutomationResource::class)::getUrl('edit', ['record' => $row['id']]);
    }

    public function logUrl(?string $channel = null): string
    {
        return MessageReports::getUrl(array_filter([
            'channel' => $channel ?? ($this->picked() ?? 'whatsapp'),
            'range' => $this->range,
            'from' => $this->range === 'custom' ? $this->from : null,
            'to' => $this->range === 'custom' ? $this->to : null,
        ]));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('log')->label('Message log')->icon('heroicon-m-list-bullet')->color('gray')->url(fn () => $this->logUrl()),
            Action::make('export')->label('Export')->icon('heroicon-m-arrow-down-tray')->color('gray')
                ->modalHeading('Export this report')->modalDescription('One row per campaign and automation, for the channel and period shown.')
                ->modalSubmitActionLabel('Download')
                ->schema([ToggleButtons::make('format')->label('File type')->options(Sheet::FORMATS)->default('xlsx')->inline()->required()])
                ->action(function (array $data) {
                    [$from, $to] = MessageReports::periodFor($this->range, $this->from, $this->to);
                    $rows = $this->sources();

                    return Sheet::download('outreach-report-'.$this->channel.'-'.($from?->format('Y-m-d') ?? 'start').'-to-'.($to ?? now())->format('Y-m-d'), $data['format'],
                        ['type', 'name', 'trigger', 'channel', 'messages', 'sent', 'delivered', 'failed', 'skipped', 'waiting', 'opened', 'seen', 'clicked', 'unsubscribed', 'orders', 'revenue'],
                        function () use ($rows) {
                            foreach ($rows as $r) {
                                yield [$r['kind'], $r['name'], $r['detail'], OutreachReport::CHANNELS[$r['channel']] ?? $r['channel'], $r['messages'], $r['sent'], $r['delivered'],
                                    $r['failed'], $r['skipped'], $r['waiting'], $r['opened'], $r['seen'], $r['clicked'], $r['unsubscribed'], $r['orders'], $r['revenue']];
                            }
                        }, false);
                }),
        ];
    }

    public function getViewData(): array
    {
        [$from, $to] = MessageReports::periodFor($this->range, $this->from, $this->to);
        $report = app(OutreachReport::class);
        $sources = $this->sources();
        $totals = $report->totals($sources);

        return [
            'channels' => self::CHANNELS,
            'kinds' => self::KINDS,
            'ranges' => MessageReports::ranges(),
            'only' => $this->picked(),
            'sources' => $sources,
            'totals' => $totals,
            'sum' => $totals[$this->picked() ?? 'all'],
            'trend' => $report->trend($from, $to, $this->picked()),
            'carts' => $report->carts($from, $to, $this->picked()),
            'start' => $from,
            'end' => $to,
            'window' => SmsGateway::PURCHASE_WINDOW_DAYS,
        ];
    }
}
