<?php

namespace App\Filament\Resources\Software\Pages;

use App\Filament\Resources\Software\SoftwareResource;
use App\Models\License;
use App\Services\OnlineTools;
use BackedEnum;
use Filament\Actions\Action;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/** The first page of every project: the same figures for each, then what its tool tells about itself. */
class Overview extends ProjectPage
{
    private const AI = ['on' => 'Voice, photos and notes', 'text' => 'Typed notes only', 'off' => 'Off'];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Overview';

    protected string $view = 'filament.pages.software.overview';

    protected function getViewData(): array
    {
        if (! $this->answers('overview')) {
            $more = $this->answers('tender-overview') ? $this->tender() : [];

            return ['basics' => $this->basics(), 'more' => $more, 'live' => false, 'problem' => $this->problem];
        }
        $n = $this->ask('overview');
        if ($n === null) {
            return ['basics' => $this->basics(), 'live' => false, 'problem' => $this->problem];
        }
        // A tool that sends its own cards needs nothing else here.
        if (isset($n['facts'])) {
            return ['basics' => $this->basics(), 'live' => true, 'problem' => null, 'states' => $n['states'], 'facts' => array_map(fn (array $fact): array => array_pad(array_slice($fact, 0, 4), 5, null), $n['facts']), 'daily' => $n['daily'],
                'missing' => $n['missing'], 'alarms' => $n['alarms'], 'days' => [], 'ai' => 'off'];
        }
        $ago = fn ($time): string => $time === null ? 'never' : Carbon::createFromTimestamp($time)->diffForHumans();

        return [
            'basics' => $this->basics(), 'live' => true, 'problem' => null, 'states' => $n['states'], 'days' => array_reverse($n['days']), 'missing' => $n['missing'], 'alarms' => $n['alarms'],
            // Tone: null is plain, warning and danger ask for attention.
            'facts' => [
                ['AI cost, '.$n['ai']['days'].' days', '$'.number_format($n['ai']['cost_usd'], 2), 'Today $'.number_format($n['spent_today_usd'], 2).' of $'.number_format($n['budget_today_usd'], 2), $n['spent_today_usd'] >= $n['budget_today_usd'] * 0.8 ? 'warning' : null, $this->getResourceUrl('ai-log')],
                ['AI', self::AI[$n['ai_state']] ?? 'Does not run', 'Chosen in Settings', null, $this->getResourceUrl('settings')],
                ['Voice minutes, '.$n['ai']['days'].' days', number_format($n['ai']['voice_minutes']), number_format($n['ai']['runs']).' AI steps', null, null],
                ['AI failures', $n['ai']['runs'] ? round($n['ai']['failed'] / $n['ai']['runs'] * 100, 1).'%' : 'none', number_format($n['ai']['failed']).' of '.number_format($n['ai']['runs']), $n['ai']['failed'] > $n['ai']['runs'] * 0.05 ? 'danger' : null, $this->getResourceUrl('ai-log', ['filters' => ['status' => ['value' => 'failed']]])],
                ['Oldest waiting job', $n['oldest_job_seconds'] === null ? 'nothing waits' : Carbon::now()->subSeconds($n['oldest_job_seconds'])->diffForHumans(syntax: true), $n['failed_jobs'].' failed jobs, '.$n['stuck_logs'].' stuck logs', ($n['oldest_job_seconds'] ?? 0) > 900 || $n['stuck_logs'] > 0 ? 'danger' : null, null],
                ['Storage', Number::fileSize($n['storage_bytes'], 1), 'photos and recordings', null, null],
                ['Newest backup', $n['newest_backup'] ?? 'none', 'Cron ran: '.$ago($n['scheduler_at']), $n['newest_backup'] === null ? 'danger' : null, null],
            ],
            'ai' => $n['ai_state'],
        ];
    }

    /** Known on this website for every project. @return list<array{0: string, 1: string, 2: string, 3: ?string, 4: ?string}> label, value, more, tone, link */
    protected function basics(): array
    {
        $licenses = fn () => License::query()->where('product_code', $this->code())->running();
        $ending = $licenses()->where('type', '!=', 'trial')->whereBetween('expires_at', [now(), now()->addDays(30)])->count();
        $plans = $this->getRecord()->activePlans()->count();
        $connection = SoftwareResource::connection($this->getRecord());

        return array_values(array_filter([
            ['Paid customers', number_format($licenses()->where('type', '!=', 'trial')->count()), 'with a running license', null, $this->getResourceUrl('customers')],
            ['On trial', number_format($licenses()->where('type', 'trial')->count()), 'running trials', null, $this->getResourceUrl('customers')],
            ['Ending in 30 days', number_format($ending), 'paid licenses to renew', $ending > 0 ? 'warning' : null, null],
            ['Packages on sale', number_format($plans), $this->getRecord()->is_active ? 'The product page is live' : 'The product page is hidden', $plans === 0 ? 'warning' : null, $this->getResourceUrl('edit')],
            OnlineTools::is($this->code()) ? ['Connection', $connection, 'Details in Settings', $connection === 'Secret missing' ? 'warning' : null, $this->getResourceUrl('settings')] : null,
        ]));
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: ?string, 4: ?string}> */
    protected function tender(): array
    {
        $n = $this->data('overview');
        if ($n === null) {
            return [];
        }
        [$stats, $health] = [$n['stats'], $n['collector']];
        $running = $health['circuit'] === 'running';

        return [
            ['Tender collection', TenderData::CIRCUITS[$health['circuit']] ?? $health['circuit'], 'Last success: '.self::time($health['last_success_at']), $running ? null : 'danger', $this->getResourceUrl('data')],
            ['Open works tenders', number_format($stats['tenders_open']), 'Newest: '.self::time($health['newest_tender_at']), null, $this->getResourceUrl('data')],
            ['Unreadable pages', $health['parse_failure_rate'].'%', 'in the last 24 hours', $health['parse_failure_rate'] > 5 ? 'warning' : null, $this->getResourceUrl('data')],
            ['Reported matches', number_format($stats['reports_open']), 'waiting for an answer', $stats['reports_open'] > 0 ? 'warning' : null, $this->getResourceUrl('reports')],
            ['Ending in 7 days', number_format($stats['expiring_soon']), 'companies in the app', null, $this->getResourceUrl('customers')],
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('page')->label('Product page')->icon('heroicon-o-globe-alt')->color('gray')->visible(fn () => $this->getRecord()->is_active)->url(fn () => $this->getRecord()->url(), shouldOpenInNewTab: true),
            Action::make('app')->label('Open the app')->icon('heroicon-o-arrow-top-right-on-square')->visible(fn () => OnlineTools::is($this->code()))->url(fn () => OnlineTools::url($this->code()), shouldOpenInNewTab: true),
        ];
    }
}
