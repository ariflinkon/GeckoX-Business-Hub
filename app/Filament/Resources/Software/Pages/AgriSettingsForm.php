<?php

namespace App\Filament\Resources\Software\Pages;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

/** Settings of KrishiGhor. All of it is kept in the tool; an emptied field goes back to what the product started with. */
final class AgriSettingsForm
{
    private const FIELDS = ['support_whatsapp', 'support_phone', 'support_text', 'notice', 'dose_note', 'list_note'];

    private const KINDS = ['dealer' => 'Fertilizer dealer', 'retailer' => 'Card-holding retailer', 'seed' => 'Seed shop', 'pest' => 'Pesticide shop', 'all' => 'All together', 'whole' => 'Wholesale'];

    private const FEATURES = ['voice' => 'Selling by voice', 'ocr' => 'Reading a bill from its picture', 'tokens' => 'Serial numbers on a crowded day', 'board' => 'Board of the shop', 'qr_page' => 'Public page with prices',
        'farmer_page' => 'Page of a farmer', 'crop_pay' => 'Paying with the harvest', 'wholesale' => 'Wholesale', 'link' => 'Dealer and retailer joined by a code'];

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
            Section::make('Notes')->description('Prices, banned names, crops and rules are on the page Lists. Never write that the government approved the product.')->columns(2)->schema([
                $lines('dose_note', 'Where a label gives no dose'), $lines('list_note', 'Beside the list of banned names'),
            ]),
        ];
    }

    /** @param array<string, mixed> $settings as the tool tells them @return array<string, mixed> */
    public static function state(array $settings): array
    {
        $on = fn (array $all, string $off): array => array_values(array_diff(array_keys($all), array_map(trim(...), preg_split('/\R/u', (string) ($settings[$off] ?? '')))));

        return ['kinds_on' => $on(self::KINDS, 'kinds_off'), 'features_on' => $on(self::FEATURES, 'features_off')] + $settings;
    }

    /** @param array<string, mixed> $state @return array{array<string, mixed>, array<string, mixed>} what the tool gets, and what the audit log keeps */
    public static function values(array $state): array
    {
        $settings = ['kinds_off' => implode("\n", array_diff(array_keys(self::KINDS), $state['kinds_on'] ?? [])), 'features_off' => implode("\n", array_diff(array_keys(self::FEATURES), $state['features_on'] ?? []))];
        foreach (self::FIELDS as $field) {
            $settings[$field] = $state[$field] ?? null;
        }

        return [$settings, $settings];
    }
}
