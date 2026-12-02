<?php

namespace App\Filament\Pages\Settings;

use App\Support\TrackEvents;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;

class TrackingSettings extends SettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Ads & tracking';

    protected static ?string $navigationParentItem = 'Ad Campaigns';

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
            Section::make('Events')->description('Each event goes to every connected platform under that platform\'s own name (Meta Purchase = TikTok CompletePayment = GA4 purchase) with value, currency, content IDs and item details. Purchase, trial, subscription, sign-up, checkout and lead events are also sent from the server with the same event ID, so each one is counted once.')->collapsible()->schema([
                CheckboxList::make('events')->hiddenLabel()->options(TrackEvents::options())->columns(2)->bulkToggleable()
                    ->default(array_keys(TrackEvents::MAP))
                    ->afterStateHydrated(fn ($component, $state) => $component->state(is_array($state) ? $state : array_keys(TrackEvents::MAP))),
            ]),
            Section::make('Meta (Facebook & Instagram)')->description('With an access token, the server-side events also go through the Conversions API with the same event ID, so they are counted once. Every server-side call is listed in Ads & tracking → Ad Campaigns → Conversion log.')->schema([
                Grid::make(3)->schema([
                    TextInput::make('meta_pixel_id')->label('Pixel / Dataset ID'),
                    TextInput::make('meta_capi_token')->label('Conversions API access token')->password()->revealable(),
                    TextInput::make('meta_test_event_code')->label('Test event code (only while testing)'),
                ]),
            ]),
            Section::make('Google')->description('With an API secret, purchases, trials, subscriptions and refunds are also sent from the server (Measurement Protocol) with the order number as transaction ID, so ad blockers and closed tabs no longer lose sales. GA4 counts each purchase once.')->schema([
                Grid::make(4)->schema([
                    TextInput::make('ga4_id')->label('GA4 Measurement ID')->placeholder('G-XXXXXXX'),
                    TextInput::make('ga4_api_secret')->label('Measurement Protocol API secret')->password()->revealable()
                        ->helperText('GA4 → Admin → Data streams → your site → Measurement Protocol API secrets.'),
                    TextInput::make('gtm_id')->label('Tag Manager container')->placeholder('GTM-XXXXXX'),
                    TextInput::make('google_ads_id')->label('Google Ads ID')->placeholder('AW-XXXXXXXXX'),
                ]),
                Grid::make(2)->schema([
                    TextInput::make('google_ads_purchase_label')->label('Purchase conversion label')->placeholder('AbC-D_efG12hIjK3lm')
                        ->helperText('Counts a sale when a customer pays online (EPS) and comes back to the site, with the amount and order number. Manual payments you approve later are not counted here.'),
                    TextInput::make('google_ads_lead_label')->label('Lead conversion label')->placeholder('XyZ9_aBcDeF8gHiJ')
                        ->helperText('Counts a lead when someone sends a contact, enquiry or quotation form on the site.'),
                ]),
                Text::make('Where to find the labels: Google Ads → Goals → Conversions → New conversion action → Website. Make one action for "Purchase" and one for "Submit lead form", '
                    .'choose "Set up the tag yourself" (or "Use Google tag"), and look at the event snippet: send_to: \'AW-123456789/AbC-D_efG12hIjK3lm\'. '
                    .'The part before the slash goes in "Google Ads ID", the part after the slash is the label. Leave both labels empty if you do not run Google Ads.'),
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
