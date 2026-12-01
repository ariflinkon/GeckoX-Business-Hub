<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Services\CatalogSync;
use App\Services\StoreApi;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Throwable;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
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
}
