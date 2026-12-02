<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

class GeneralSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationLabel = 'Company & contact';

    protected static ?string $title = 'Company & contact';

    protected static ?int $navigationSort = 1;

    public static function group(): string
    {
        return 'general';
    }

    protected function fields(): array
    {
        return [
            Section::make('Brand')->schema([
                Fields::text('site_name', 'Site name', true),
                Fields::text('tagline', 'Tagline'),
                Grid::make(3)->schema([
                    Fields::image('logo', 'Logo (for light backgrounds)', 'brand'),
                    Fields::image('logo_dark', 'Logo (for dark backgrounds)', 'brand'),
                    Fields::image('favicon', 'Favicon (square)', 'brand'),
                ]),
            ]),
            Section::make('Contact')->schema([
                Grid::make(3)->schema([
                    TextInput::make('email')->email(), TextInput::make('support_email')->email(), TextInput::make('phone'),
                ]),
                Grid::make(2)->schema([
                    TextInput::make('whatsapp')->label('WhatsApp number')->placeholder('8801XXXXXXXXX')->helperText('Shows the floating chat button.'),
                    TextInput::make('messenger')->label('Facebook page username (for Messenger)')->placeholder('geckox'),
                ]),
                Toggle::make('show_chat_button')->label('Show floating WhatsApp / Messenger button'),
                Fields::text('address', 'Office address (as shown)'),
                Grid::make(5)->schema([
                    TextInput::make('street')->label('Street / house')->columnSpan(2),
                    TextInput::make('city')->label('City'),
                    TextInput::make('region')->label('Division'),
                    TextInput::make('postal_code')->label('Post code'),
                ]),
                TextInput::make('map_url')->label('Google Maps link (optional)')->url(),
                Fields::text('office_hours', 'Office hours'),
                Grid::make(5)->schema([
                    Select::make('open_days')->label('Open days (for Google)')->multiple()->native(false)->columnSpan(2)
                        ->options(array_combine($d = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], $d)),
                    TextInput::make('opens')->label('Opens')->placeholder('10:00')->regex('/^\d{2}:\d{2}$/'),
                    TextInput::make('closes')->label('Closes')->placeholder('19:00')->regex('/^\d{2}:\d{2}$/'),
                    Grid::make(2)->schema([
                        TextInput::make('latitude')->numeric(), TextInput::make('longitude')->numeric(),
                    ])->columnSpan(1),
                ]),
                Grid::make(4)->schema([
                    TextInput::make('legal_name')->label('Registered business name'),
                    TextInput::make('trade_license_no')->label('Trade license no.'),
                    TextInput::make('trade_license_authority.en')->label('Issued by · English'),
                    TextInput::make('trade_license_authority.bn')->label('Issued by · বাংলা'),
                ]),
                DatePicker::make('trade_license_valid_until')->label('Trade license valid until')->native(false)
                    ->helperText('Only the business fields are shown publicly (footer, invoices, search engines). Never add NID or personal details.'),
                TextInput::make('company_reg')->label('Other registration line, e.g. BIN / TIN (footer, optional)'),
                TextInput::make('basis_member')->label('BASIS membership no. (footer & invoices, leave empty if none)'),
                Select::make('timezone')->label('Business time zone')->options(fn () => array_combine(timezone_identifiers_list(), timezone_identifiers_list()))
                    ->searchable()->helperText('Used for reminders and SMS quiet hours.'),
            ]),
            Section::make('Social profiles')->schema([
                Repeater::make('socials')->schema([
                    Grid::make(2)->schema([
                        Select::make('network')->options(array_combine($n = ['Facebook', 'Instagram', 'LinkedIn', 'YouTube', 'TikTok', 'X', 'GitHub', 'Behance', 'Dribbble'], $n))->required()->native(false),
                        TextInput::make('url')->url()->required(),
                    ]),
                ])->defaultItems(0)->reorderable(),
            ])->collapsible(),
            Section::make('Top announcement bar & footer')->schema([
                Fields::text('announcement', 'Announcement (leave empty to hide)'),
                TextInput::make('announcement_url')->label('Announcement link'),
                Fields::text('footer_note', 'Footer small print'),
            ])->collapsible(),
        ];
    }
}
