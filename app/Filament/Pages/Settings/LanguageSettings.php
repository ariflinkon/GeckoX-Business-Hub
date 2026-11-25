<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class LanguageSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-language';

    protected static ?string $navigationLabel = 'Language & location';

    protected static ?string $title = 'Language & location';

    protected static ?int $navigationSort = 3;

    public static function group(): string
    {
        return 'locale';
    }

    protected function fields(): array
    {
        return [
            Section::make('Which language visitors see first')->description('Visitors can always switch with the EN / বাং button; their choice is remembered.')->schema([
                Select::make('default')->label('Default language')->options(['en' => 'English', 'bn' => 'বাংলা'])->required()->native(false),
                Toggle::make('geo_detect')->label('Pick the language from the visitor’s country'),
                KeyValue::make('country_locales')->label('Country → language')->keyLabel('Country code (ISO, e.g. BD)')->valueLabel('Language (en / bn)')
                    ->helperText('Default: BD → bn. Everyone else gets the default language.'),
                TextInput::make('geo_provider')->label('IP lookup URL')->helperText('{ip} is replaced. Used only when Cloudflare does not send the country. Default: ipwho.is (free).'),
                Toggle::make('bangla_digits')->label('Show Bangla digits (১২৩) on the Bangla site'),
            ]),
        ];
    }
}
