<?php

namespace App\Filament\Resources\Software\Pages;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/** Settings of Mobile Shop Manager. All of it is kept in the tool; an emptied field goes back to what the product started with. */
final class GadgetSettingsForm
{
    private const FIELDS = ['support_whatsapp', 'neir_sms_number', 'neir_sms_text', 'neir_portal', 'neir_guide', 'neir_statuses', 'neir_columns', 'dereg_steps', 'btrc_url', 'btrc_field', 'btrc_map', 'deed_text', 'loan_text', 'lock_text', 'drive_id'];

    private const KEYS = ['btrc_key', 'drive_secret'];

    /** @return list<Component> */
    public static function components(): array
    {
        $key = fn (string $name, string $label): TextInput => TextInput::make($name)->label($label)->password()->autocomplete('new-password')->maxLength(2000)
            ->placeholder(fn (Get $get): string => $get("has_$name") ? 'Kept. Write here only to change it.' : 'None yet');
        $lines = fn (string $name, string $label, string $help, int $rows = 5): Textarea => Textarea::make($name)->label($label)->helperText($help)->rows($rows)->maxLength(6000);

        return [
            Section::make('Support')->schema([
                TextInput::make('support_whatsapp')->label('WhatsApp of the support')->tel()->maxLength(20)->helperText('Shops write to it from the settings of the app. Empty: no number is shown.'),
            ]),
            Section::make('NEIR check')->description('Change this when BTRC changes its rules. Every shop has it at once.')->columns(3)->schema([
                TextInput::make('neir_sms_number')->label('SMS goes to')->regex('/^\+?\d{3,15}$/')->maxLength(16),
                TextInput::make('neir_sms_text')->label('Text of the SMS')->maxLength(160)->regex('/\{imei\}/')->helperText('{imei} becomes the 15 digits.'),
                TextInput::make('neir_portal')->label('Portal')->url()->startsWith(['https://'])->maxLength(300),
                $lines('neir_guide', 'Guide for the shop', 'One step on each line.', 4)->columnSpanFull(),
                $lines('neir_statuses', 'Statuses', 'One on each line: key|good, warn or bad|Bangla|English. The key "unknown" has to stay, and keys that shops use already should not change.')->columnSpanFull(),
                $lines('neir_columns', 'Columns of the BTRC and dealer report', 'One on each line, in the order of the file: key|Name of the column. Keys: no, model, imei1, imei2, tag, neir, neir_on, status, dealer, came_on, sold_on.', 8)->columnSpanFull(),
                $lines('dereg_steps', 'De-registration check list', 'One step on each line. A shop switches the list on in its own settings.')->columnSpanFull(),
            ]),
            Section::make('Connection with BTRC')->description('Shops see it only when there is an address and a key. Until then the SMS and the portal are used.')->collapsed()->columns(2)->schema([
                TextInput::make('btrc_url')->label('Address')->url()->startsWith(['https://'])->maxLength(300)->helperText('{imei} in it becomes the 15 digits.'),
                $key('btrc_key', 'Key'),
                TextInput::make('btrc_field')->label('Field with the status')->maxLength(100)->helperText('Points go deeper, such as data.status.'),
                $lines('btrc_map', 'Their word and our status', 'One on each line: word of BTRC|key of the status above.', 4),
            ]),
            Section::make('Papers')->collapsed()->schema([
                $lines('deed_text', 'Deed of a used phone', 'Can hold {name}, {phone}, {address}, {model}, {imei}, {price} and {shop}.', 10),
                $lines('loan_text', 'Instalment contract', 'Can hold {name}, {phone}, {address}, {shop}, {model}, {imei}, {price}, {down}, {charge}, {total}, {count}, {first}, {last}, {all}, {guarantor} and {guarantor_phone}.', 10),
            ]),
            Section::make('Phone-lock service')->collapsed()->schema([
                Toggle::make('lock_on')->label('Shops may write down a lock service of their own')->helperText('Off: nobody sees anything of it. The product never locks a phone itself.'),
                $lines('lock_text', 'Consent the buyer signs', 'Can hold {service}.', 4),
            ]),
            Section::make('Second backup in Google Drive')->description('An OAuth client of the type "Web application" with the scope drive.file. Its return address is the address of the tool followed by /drive/back. Without both, shops do not see it.')->collapsed()->columns(2)->schema([
                TextInput::make('drive_id')->label('Client ID')->maxLength(200), $key('drive_secret', 'Client secret'),
            ]),
        ];
    }

    /** @param array<string, mixed> $state @return array{array<string, mixed>, array<string, mixed>} what the tool gets, and what the audit log keeps */
    public static function values(array $state): array
    {
        $settings = ['lock_on' => (bool) ($state['lock_on'] ?? false)];
        foreach (self::FIELDS as $field) {
            $settings[$field] = $state[$field] ?? null;
        }
        $keys = array_filter(array_intersect_key($state, array_flip(self::KEYS)), 'filled');

        return [$settings + $keys, $settings + array_fill_keys(array_keys($keys), 'changed')];
    }
}
