<?php

namespace App\Filament\Resources\Software\Pages;

use App\Models\Plan;
use App\Services\ToolAdmin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every price of a tool in one table: package and size down, term across. A package without a price is not on sale. A change counts from the
 * next purchase or renewal; what somebody has paid for stays. The packages themselves are the plans of the product, so the shop needs nothing new.
 */
class PriceTable extends ProjectPage
{
    private const TERMS = [1 => 'A month', 6 => '6 months', 12 => 'A year'];

    protected static ?string $section = 'price-table';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationLabel = 'Prices';

    protected static ?string $title = 'Prices';

    protected string $view = 'filament.pages.software.price-table';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->form->fill($this->plans()->mapWithKeys(fn (Plan $p): array => ["p$p->id" => $p->license_plan === $this->free() ? $p->is_active : ((float) $p->price_bdt > 0 ? (float) $p->price_bdt : null)])->all());
    }

    /** The code of the package that is given away, when the tool has one. */
    protected function free(): ?string
    {
        return config("tools.{$this->code()}.free_plan");
    }

    /** @return Collection<int, Plan> */
    protected function plans(): Collection
    {
        return Plan::where('product_id', $this->getRecord()->id)->where('is_trial', false)->whereIn('license_months', array_keys(self::TERMS))->orderBy('sort')->get();
    }

    public function form(Schema $schema): Schema
    {
        [$free, $priced] = $this->plans()->partition(fn (Plan $p): bool => $p->license_plan === $this->free());

        return $schema->statePath('data')->components([Section::make('In taka')->description('Leave a price empty to take that package off sale. The page asks nothing about dollars or rupees: those are converted, or typed in the package itself.')->schema(
            $priced->groupBy('license_plan')->map(fn (Collection $row): Grid => Grid::make(3)->schema($row->sortBy('license_months')->map(
                fn (Plan $p): TextInput => TextInput::make("p$p->id")->label($p->tr('name', 'en').', '.strtolower(self::TERMS[$p->license_months]))->prefix('৳')->numeric()->minValue(1)->maxValue(10_000_000)
            )->values()->all()))->values()->all(),
        ), ...$free->map(fn (Plan $p): Section => Section::make('Without a price')->schema([
            Toggle::make("p$p->id")->label($p->tr('name', 'en').' is offered')->helperText('Off: nobody can take it. Switch the plan "'.$p->license_plan.'" on in the License Panel too.'),
        ]))->values()->all()]);
    }

    protected function getHeaderActions(): array
    {
        return [self::withReason(Action::make('save')->label('Save prices')->icon('heroicon-o-check'), fn (array $data) => $this->save($data['reason']))];
    }

    public function save(string $reason): void
    {
        $typed = $this->form->getState();
        $changed = [];
        if (($no = $this->mistake($typed)) !== null) {
            Notification::make()->title('Not saved')->body($no)->danger()->persistent()->send();

            return;
        }
        DB::transaction(function () use ($typed, &$changed): void {
            foreach ($this->plans() as $p) {
                if ($p->license_plan === $this->free()) {
                    if ($p->is_active !== (bool) ($typed["p$p->id"] ?? false)) {
                        $p->update(['is_active' => ! $p->is_active]);
                        $changed[$p->license_plan] = [! $p->is_active, $p->is_active];
                    }

                    continue;
                }
                $price = filled($typed["p$p->id"] ?? null) ? round((float) $typed["p$p->id"], 2) : 0.0;
                if ($price !== (float) $p->price_bdt || $p->is_active !== ($price > 0)) {
                    $changed["$p->license_plan, $p->license_months"] = [(float) $p->price_bdt, $price];
                    $p->update(['price_bdt' => $price, 'is_active' => $price > 0]);
                }
            }
        });
        $changed === [] || ToolAdmin::note(auth()->user(), $this->code(), 'prices', $reason, count($changed).' prices', $changed);
        Notification::make()->title($changed === [] ? 'Nothing was different' : count($changed).' prices saved')->success()->send();
        if (($warn = $this->cheap($typed)) !== []) {
            Notification::make()->title('The package with both costs as much as the two alone')->body(implode(' ', $warn).' Nobody saves by taking it.')->warning()->persistent()->send();
        }
    }

    /** @param array<string, mixed> $typed @return array<string, array{both: float, alone: list<float>}> each size and term of a package that holds others */
    private function pairs(array $typed): array
    {
        $price = $this->plans()->mapWithKeys(fn (Plan $p): array => ["$p->license_plan $p->license_months" => filled($typed["p$p->id"] ?? null) ? (float) $typed["p$p->id"] : 0.0]);
        $pairs = [];
        foreach ((array) config("tools.{$this->code()}.combined") as $both => $parts) {
            foreach ($price as $key => $taka) {
                if ($taka > 0 && (str_starts_with($key, "$both-") || str_starts_with($key, "$both "))) {
                    $rest = substr($key, strlen($both));
                    $pairs[$key] = ['both' => $taka, 'alone' => array_values(array_filter(array_map(fn (string $part): float => $price[$part.$rest] ?? 0.0, $parts)))];
                }
            }
        }

        return $pairs;
    }

    /** @param array<string, mixed> $typed */
    private function mistake(array $typed): ?string
    {
        foreach ($this->pairs($typed) as $key => $p) {
            if ($p['alone'] !== [] && $p['both'] <= max($p['alone'])) {
                return 'The package '.str_replace(' ', ', ', $key).' months holds both, so it must cost more than each of the two alone: more than ৳'.number_format(max($p['alone'])).'.';
            }
        }

        return null;
    }

    /** @param array<string, mixed> $typed @return list<string> */
    private function cheap(array $typed): array
    {
        return array_values(array_map(fn (string $key): string => str_replace(' ', ', ', $key).' months.', array_keys(array_filter($this->pairs($typed), fn (array $p): bool => count($p['alone']) > 1 && $p['both'] >= array_sum($p['alone'])))));
    }
}
