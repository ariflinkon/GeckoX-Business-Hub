<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

class RecoverySettings extends SettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?string $navigationParentItem = 'Product orders';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static ?string $navigationLabel = 'Cart recovery';

    protected static ?string $title = 'Cart recovery (unfinished checkouts)';

    protected static ?int $navigationSort = 8;

    public static function group(): string
    {
        return 'recovery';
    }

    protected function fields(): array
    {
        return [
            Section::make()->description('When someone types an e-mail or phone on the order form and leaves without paying, these reminders go out in order. Paying, or pressing "stop" in a reminder, ends them. SMS use your own phones and skip anyone who replied STOP.')->schema([
                Grid::make(2)->schema([
                    Toggle::make('enabled')->label('Send reminders'),
                    TextInput::make('lost_after_days')->label('Give up after (days)')->numeric()->minValue(1)->maxValue(60),
                ]),
            ]),
            Repeater::make('steps')->label('Reminder steps')->schema([
                Grid::make(5)->schema([
                    TextInput::make('after_minutes')->label('Send after (minutes without activity)')->numeric()->minValue(15)->required()
                        ->helperText('60 = 1 hour · 1440 = 1 day · 4320 = 3 days'),
                    Toggle::make('email')->label('E-mail')->inline(false),
                    Toggle::make('sms')->label('SMS')->inline(false),
                    Toggle::make('whatsapp')->label('WhatsApp')->inline(false)->helperText('Uses the SMS text.'),
                    TextInput::make('coupon')->label('Coupon (optional)')->helperText('Applied automatically when they open the link. Create it in Coupons.'),
                ]),
                Fields::text('subject', 'E-mail subject'),
                Fields::textarea('text', 'E-mail text', false, 4),
                Fields::text('sms_text', 'SMS / WhatsApp text'),
            ])->itemLabel(fn (array $state) => isset($state['after_minutes']) ? 'After '.self::human((int) $state['after_minutes']) : null)
                ->collapsible()->reorderable()->maxItems(5)->defaultItems(0)
                ->helperText('Placeholders: {name} {product} {plan} {amount} {link} {coupon}. The e-mail adds the order summary, a "Complete my order" button and a stop link.'),
        ];
    }

    protected static function human(int $m): string
    {
        return $m >= 1440 ? round($m / 1440, 1).' day(s)' : ($m >= 60 ? round($m / 60, 1).' hour(s)' : $m.' minutes');
    }
}
