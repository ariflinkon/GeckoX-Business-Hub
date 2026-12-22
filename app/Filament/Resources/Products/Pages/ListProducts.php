<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\HasSpreadsheets;
use App\Models\ProductCategory;
use App\Services\CatalogSync;
use App\Services\StoreApi;
use App\Support\Sheets\Datasets;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class ListProducts extends ListRecords
{
    use HasSpreadsheets;

    private const ICONS = ['cloud' => 'heroicon-o-cloud', 'excel' => 'heroicon-o-table-cells', 'desktop' => 'heroicon-o-computer-desktop', 'mobile' => 'heroicon-o-device-phone-mobile', 'tools' => 'heroicon-o-wrench-screwdriver'];

    protected ?string $subheading = 'Every software product. Open one to manage its customers, packages and settings.';

    protected static string $resource = ProductResource::class;

    /** All, then one tab per category. Online tools only shows while it holds something. */
    public function getTabs(): array
    {
        $counts = ProductResource::getEloquentQuery()->selectRaw('product_category_id, count(*) as n')->groupBy('product_category_id')->pluck('n', 'product_category_id');
        $tabs = ['all' => Tab::make('All')->badge($counts->sum())];
        foreach (ProductCategory::query()->orderBy('sort')->get() as $category) {
            $count = $counts[$category->id] ?? 0;
            if ($count > 0 || $category->slug !== 'tools') {
                $tabs[$category->slug] = Tab::make($category->tr('name', 'en'))->icon(self::ICONS[$category->slug] ?? null)->badge($count)
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('product_category_id', $category->id));
            }
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->spreadsheetActions(),
            Action::make('sync')->label('Sync from license server')->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn () => app(StoreApi::class)->configured())
                ->action(function () {
                    try {
                        $s = app(CatalogSync::class)->run();
                        Notification::make()->title('Products synced')
                            ->body("New: {$s['created']} · updated: {$s['updated']} · new plans: {$s['plans_created']} · hidden: {$s['hidden']}. New items stay hidden until you set a price and turn them on.")
                            ->success()->persistent()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Sync failed')->body($e->getMessage())->danger()->persistent()->send();
                    }
                }),
            CreateAction::make(),
        ];
    }

    protected function sheetDatasets(): array
    {
        return ['main' => new Datasets\Products('saas'), 'plans' => new Datasets\Plans('saas')];
    }
}
