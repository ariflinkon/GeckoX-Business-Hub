<?php

namespace App\Filament\Resources\CloudProjects\Pages;

use App\Filament\Resources\CloudProjects\CloudProjectResource;
use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListProjects extends ListRecords
{
    protected static string $resource = CloudProjectResource::class;

    protected ?string $subheading = 'Every product that runs in the cloud. Open one to manage its customers, packages and settings.';

    protected function getHeaderActions(): array
    {
        return [Action::make('add')->label('Add a project')->icon('heroicon-o-plus')->url(fn () => ProductResource::getUrl('create'))];
    }
}
