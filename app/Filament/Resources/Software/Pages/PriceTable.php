<?php

namespace App\Filament\Resources\Software\Pages;

use App\Models\Plan;
use App\Services\ToolAdmin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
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
        $this->form->fill($this->plans()->mapWithKeys(fn (Plan $p): array => ["p$p->id" => (float) $p->price_bdt > 0 ? (float) $p->price_bdt : null])->all());
    }

    /** @return Collection<int, Plan> */
    protected function plans(): Collection
    {
        return Plan::where('product_id', $this->getRecord()->id)->where('is_trial', false)->whereIn('license_months', array_keys(self::TERMS))->orderBy('sort')->get();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([Section::make('In taka')->description('Leave a price empty to take that package off sale. The page asks nothing about dollars or rupees: those are converted, or typed in the package itself.')->schema(
            $this->plans()->groupBy('license_plan')->map(fn (Collection $row): Grid => Grid::make(3)->schema($row->sortBy('license_months')->map(
                fn (Plan $p): TextInput => TextInput::make("p$p->id")->label($p->tr('name', 'en').', '.strtolower(self::TERMS[$p->license_months]))->prefix('৳')->numeric()->minValue(1)->maxValue(10_000_000)
            )->values()->all()))->values()->all(),
        )]);
    }

    protected function getHeaderActions(): array
    {
        return [self::withReason(Action::make('save')->label('Save prices')->icon('heroicon-o-check'), fn (array $data) => $this->save($data['reason']))];
    }

    public function save(string $reason): void
    {
        $typed = $this->form->getState();
        $changed = [];
        DB::transaction(function () use ($typed, &$changed): void {
            foreach ($this->plans() as $p) {
                $price = filled($typed["p$p->id"] ?? null) ? round((float) $typed["p$p->id"], 2) : 0.0;
                if ($price !== (float) $p->price_bdt || $p->is_active !== ($price > 0)) {
                    $changed["$p->license_plan, $p->license_months"] = [(float) $p->price_bdt, $price];
                    $p->update(['price_bdt' => $price, 'is_active' => $price > 0]);
                }
            }
        });
        $changed === [] || ToolAdmin::note(auth()->user(), $this->code(), 'prices', $reason, count($changed).' prices', $changed);
        Notification::make()->title($changed === [] ? 'Nothing was different' : count($changed).' prices saved')->success()->send();
    }
}
