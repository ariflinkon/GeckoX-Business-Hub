<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

class TrackingSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cursor-arrow-rays';

    protected static ?string $navigationLabel = 'Pixels & tracking';

    protected static ?string $title = 'Pixels & tracking';

    protected static ?int $navigationSort = 4;

    public static function group(): string
    {
        return 'tracking';
    }

    protected function fields(): array
    {
        return [
            Section::make('Meta (Facebook & Instagram)')->description('PageView, ViewContent, InitiateCheckout, Lead and Purchase fire automatically. With an access token, Lead and Purchase are also sent server-side (Conversions API) with the same event ID, so they are counted once.')->schema([
                Grid::make(3)->schema([
                    TextInput::make('meta_pixel_id')->label('Pixel / Dataset ID'),
                    TextInput::make('meta_capi_token')->label('Conversions API access token')->password()->revealable(),
                    TextInput::make('meta_test_event_code')->label('Test event code (only while testing)'),
                ]),
            ]),
            Section::make('Google')->schema([
                Grid::make(3)->schema([
                    TextInput::make('ga4_id')->label('GA4 Measurement ID')->placeholder('G-XXXXXXX'),
                    TextInput::make('gtm_id')->label('Tag Manager container')->placeholder('GTM-XXXXXX'),
                    TextInput::make('google_ads_id')->label('Google Ads ID')->placeholder('AW-XXXXXXXXX'),
                ]),
                Grid::make(2)->schema([
                    TextInput::make('google_ads_purchase_label')->label('Purchase conversion label'),
                    TextInput::make('google_ads_lead_label')->label('Lead conversion label'),
                ]),
            ]),
            Section::make('TikTok')->schema([
                Grid::make(2)->schema([
                    TextInput::make('tiktok_pixel_id')->label('Pixel ID'),
                    TextInput::make('tiktok_events_token')->label('Events API access token')->password()->revealable(),
                ]),
            ]),
            Section::make('Custom code')->collapsed()->schema([
                TextInput::make('delay_ms')->label('Load ad & analytics scripts after (milliseconds)')->numeric()->minValue(0)->maxValue(15000)->default(3500)
                    ->helperText('They load on the visitor\'s first scroll or tap, or after this time. Keeps pages fast; events are not lost. 0 = load right away.'),
                Textarea::make('head_code')->label('Code before </head> (every page)')->rows(5)->helperText('E.g. Microsoft Clarity, Hotjar, LinkedIn Insight.'),
                Textarea::make('body_code')->label('Code after <body> (every page)')->rows(4),
            ]),
        ];
    }
}
