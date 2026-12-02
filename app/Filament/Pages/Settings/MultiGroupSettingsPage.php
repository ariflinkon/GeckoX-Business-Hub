<?php

namespace App\Filament\Pages\Settings;

use App\Models\Setting;
use App\Support\Settings;
use Filament\Notifications\Notification;

/** A settings screen that edits several settings groups at once; its fields are named "<group>.<key>". */
abstract class MultiGroupSettingsPage extends SettingsPage
{
    /** @return list<string> */
    abstract public static function groups(): array;

    public static function group(): string
    {
        return static::groups()[0];
    }

    public function mount(): void
    {
        $settings = app(Settings::class);
        $this->form->fill(collect(static::groups())->mapWithKeys(fn ($g) => [$g => $settings->group($g)])->all());
    }

    public function save(): void
    {
        $state = $this->mutateBeforeSave($this->form->getState());
        $settings = app(Settings::class);
        foreach (static::groups() as $group) {
            // keep keys this screen does not show
            $stored = json_decode((string) Setting::where('key', $group)->value('value'), true) ?: [];
            $settings->setGroup($group, array_replace_recursive($stored, $state[$group] ?? []));
        }
        Notification::make()->title('Saved')->success()->send();
    }
}
