<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('view')->label('View page')->icon('heroicon-o-arrow-top-right-on-square')->url(fn () => $this->record->url(), true)->color('gray'), DeleteAction::make()];
    }

    protected function afterSave(): void
    {
        if ($this->record->is_home) {
            Page::whereKeyNot($this->record->id)->update(['is_home' => false]);
        }
    }
}
