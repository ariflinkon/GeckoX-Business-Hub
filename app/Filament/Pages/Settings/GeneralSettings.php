<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use BackedEnum;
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
                Fields::text('address', 'Office address'),
                Fields::text('office_hours', 'Office hours'),
                TextInput::make('company_reg')->label('Trade license / BIN / registration line (footer)'),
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
