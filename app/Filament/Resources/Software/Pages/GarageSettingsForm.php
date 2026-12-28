<?php

namespace App\Filament\Resources\Software\Pages;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/** Settings of Garage & Parts Manager. All of it is kept in the tool; an emptied field goes back to what the product started with. */
final class GarageSettingsForm
{
    private const FIELDS = ['support_whatsapp', 'support_text', 'notice', 'vat_rates', 'vat_title', 'vat_note', 'vat_limit', 'price_note', 'oil_note', 'waste_note', 'drive_id'];

    private const KEYS = ['drive_secret'];

    private const KINDS = ['bike' => 'Motorcycle garage', 'car' => 'Car garage', 'parts' => 'Parts shop', 'garage_parts' => 'Garage and parts shop', 'tyre' => 'Tyre and battery', 'wash' => 'Wash and detailing', 'cng' => 'CNG and three-wheeler'];

    /** @return list<Component> */
    public static function components(): array
    {
        $lines = fn (string $name, string $label, ?string $help = null, int $rows = 3): Textarea => Textarea::make($name)->label($label)->helperText($help)->rows($rows)->maxLength(3000);

        return [
            Section::make('Support and notice')->columns(2)->schema([
                TextInput::make('support_whatsapp')->label('WhatsApp of the support')->tel()->maxLength(20)->helperText('Garages write to it from the page Help. Empty: no number is shown.'),
                $lines('support_text', 'Text beside it', 'Such as the hours of the support.', 2),
                $lines('notice', 'Notice to all garages', 'Shown at the top of the app. Empty: none.')->columnSpanFull(),
            ]),
            Section::make('Kinds of business')->description('Off: nobody new can choose this kind. Garages that already use it keep everything.')->schema([
                CheckboxList::make('kinds_on')->hiddenLabel()->options(self::KINDS)->columns(3)->required(),
            ]),
            Section::make('VAT')->description('These change. Check the latest rule before you edit them. Never write that the NBR approved the product.')->columns(2)->schema([
                $lines('vat_rates', 'Rates to choose from', 'One number on each line.', 5), $lines('vat_note', 'Note beside VAT', null, 5),
                TextInput::make('vat_title')->label('Title of the paper')->maxLength(60), $lines('vat_limit', 'What to know about the yearly limit', 'Empty: nothing is shown.', 2),
            ]),
            Section::make('Notes')->schema([
                $lines('price_note', 'Beside sample prices'), $lines('oil_note', 'Under the record of the oil'), $lines('waste_note', 'Old oil and batteries'),
            ]),
            Section::make('Second backup in Google Drive')->description('An OAuth client of the type "Web application" with the scope drive.file. Its return address is the address of the tool followed by /drive/back. Without both, garages do not see it.')->collapsed()->columns(2)->schema([
                TextInput::make('drive_id')->label('Client ID')->maxLength(200),
                TextInput::make('drive_secret')->label('Client secret')->password()->autocomplete('new-password')->maxLength(500)->placeholder(fn (Get $get): string => $get('has_drive_secret') ? 'Kept. Write here only to change it.' : 'None yet'),
            ]),
        ];
    }

    /** @param array<string, mixed> $settings as the tool tells them @return array<string, mixed> */
    public static function state(array $settings): array
    {
        $off = array_map(trim(...), preg_split('/\R/u', (string) ($settings['kinds_off'] ?? '')));

        return ['kinds_on' => array_values(array_diff(array_keys(self::KINDS), $off))] + $settings;
    }

    /** @param array<string, mixed> $state @return array{array<string, mixed>, array<string, mixed>} what the tool gets, and what the audit log keeps */
    public static function values(array $state): array
    {
        $settings = ['kinds_off' => implode("\n", array_diff(array_keys(self::KINDS), $state['kinds_on'] ?? []))];
        foreach (self::FIELDS as $field) {
            $settings[$field] = $state[$field] ?? null;
        }
        $keys = array_filter(array_intersect_key($state, array_flip(self::KEYS)), 'filled');

        return [$settings + $keys, $settings + array_fill_keys(array_keys($keys), 'changed')];
    }
}
