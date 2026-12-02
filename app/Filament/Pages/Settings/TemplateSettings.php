<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use App\Models\Setting;
use App\Support\Settings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

/**
 * Outreach Hub → Templates: the automatic messages customers get by SMS, WhatsApp and e-mail, in one place.
 * The texts stay in their own settings groups (sms.templates…, license.renew_…), so nothing else changes.
 */
class TemplateSettings extends SettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Outreach Hub';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Templates';

    protected static ?string $title = 'Message templates';

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'outreach-templates';

    /** The groups this screen edits. */
    public const GROUPS = ['sms', 'license'];

    public static function group(): string
    {
        return 'sms';
    }

    public function mount(): void
    {
        $settings = app(Settings::class);
        $this->form->fill(collect(self::GROUPS)->mapWithKeys(fn ($g) => [$g => $settings->group($g)])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->fields())->statePath('data');
    }

    protected function fields(): array
    {
        return [
            Section::make('After payment')->description('Placeholders: {name} {order} {amount} {product} {portal}')->schema([
                Grid::make(3)->schema([
                    Toggle::make('sms.templates.order_paid.enabled')->label('Send it'),
                    Toggle::make('sms.templates.order_paid.sms')->label('by SMS')->default(true),
                    Toggle::make('sms.templates.order_paid.whatsapp')->label('by WhatsApp'),
                ]),
                Fields::textarea('sms.templates.order_paid.text', 'Message', false, 2),
            ]),
            Section::make('Before a license ends: SMS and WhatsApp')->description('Placeholders: {name} {product} {date} {link}')->schema([
                Grid::make(4)->schema([
                    Toggle::make('sms.templates.license_expiring.enabled')->label('Send it')->inline(false),
                    Toggle::make('sms.templates.license_expiring.sms')->label('by SMS')->default(true)->inline(false),
                    Toggle::make('sms.templates.license_expiring.whatsapp')->label('by WhatsApp')->inline(false),
                    TextInput::make('sms.reminder_days')->label('Days before the end')->placeholder('7,1'),
                ]),
                Fields::textarea('sms.templates.license_expiring.text', 'Message', false, 2),
            ]),
            Section::make('Before a license ends: e-mail')->description('Sent with the renewal prices and a "Renew now" button.')->schema([
                Grid::make(2)->schema([
                    Toggle::make('license.renew_email')->label('Send renewal e-mails')->inline(false),
                    TextInput::make('license.renew_days')->label('Days before the end')->placeholder('14,3'),
                ]),
                Fields::text('license.renew_subject', 'Subject'),
                Fields::textarea('license.renew_text', 'Message', false, 4),
                Text::make('Placeholders: {name}, {product}, {license}, {date}.'),
            ]),
            Text::make('Cart reminders are written in Sales → Product orders → Cart recovery. Campaign and automation messages are written in each campaign.'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $settings = app(Settings::class);
        foreach (self::GROUPS as $group) {
            $stored = json_decode((string) Setting::where('key', $group)->value('value'), true) ?: [];
            $settings->setGroup($group, array_replace_recursive($stored, $state[$group] ?? []));
        }
        Notification::make()->title('Saved')->success()->send();
    }
}
