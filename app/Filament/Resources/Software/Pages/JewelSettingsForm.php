<?php

namespace App\Filament\Resources\Software\Pages;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/** Settings of GeckoX Jewellery Shop Manager. All of them are kept in the tool. The rules of the trade have a page of their own (GoldRules). */
final class JewelSettingsForm
{
    private const LOCKS = ['pawn_ledger' => 'Pledge ledger (F-120)', 'saving_scheme' => 'Gold saving scheme (F-121)'];

    /** @return list<Component> */
    public static function components(): array
    {
        return [
            Section::make('Messages through GeckoX')->description('SMS and WhatsApp use the same phones and numbers as order and renewal notices. The limits for all tools together are in the settings of Landlord & Rent Manager.')->columns(3)->schema([
                Toggle::make('messages_on')->label('Shops may send through GeckoX')->helperText('Off: shops send from their own phone, which always works.'),
                TextInput::make('message_limits.company_day')->label('Per shop per day')->integer()->minValue(0)->maxValue(100_000)->required(),
                TextInput::make('message_limits.person_day')->label('Per phone number per day')->integer()->minValue(0)->maxValue(50)->required(),
            ]),
            Section::make('Assistant')->schema([
                Toggle::make('assist_on')->label('The assistant is on')->helperText('Reads a photo of an old khata, and answers a spoken question. It needs a paid Gemini key in the tool\'s .env file, and a number in "Assistant readings per month" of a package in the License Panel. Users are told that the picture or voice goes to Google.'),
            ]),
            Section::make('Legal lock')->description('Press reports of 2025 and 2026 say that district offices give no licence for lending on gold, and taking monthly deposits raises a legal question too. Keep both closed until a lawyer has given a written opinion. An open lock alone shows nothing: the package and the shop must allow it as well.')->collapsed()->schema(
                array_map(fn (string $part, string $name): Section => Section::make($name)->compact()->columns(3)->schema([
                    Toggle::make("legal.$part.open")->label('Open')->live(),
                    TextInput::make("legal.$part.lawyer")->label('Name of the lawyer')->maxLength(200)->required(fn (Get $get): bool => (bool) $get("legal.$part.open")),
                    DatePicker::make("legal.$part.dated")->label('Date of the written opinion')->format('Y-m-d')->maxDate(now())->required(fn (Get $get): bool => (bool) $get("legal.$part.open")),
                ]), array_keys(self::LOCKS), self::LOCKS)),
        ];
    }

    /** @param array<string, mixed> $state @return array<string, mixed> what the tool keeps */
    public static function values(array $state): array
    {
        return [
            'messages_on' => (bool) ($state['messages_on'] ?? false), 'assist_on' => (bool) ($state['assist_on'] ?? false), 'message_limits' => array_map(intval(...), $state['message_limits']),
            'legal' => array_map(fn (array $lock): array => ['open' => (bool) ($lock['open'] ?? false), 'lawyer' => $lock['lawyer'] ?? null, 'dated' => $lock['dated'] ?? null], array_intersect_key($state['legal'], self::LOCKS)),
        ];
    }
}
