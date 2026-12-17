<?php

namespace App\Filament\Pages\Settings;

use App\Models\Setting;
use App\Support\Settings;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use UnitEnum;

/** Base for the settings screens. Each screen edits one JSON group in the settings table. */
abstract class SettingsPage extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'System Settings';

    public ?array $data = [];

    abstract public static function group(): string;

    abstract protected function fields(): array;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->form->fill(app(Settings::class)->group(static::group()));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->fields())->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make($this->formActions())->key('form-actions')]),
        ]);
    }

    protected function formActions(): array
    {
        return [Action::make('save')->label('Save changes')->submit('save')->keyBindings(['mod+s'])];
    }

    protected function mutateBeforeSave(array $data): array
    {
        return $data;
    }

    public function save(): void
    {
        $data = $this->mutateBeforeSave($this->form->getState());
        // keep keys this screen does not show (e.g. values set elsewhere)
        $stored = Setting::where('key', static::group())->value('value');
        $merged = array_replace(json_decode((string) $stored, true) ?: [], $data);
        app(Settings::class)->setGroup(static::group(), $merged);
        Notification::make()->title('Saved')->success()->send();
    }
}
