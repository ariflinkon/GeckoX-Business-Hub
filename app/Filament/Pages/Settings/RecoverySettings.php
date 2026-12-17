<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Resources\CheckoutCarts\CheckoutCartResource;
use App\Filament\Support\Fields;
use App\Models\MessageTemplate;
use App\Services\Templates\TemplateCatalog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Outreach → Cart recovery → Reminder steps: when and on which channels unfinished checkouts are reminded, each
 * channel with its template from Outreach → Templates (an own text in the step wins over the template's).
 * Opened from the Cart recovery list, so the sidebar keeps a single "Cart recovery" item.
 */
class RecoverySettings extends SettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Outreach';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static ?string $navigationLabel = 'Reminder steps';

    protected static ?string $title = 'Cart recovery: reminder steps';

    protected static ?string $slug = 'cart-recovery-steps';

    public static function group(): string
    {
        return 'recovery';
    }

    public function getBreadcrumbs(): array
    {
        return [CheckoutCartResource::getUrl() => 'Cart recovery', 'Reminder steps'];
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('carts')->label('Unfinished checkouts')->icon('heroicon-o-shopping-cart')->color('gray')->url(CheckoutCartResource::getUrl())];
    }

    protected static function templates(string $channel): array
    {
        return MessageTemplate::options($channel, $channel === 'email' ? [TemplateCatalog::CART, TemplateCatalog::FUNNEL, TemplateCatalog::CUSTOM] : null);
    }

    protected function fields(): array
    {
        $template = fn (string $channel, string $label) => Select::make($channel.'_template')->label($label.' template')->searchable()
            ->options(fn () => static::templates($channel))->placeholder('Cart reminder for this step')
            ->visible(fn (Get $get) => (bool) $get($channel));

        return [
            Section::make()->description('When someone types an e-mail or phone on the order form and leaves without paying, these reminders go out in order. Paying, or pressing "stop" in a reminder, ends them. Texts use your own phones and WhatsApp numbers and skip anyone who replied STOP.')->schema([
                Grid::make(2)->schema([
                    Toggle::make('enabled')->label('Send reminders'),
                    TextInput::make('lost_after_days')->label('Give up after (days)')->numeric()->minValue(1)->maxValue(60),
                ]),
            ]),
            Repeater::make('steps')->label('Reminder steps')->schema([
                Grid::make(5)->schema([
                    TextInput::make('after_minutes')->label('Send after (minutes without activity)')->numeric()->minValue(15)->required()
                        ->helperText('60 = 1 hour · 1440 = 1 day · 4320 = 3 days'),
                    Toggle::make('email')->label('E-mail')->inline(false)->live(),
                    Toggle::make('sms')->label('SMS')->inline(false)->live(),
                    Toggle::make('whatsapp')->label('WhatsApp')->inline(false)->live(),
                    TextInput::make('coupon')->label('Coupon (optional)')->helperText('Applied automatically when they open the link. Create it in Outreach → Coupons.'),
                ]),
                Grid::make(3)->schema([
                    $template('email', 'E-mail'),
                    $template('sms', 'SMS'),
                    $template('whatsapp', 'WhatsApp'),
                ]),
                Fields::text('subject', 'E-mail subject'),
                Fields::textarea('text', 'E-mail text (goes inside the design)', false, 4),
                Fields::text('sms_text', 'Own SMS / WhatsApp text (optional: empty = the template\'s text)'),
            ])->itemLabel(fn (array $state) => isset($state['after_minutes']) ? 'After '.self::human((int) $state['after_minutes']) : null)
                ->collapsible()->reorderable()->maxItems(5)->defaultItems(0)
                ->helperText('Placeholders: {name} {product} {plan} {amount} {link} {coupon}. Templates are written in Outreach → Templates. The e-mail adds the order summary, a "Complete my order" button and a stop link.'),
        ];
    }

    protected static function human(int $m): string
    {
        return $m >= 1440 ? round($m / 1440, 1).' day(s)' : ($m >= 60 ? round($m / 60, 1).' hour(s)' : $m.' minutes');
    }
}
