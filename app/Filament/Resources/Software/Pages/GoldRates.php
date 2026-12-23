<?php

namespace App\Filament\Resources\Software\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/** Jewellery Shop Manager: the rate desk. A notice of BAJUS is entered here once, and every shop has it within a minute. */
class GoldRates extends ProjectPage
{
    /** One bhori is 11.664 g. */
    private const BHORI = 11.664;

    /** A larger change than this looks like a typing mistake. */
    private const LARGE = 5;

    protected static ?string $section = 'rates';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Rates';

    protected string $view = 'filament.pages.software.jewel.rates';

    /** @var array<string, mixed>|null asked once per request */
    protected ?array $desk = null;

    /** @return array<string, mixed>|null */
    protected function desk(): ?array
    {
        return $this->desk ??= $this->ask('rates');
    }

    protected function getViewData(): array
    {
        $desk = $this->desk();

        return ['problem' => $desk === null ? $this->problem : null, 'desk' => $desk];
    }

    public function noticeAction(): Action
    {
        return self::withReason(Action::make('notice')->label('Enter a notice')->icon('heroicon-o-plus')
            ->modalDescription('Type the price of one gram as the notice of BAJUS has it, with VAT inside. Leave a line empty when the notice does not name it.')
            ->fillForm($this->proposed(...)),
            function (array $data): void {
                $lines = array_filter($data['lines'] ?? [], 'filled');
                $starts = Carbon::parse($data['starts_at'], 'UTC')->timezone('Asia/Dhaka');
                $this->change('rates/save', ['starts_at' => $starts->format('Y-m-d H:i'), 'source' => $data['source'], 'lines' => $this->keyed($lines)], $data['reason'], $starts->format('d M Y, H:i'), 'Every shop gets this rate');
            }, [
                DateTimePicker::make('starts_at')->label('In force from')->seconds(false)->timezone('Asia/Dhaka')->required()->helperText('Dhaka time. A time in the future waits until then.'),
                TextInput::make('source')->label('Source')->placeholder('BAJUS notice of 22 December 2026')->required()->maxLength(300),
                Grid::make(2)->schema(fn (): array => array_map(fn (array $karat, int $n): TextInput => TextInput::make("lines.$n")->label($karat['name'].', ৳ per gram')->numeric()->minValue(1)->maxValue(10_000_000)->live(onBlur: true)
                    ->helperText(fn (Get $get): HtmlString => $this->difference($karat['key'], $get("lines.$n"))), $this->desk()['karats'] ?? [], array_keys($this->desk()['karats'] ?? []))),
                Checkbox::make('compared')->label('I compared every line with the notice, and the changes above are right')->accepted()->required(),
            ])->modalWidth('2xl')->modalSubmitActionLabel('Confirm and send to every shop');
    }

    /** Empty, or what an automatic source announced. Somebody still compares it with the notice. @return array<string, mixed> */
    protected function proposed(): array
    {
        $found = $this->desk()['proposal'] ?? null;
        $keys = array_column($this->desk()['karats'] ?? [], 'key');

        return $found === null ? ['starts_at' => now()->toDateTimeString()] : [
            'starts_at' => Carbon::parse($found['starts_at'])->utc()->toDateTimeString(), 'source' => $found['source'],
            'lines' => collect($found['lines'])->mapWithKeys(fn (int $paisa, string $key): array => [array_search($key, $keys, true) => (string) ($paisa / 100)])->all(),
        ];
    }

    public function cancelRateAction(): Action
    {
        return self::withReason(Action::make('cancelRate')->label('Cancel')->color('danger')->size('sm')->modalHeading('Cancel this notice')->modalDescription('Shops go back to the notice before it within a minute. Memos that were made keep their rate.'),
            fn (array $arguments, array $data) => $this->change('rates/cancel', ['id' => $arguments['id']], $data['reason'], $arguments['source'], 'The notice was cancelled'));
    }

    /** What a typed price means beside the last one, in taka a bhori. */
    protected function difference(string $karat, mixed $typed): HtmlString
    {
        $last = $this->desk()['current']['lines'][$karat] ?? null;
        $before = $last === null ? 'No price yet' : 'Now ৳'.self::money($last / 100).' a gram, ৳'.self::money($last / 100 * self::BHORI).' a bhori';
        if (! is_numeric($typed) || (float) $typed <= 0) {
            return new HtmlString(e($before));
        }
        $new = ' New: ৳'.self::money((float) $typed * self::BHORI).' a bhori';
        if ($last === null) {
            return new HtmlString(e($before.'.'.$new));
        }
        $change = (float) $typed - $last / 100;
        $percent = $change / ($last / 100) * 100;
        $text = e($before.'.'.$new.', '.($change < 0 ? 'down' : 'up').' ৳'.self::money(abs($change) * self::BHORI).' ('.number_format(abs($percent), 1).'%).');

        return new HtmlString(abs($percent) > self::LARGE ? '<strong style="color:#b42318">'.$text.' This is a large change. Look at the number again.</strong>' : $text);
    }

    public static function money(float $taka): string
    {
        return number_format(round($taka));
    }

    /** Form fields cannot have a colon in their name, so they are numbered. @param array<int, mixed> $lines @return array<string, string> */
    protected function keyed(array $lines): array
    {
        $keys = array_column($this->desk()['karats'] ?? [], 'key');

        return collect($lines)->mapWithKeys(fn (mixed $price, int $n): array => [$keys[$n] => (string) $price])->all();
    }

    /** @param array<string, mixed> $data */
    protected function change(string $path, array $data, string $reason, string $subject, string $done): void
    {
        $this->tell($path, $data, $reason, $subject, $done);
        $this->desk = null;
    }
}
