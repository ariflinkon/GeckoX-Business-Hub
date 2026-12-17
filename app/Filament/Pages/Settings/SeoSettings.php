<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class SeoSettings extends SettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Website & Content';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?string $navigationLabel = 'SEO';

    protected static ?string $title = 'SEO';

    protected static ?int $navigationSort = 21;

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
            Section::make('List pages')->description('Search descriptions for Products, Services, Work, Journal and Careers. Other pages have their own SEO fields in Website pages.')->collapsed()->schema([
                Fields::textarea('index_descriptions.products', 'Products', false, 2),
                Fields::textarea('index_descriptions.services', 'Services', false, 2),
                Fields::textarea('index_descriptions.work', 'Work', false, 2),
                Fields::textarea('index_descriptions.blog', 'Journal', false, 2),
                Fields::textarea('index_descriptions.careers', 'Careers', false, 2),
            ]),
            Section::make('Speed')->schema([
                TextInput::make('page_cache_minutes')->label('Keep a ready copy of each page for (minutes)')->numeric()->minValue(0)->maxValue(1440)->default(60)
                    ->helperText('Visitors who are not signed in get the page instantly. Any change you save in the admin refreshes it. 0 = off.'),
            ]),
        ];
    }
}
