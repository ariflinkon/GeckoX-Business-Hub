<?php

namespace App\Filament\Resources\Software\Pages;

use BackedEnum;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

/** How many messages each customer of an online tool sent, by channel and month, and about what they cost. Read live from the tool. */
class ChannelReport extends ProjectPage
{
    protected static ?string $section = 'channel-report';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Message report';

    protected static ?string $title = 'Message report';

    protected string $view = 'filament.pages.software.channel-report';

    #[Url]
    public ?string $month = null;

    protected function getViewData(): array
    {
        $answer = $this->ask('report', preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $this->month) ? ['month' => $this->month] : []);
        $rows = collect($answer['rows'] ?? []);

        return ['problem' => $answer === null ? $this->problem : null, 'rows' => $rows, 'shown' => $answer['month'] ?? null,
            'months' => collect($answer['months'] ?? [])->mapWithKeys(fn (string $month): array => [$month => Carbon::createFromFormat('!Y-m', $month)->format('F Y')]),
            'totals' => $rows->groupBy('channel')->map(fn ($of): array => ['messages' => $of->sum('messages'), 'cost' => $of->sum('cost')])];
    }

    public static function taka(int $poisha): string
    {
        return '৳'.number_format($poisha / 100, 2);
    }
}
