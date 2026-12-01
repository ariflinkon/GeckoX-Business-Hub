<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class SeoSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?string $navigationLabel = 'SEO';

    protected static ?string $title = 'SEO';

    protected static ?int $navigationSort = 7;

    public static function group(): string
    {
        return 'seo';
    }

    protected function fields(): array
    {
        return [
            Section::make()->schema([
                TextInput::make('title_suffix')->label('Title suffix')->helperText('Added after every page title, e.g. " — GeckoX".'),
                Fields::textarea('description', 'Default meta description', false, 2),
                Fields::image('og_image', 'Default share image (1200×630)', 'og'),
                TextInput::make('twitter_handle')->label('X / Twitter handle')->placeholder('@geckox'),
                TextInput::make('google_verification')->label('Google Search Console verification code'),
                TextInput::make('bing_verification')->label('Bing Webmaster verification code'),
                Toggle::make('noindex')->label('Hide the whole site from search engines (use while building)'),
            ]),
            Section::make('Speed')->schema([
                TextInput::make('page_cache_minutes')->label('Keep a ready copy of each page for (minutes)')->numeric()->minValue(0)->maxValue(1440)->default(60)
                    ->helperText('Visitors who are not signed in get the page instantly. Any change you save in the admin refreshes it. 0 = off.'),
            ]),
        ];
    }
}
