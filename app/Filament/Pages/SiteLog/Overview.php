<?php

namespace App\Filament\Pages\SiteLog;

use App\Models\ToolAudit;
use BackedEnum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

class Overview extends SiteLogPage implements HasTable
{
    private const AI = ['on' => 'Voice, photos and notes', 'text' => 'Typed notes only', 'off' => 'Off'];

    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-microphone';

    protected static ?string $navigationParentItem = null;

    protected static ?string $navigationLabel = 'Site Log';

    protected static ?string $title = 'Site Log';

    protected static ?int $navigationSort = 80;

    protected static ?string $slug = 'site-log';

    protected string $view = 'filament.pages.site-log.overview';

    protected function getViewData(): array
    {
        $n = $this->ask('overview');
        if ($n === null) {
            return ['problem' => $this->problem];
        }
        $ago = fn ($time): string => $time === null ? 'never' : Carbon::createFromTimestamp($time)->diffForHumans();

        return [
            'problem' => null, 'states' => $n['states'], 'days' => array_reverse($n['days']), 'missing' => $n['missing'], 'alarms' => $n['alarms'],
            // Tone: null is plain, warning and danger ask for attention.
            'facts' => [
                ['AI cost, '.$n['ai']['days'].' days', '$'.number_format($n['ai']['cost_usd'], 2), 'Today $'.number_format($n['spent_today_usd'], 2).' of $'.number_format($n['budget_today_usd'], 2), $n['spent_today_usd'] >= $n['budget_today_usd'] * 0.8 ? 'warning' : null, AiLog::getUrl()],
                ['AI', self::AI[$n['ai_state']] ?? 'Does not run', 'Chosen in Settings', null, Settings::getUrl()],
                ['Voice minutes, '.$n['ai']['days'].' days', number_format($n['ai']['voice_minutes']), number_format($n['ai']['runs']).' AI steps', null, null],
                ['AI failures', $n['ai']['runs'] ? round($n['ai']['failed'] / $n['ai']['runs'] * 100, 1).'%' : 'none', number_format($n['ai']['failed']).' of '.number_format($n['ai']['runs']), $n['ai']['failed'] > $n['ai']['runs'] * 0.05 ? 'danger' : null, AiLog::getUrl(['filters' => ['status' => ['value' => 'failed']]])],
                ['Oldest waiting job', $n['oldest_job_seconds'] === null ? 'nothing waits' : Carbon::now()->subSeconds($n['oldest_job_seconds'])->diffForHumans(syntax: true), $n['failed_jobs'].' failed jobs, '.$n['stuck_logs'].' stuck logs', ($n['oldest_job_seconds'] ?? 0) > 900 || $n['stuck_logs'] > 0 ? 'danger' : null, null],
                ['Storage', Number::fileSize($n['storage_bytes'], 1), 'photos and recordings', null, null],
                ['Newest backup', $n['newest_backup'] ?? 'none', 'Cron ran: '.$ago($n['scheduler_at']), $n['newest_backup'] === null ? 'danger' : null, null],
            ],
            'ai' => $n['ai_state'],
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Changes made from this admin')
            ->query(fn () => ToolAudit::query()->where('product_code', self::CODE)->with('user'))
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('d M Y, H:i', 'Asia/Dhaka')->sortable(),
                TextColumn::make('user.name')->label('Who')->placeholder('Deleted account')->description(fn (ToolAudit $r) => $r->user_id ? '#'.$r->user_id : null),
                TextColumn::make('action')->fontFamily('mono'),
                TextColumn::make('subject')->placeholder('—')->searchable(),
                TextColumn::make('reason')->wrap()->searchable(),
                TextColumn::make('result')->badge()->formatStateUsing(fn (string $state) => ToolAudit::RESULTS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'ok' => 'success', 'refused' => 'gray', default => 'warning'
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No changes yet');
    }
}
