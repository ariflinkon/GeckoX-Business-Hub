<?php

namespace App\Filament\Resources\Software\Pages;

use App\Services\ToolMessages;
use App\Support\Settings as SiteSettings;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

/**
 * Settings of GeckoX Landlord & Rent Manager. The rent rules, the tax figures and the reading assistant are kept in the tool;
 * the message limits are kept here, because the phones that send are this website's.
 */
final class RentSettingsForm
{
    private const LIMITS = ['messages_per_license', 'sms_per_tool', 'whatsapp_per_tool', 'email_per_tool'];

    /** @return list<Component> */
    public static function components(): array
    {
        $number = fn (string $name, string $label, int $min, int $max): TextInput => TextInput::make($name)->label($label)->integer()->minValue($min)->maxValue($max)->required();

        return [
            Section::make('Rent rules by area')->description('The app warns with these and names the source. It never blocks. Add a new row with a later date when a rule changes; do not rewrite the old one.')->schema([
                Repeater::make('rule_sets')->hiddenLabel()->addActionLabel('Add a rule set')->collapsible()->collapsed()->itemLabel(fn (array $state): string => ($state['name_en'] ?? 'New').', from '.($state['from'] ?? '?'))->columns(3)->schema([
                    TextInput::make('area')->label('Area code')->required()->alphaDash()->maxLength(30)->helperText('The same code for every version of one area, such as dhaka-north.'),
                    TextInput::make('name_bn')->label('Name, Bangla')->required()->maxLength(100),
                    TextInput::make('name_en')->label('Name, English')->required()->maxLength(100),
                    DatePicker::make('from')->label('In force from')->format('Y-m-d')->required(),
                    TextInput::make('source_bn')->label('Source, Bangla')->required()->maxLength(200),
                    TextInput::make('source_en')->label('Source, English')->required()->maxLength(200),
                    $number('max_advance_months', 'Most advance, months of rent', 0, 60),
                    $number('raise_after_months', 'Months between raises', 0, 120),
                    $number('raise_month_from', 'Raise allowed from month (1-12)', 1, 12),
                    $number('raise_month_to', 'Raise allowed to month (1-12)', 1, 12),
                    $number('vacate_notice_months', 'Written notice to vacate, months', 0, 24),
                    $number('due_day', 'Rent due by day of the month', 1, 28),
                    Toggle::make('monthly_receipt')->label('A signed receipt each month')->default(true),
                ]),
            ]),
            Section::make('Tax figures')->description('Used in the tax file from the given date on.')->schema([
                Repeater::make('tax_rules')->hiddenLabel()->addActionLabel('Add figures from a new date')->minItems(1)->columns(4)->schema([
                    DatePicker::make('from')->format('Y-m-d')->required(),
                    $number('residential_percent', 'Deduction, homes (%)', 0, 100),
                    $number('commercial_percent', 'Deduction, shops and offices (%)', 0, 100),
                    $number('bank_limit_taka', 'Rent a month above which it goes through a bank (৳)', 0, 100_000_000),
                ]),
            ]),
            Section::make('Messages through GeckoX')->description('SMS and WhatsApp use the same phones and numbers as order and renewal notices.')->columns(4)->schema([
                $number('messages_per_license', 'Per customer per day', 0, 100_000),
                TextInput::make('sms_per_tool')->label('SMS per day, all customers')->integer()->minValue(0)->placeholder((string) ToolMessages::perTool('sms'))->helperText('Empty: half of what the phones may send.'),
                TextInput::make('whatsapp_per_tool')->label('WhatsApp per day, all customers')->integer()->minValue(0)->placeholder((string) ToolMessages::perTool('whatsapp'))->helperText('Empty: half of what the numbers may send.'),
                $number('email_per_tool', 'E-mails per day, all customers', 0, 100_000),
            ]),
            Section::make('Reading assistant')->schema([
                Toggle::make('assist_on')->label('The assistant is on')->helperText('Reads a photo of a khata or a meter, and a spoken receipt. It needs a paid Gemini key in the tool\'s .env file, and a number in "Assistant readings per month" of a package in the License Panel. Customers are told that the picture or voice goes to Google.'),
            ]),
        ];
    }

    /** @param array<string, mixed> $state @return array<string, mixed> what the tool keeps */
    public static function values(array $state): array
    {
        $whole = fn (array $row): array => array_map(fn ($value) => is_string($value) && preg_match('/^-?\d+$/', $value) ? (int) $value : $value, $row);

        return ['rule_sets' => array_map($whole, array_values($state['rule_sets'] ?? [])), 'tax_rules' => array_map($whole, array_values($state['tax_rules'] ?? [])), 'assist_on' => (bool) ($state['assist_on'] ?? false)];
    }

    /** @return array<string, int|null> */
    public static function limits(): array
    {
        return ['messages_per_license' => ToolMessages::perLicense(), 'sms_per_tool' => setting('tools.sms_per_tool'), 'whatsapp_per_tool' => setting('tools.whatsapp_per_tool'), 'email_per_tool' => ToolMessages::perTool('email')];
    }

    /** @param array<string, mixed> $state */
    public static function saveLimits(array $state): void
    {
        $settings = app(SiteSettings::class);
        $settings->setGroup('tools', array_map(fn ($value) => filled($value) ? (int) $value : null, array_intersect_key($state, array_flip(self::LIMITS))) + $settings->group('tools'));
    }
}
