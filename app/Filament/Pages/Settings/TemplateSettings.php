<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use App\Support\Settings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;

/**
 * Outreach → Templates: the automatic messages customers get, with a tab per channel (WhatsApp, SMS, e-mail) and
 * the same two moments in each: after payment, and before a license ends. The texts stay in their own settings groups
 * (sms.templates…, license.renew_…).
 */
class TemplateSettings extends MultiGroupSettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Outreach';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Templates';

    protected static ?string $title = 'Message templates';

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'outreach-templates';

    public const TEMPLATES = ['order_paid', 'license_expiring'];

    public static function groups(): array
    {
        return ['sms', 'license'];
    }

    /** Each channel has its own on/off switch; "enabled" is kept for the sender as "on for any channel". */
    public function mount(): void
    {
        parent::mount();
        foreach (self::TEMPLATES as $t) {
            $on = (bool) data_get($this->data, "sms.templates.$t.enabled");
            data_set($this->data, "sms.templates.$t.sms", $on && (bool) (data_get($this->data, "sms.templates.$t.sms") ?? true));
            data_set($this->data, "sms.templates.$t.whatsapp", $on && (bool) data_get($this->data, "sms.templates.$t.whatsapp"));
        }
    }

    protected function mutateBeforeSave(array $data): array
    {
        foreach (self::TEMPLATES as $t) {
            $data['sms']['templates'][$t]['enabled'] = ! empty($data['sms']['templates'][$t]['sms']) || ! empty($data['sms']['templates'][$t]['whatsapp']);
        }

        return $data;
    }

    protected function fields(): array
    {
        $paid = 'Placeholders: {name} {order} {amount} {product} {portal}';
        $ending = 'Placeholders: {name} {product} {date} {link}';

        return [
            Tabs::make('channels')->persistTabInQueryString('channel')->columnSpanFull()->tabs([
                Tab::make('WhatsApp')->id('whatsapp')->icon('heroicon-o-chat-bubble-left-right')->schema([
                    Section::make('After payment')->description($paid)->schema([
                        Toggle::make('sms.templates.order_paid.whatsapp')->label('Send it by WhatsApp'),
                        Fields::textarea('sms.templates.order_paid.whatsapp_text', 'Message (empty = same as the SMS)', false, 3),
                    ]),
                    Section::make('Before a license ends')->description($ending.'. Sent on the same days as the SMS reminder.')->schema([
                        Toggle::make('sms.templates.license_expiring.whatsapp')->label('Send it by WhatsApp'),
                        Fields::textarea('sms.templates.license_expiring.whatsapp_text', 'Message (empty = same as the SMS)', false, 3),
                    ]),
                ]),
                Tab::make('SMS')->id('sms')->icon('heroicon-o-chat-bubble-left')->schema([
                    Section::make('After payment')->description($paid)->schema([
                        Toggle::make('sms.templates.order_paid.sms')->label('Send it by SMS'),
                        Fields::textarea('sms.templates.order_paid.text', 'Message', false, 2),
                    ]),
                    Section::make('Before a license ends')->description($ending)->schema([
                        Grid::make(2)->schema([
                            Toggle::make('sms.templates.license_expiring.sms')->label('Send it by SMS')->inline(false),
                            TextInput::make('sms.reminder_days')->label('Days before the end (SMS and WhatsApp)')->placeholder('7,1'),
                        ]),
                        Fields::textarea('sms.templates.license_expiring.text', 'Message', false, 2),
                    ]),
                ]),
                Tab::make('E-mail')->id('email')->icon('heroicon-o-envelope')->schema([
                    Section::make('After payment')->schema([
                        Text::make('The order e-mail with the license details always goes out after payment, in the customer\'s language.'),
                    ]),
                    Section::make('Before a license ends')->description('Placeholders: {name} {product} {license} {date}. Sent with the renewal prices and a "Renew now" button.')->schema([
                        Grid::make(2)->schema([
                            Toggle::make('license.renew_email')->label('Send it by e-mail')->inline(false),
                            TextInput::make('license.renew_days')->label('Days before the end')->placeholder('14,3'),
                        ]),
                        Fields::text('license.renew_subject', 'Subject'),
                        Fields::textarea('license.renew_text', 'Message', false, 4),
                    ]),
                ]),
            ]),
            Text::make('Cart reminders are written in Sales & Orders → Product orders → Cart recovery. Campaign and automation messages are written in each campaign.'),
        ];
    }
}
