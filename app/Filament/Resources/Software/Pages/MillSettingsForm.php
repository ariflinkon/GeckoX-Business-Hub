<?php

namespace App\Filament\Resources\Software\Pages;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/** Settings of Rice Mill Manager. All of it is kept in the tool; an emptied field goes back to what the product started with. */
final class MillSettingsForm
{
    private const FIELDS = ['support_whatsapp', 'support_phone', 'support_text', 'notice', 'vat_rates', 'vat_note', 'contract_note', 'limit_note', 'drive_id'];

    private const KINDS = ['auto' => 'Auto rice mill', 'husking' => 'Husking mill', 'chatal' => 'Chatal', 'toll' => 'Milling for a fee', 'arot' => 'Paddy arot', 'wholesale' => 'Rice wholesaler'];

    private const FEATURES = ['voice' => 'Buying and selling by voice', 'read_aloud' => 'Reading a slip aloud', 'board' => 'Board with the rates of today', 'qr' => 'Public page behind the QR of a bag', 'party_page' => 'Page of a party',
        'halkhata' => 'Halkhata', 'loans' => 'Bank loans', 'vehicles' => 'Own trucks'];

    /** @return list<Component> */
    public static function components(): array
    {
        $lines = fn (string $name, string $label, ?string $help = null, int $rows = 3): Textarea => Textarea::make($name)->label($label)->helperText($help)->rows($rows)->maxLength(3000);

        return [
            Section::make('Support and notice')->columns(2)->schema([
                TextInput::make('support_whatsapp')->label('WhatsApp of the support')->tel()->maxLength(20)->helperText('Shops write to it from the button "How do I do this?". Empty: no number is shown.'),
                TextInput::make('support_phone')->label('Phone of the support')->tel()->maxLength(20)->helperText('Empty: no number is shown.'),
                $lines('support_text', 'Text beside it', 'Such as the hours of the support.', 2),
                $lines('notice', 'Notice to all shops', 'Shown at the top of the app. Empty: none.', 2),
            ]),
            Section::make('Kinds of business')->description('Off: nobody can choose this kind, and its menus go away. What was written stays.')->schema([
                CheckboxList::make('kinds_on')->hiddenLabel()->options(self::KINDS)->columns(2)->required(),
            ]),
            Section::make('Features')->description('Off: it is hidden in every shop. Messages that leave by themselves are on the page Channels.')->schema([
                CheckboxList::make('features_on')->hiddenLabel()->options(self::FEATURES)->columns(2),
            ]),
            Section::make('Notes')->description('Government prices, stock limits, quality scales, bag rules, varieties and papers are on the page Lists. Never write that the government approved the product.')->columns(2)->schema([
                $lines('contract_note', 'Beside a government contract'), $lines('limit_note', 'While the stock limit is not verified'),
                $lines('vat_rates', 'VAT rates to choose from', 'One number on each line. VAT is off until a mill switches it on.'), $lines('vat_note', 'Beside VAT'),
            ]),
            Section::make('Backup to the Google Drive of a mill')->description('OAuth client of Google. Without it the button is not shown to anybody.')->columns(2)->schema([
                TextInput::make('drive_id')->label('Client ID')->maxLength(200),
                TextInput::make('drive_secret')->label('Client secret')->password()->autocomplete('new-password')->maxLength(500)->placeholder(fn (Get $get): ?string => $get('has_drive_secret') ? 'Saved. Leave empty to keep it.' : null),
            ]),
        ];
    }

    /** @param array<string, mixed> $settings as the tool tells them @return array<string, mixed> */
    public static function state(array $settings): array
    {
        $on = fn (array $all, string $off): array => array_values(array_diff(array_keys($all), array_map(trim(...), preg_split('/\R/u', (string) ($settings[$off] ?? '')))));

        return ['drive_secret' => null, 'kinds_on' => $on(self::KINDS, 'kinds_off'), 'features_on' => $on(self::FEATURES, 'features_off')] + $settings;
    }

    /** @param array<string, mixed> $state @return array{array<string, mixed>, array<string, mixed>} what the tool gets, and what the audit log keeps, which is never the secret */
    public static function values(array $state): array
    {
        $settings = ['kinds_off' => implode("\n", array_diff(array_keys(self::KINDS), $state['kinds_on'] ?? [])), 'features_off' => implode("\n", array_diff(array_keys(self::FEATURES), $state['features_on'] ?? []))];
        foreach (self::FIELDS as $field) {
            $settings[$field] = $state[$field] ?? null;
        }

        $secret = trim((string) ($state['drive_secret'] ?? ''));

        return [$settings + ($secret === '' ? [] : ['drive_secret' => $secret]), $settings + ['drive_secret' => $secret === '' ? 'unchanged' : 'changed']];
    }
}
