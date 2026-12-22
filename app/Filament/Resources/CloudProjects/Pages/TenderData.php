<?php

namespace App\Filament\Resources\CloudProjects\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;

/** Tender Match Engine: collecting the public tenders, and what could not be read or matched. */
class TenderData extends ProjectPage
{
    public const CIRCUITS = ['running' => 'Running', 'paused' => 'Paused', 'open' => 'Stopped: the portal refused us'];

    public const RUNS = ['light' => 'New tenders', 'sweep' => 'All open tenders', 'recheck' => 'Followed tenders', 'amendments' => 'Amendments'];

    public const CONFIDENCE = ['exact' => 'From the annual procurement plan', 'probable' => 'Likely, from the plan', 'security_bound' => 'Worked out from the security', 'unit_uncertain' => 'Unit is uncertain', 'unknown' => 'Not known'];

    protected static ?string $section = 'data';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?string $navigationLabel = 'Tender data';

    protected string $view = 'filament.pages.cloud-project.tender.data';

    /** @var array<string, mixed>|null the collector as last drawn */
    protected ?array $collector = null;

    protected function getViewData(): array
    {
        $collector = $this->collector();
        $quality = $collector === null ? null : $this->data('quality');
        if ($quality === null) {
            return ['problem' => $this->problem];
        }
        $h = $collector['health'];

        return ['problem' => null, 'runs' => $collector['runs'], 'stopped' => $h['circuit'] !== 'running', 'facts' => [
            ['Collection', self::CIRCUITS[$h['circuit']] ?? $h['circuit'], $h['reason'] ?? '', $h['circuit'] === 'running' ? null : 'danger', null],
            ['Last success', self::time($h['last_success_at']), 'Newest tender: '.self::time($h['newest_tender_at']), null, null],
            ['Requests today', number_format($h['requests_today']), 'of '.number_format($h['daily_cap']).' allowed', null, null],
            ['Pages read', number_format($h['pages_last_day']), 'in 24 hours, '.number_format($h['pages_last_hour']).' in the last hour', null, null],
            ['Unreadable pages', $h['parse_failure_rate'].'%', 'in 24 hours', $h['parse_failure_rate'] > 5 ? 'warning' : null, null],
        ]] + $quality;
    }

    /** @return array<string, mixed>|null */
    protected function collector(): ?array
    {
        return $this->collector ??= $this->data('collector');
    }

    protected function getHeaderActions(): array
    {
        $is = fn (bool $running): bool => $this->collector() !== null && ($this->collector()['health']['circuit'] === 'running') === $running;

        return [
            self::withReason(Action::make('import')->label('Import a file')->icon('heroicon-o-arrow-up-tray')->color('gray')->modalDescription('Tenders can be added this way even while the collection is stopped.'),
                function (array $data): void {
                    $file = $data['file'];
                    $this->change('quality/import', ['file_name' => $file->getClientOriginalName(), 'file_content' => base64_encode($file->get())], $data['reason'], $file->getClientOriginalName(), 'Imported');
                }, [FileUpload::make('file')->label('CSV, or a notice page saved from the portal')->storeFiles(false)->maxSize(5120)->required()]),
            self::withReason(Action::make('run')->label('Run now')->icon('heroicon-o-play')->color('gray')->visible(fn () => $is(true)),
                fn (array $data) => $this->change('collector/run', ['kind' => $data['kind']], $data['reason'], self::RUNS[$data['kind']], 'Started'), [Radio::make('kind')->label('What to read')->options(self::RUNS)->default('light')->required()]),
            self::withReason(Action::make('pause')->label('Pause collection')->icon('heroicon-o-pause')->color('danger')->visible(fn () => $is(true)),
                fn (array $data) => $this->change('collector/switch', ['action' => 'pause'], $data['reason'], null, 'Collection is paused')),
            self::withReason(Action::make('resume')->label('Resume collection')->icon('heroicon-o-play')->visible(fn () => $is(false))->modalDescription('If the portal refused us, find out why before you resume.'),
                fn (array $data) => $this->change('collector/switch', ['action' => 'resume'], $data['reason'], null, 'Collection is running')),
        ];
    }

    public function retryAction(): Action
    {
        return self::withReason(Action::make('retry')->label('Read again')->color('gray')->size('sm')->modalDescription('Reads the stored page again. It sends nothing to the portal.'),
            fn (array $arguments, array $data) => $this->change('quality/retry', ['failure' => (int) $arguments['id']], $data['reason'], $arguments['ref'], 'The page was read'));
    }

    public function dismissAction(): Action
    {
        return self::withReason(Action::make('dismiss')->label('Dismiss')->color('gray')->size('sm'),
            fn (array $arguments, array $data) => $this->change('quality/dismiss', ['failure' => (int) $arguments['id']], $data['reason'], $arguments['ref'], 'Dismissed'));
    }

    /** @param array<string, mixed> $data */
    protected function change(string $path, array $data, string $reason, ?string $subject, string $done): void
    {
        $this->tell($path, $data, $reason, $subject, $done);
        $this->collector = null;                       // drawn again with the new state
    }
}
