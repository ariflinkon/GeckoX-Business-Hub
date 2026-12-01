<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use App\Services\EpsGateway;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Throwable;

class PaymentSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Payments';

    protected static ?string $title = 'Payments';

    protected static ?int $navigationSort = 5;

    public static function group(): string
    {
        return 'payment';
    }

    protected function fields(): array
    {
        return [
            Section::make('EPS payment gateway')->description('Card, bKash, Nagad, Rocket and bank payments through EPS. Get these from the EPS merchant panel. Test in sandbox first.')->schema([
                Grid::make(2)->schema([Toggle::make('eps_enabled')->label('Accept payments with EPS'), Toggle::make('eps_sandbox')->label('Sandbox (test) mode')]),
                Grid::make(3)->schema([
                    TextInput::make('eps_merchant_id')->label('Merchant ID'),
                    TextInput::make('eps_store_id')->label('Store ID'),
                    TextInput::make('eps_username')->label('Username'),
                ]),
                Grid::make(2)->schema([
                    TextInput::make('eps_password')->label('Password')->password()->revealable(),
                    TextInput::make('eps_hash_key')->label('Hash key')->password()->revealable(),
                ]),
                Grid::make(2)->schema([
                    TextInput::make('eps_sandbox_url')->label('Sandbox API URL'),
                    TextInput::make('eps_live_url')->label('Live API URL'),
                ]),
                Grid::make(2)->schema([
                    Toggle::make('footer_badge')->label('Show the EPS payment-methods banner in the footer')->helperText('EPS asks merchants to show it while EPS is on.'),
                    Select::make('footer_badge_style')->label('Banner style')->options(['dark' => 'Dark', 'light' => 'Light'])->native(false),
                ]),
            ]),
            Section::make('Manual payment (bKash / Nagad / bank)')->description('Customers send money and enter the transaction ID. You confirm it in Orders → "Mark paid", which issues the license.')->schema([
                Toggle::make('manual_enabled')->label('Offer manual payment'),
                Repeater::make('manual_methods')->label('Accounts')->schema([
                    Grid::make(3)->schema([
                        TextInput::make('name')->required()->placeholder('bKash'),
                        TextInput::make('number')->required(),
                        TextInput::make('account_type')->placeholder('Merchant / Personal / Bank'),
                    ]),
                    Fields::text('instructions', 'Instructions'),
                ])->defaultItems(0)->collapsible(),
            ]),
            Section::make('Quotations')->description('Starting values for every new quotation (Sales → Quotations). You can change them on each quotation.')->schema([
                Grid::make(3)->schema([
                    TextInput::make('quote_valid_days')->label('Valid for (days)')->numeric()->minValue(1)->maxValue(365),
                    TextInput::make('quote_deposit')->label('Advance to start (%)')->numeric()->minValue(0)->maxValue(100)->helperText('0 = full payment up front.'),
                    TextInput::make('quote_vat')->label('VAT (%)')->numeric()->minValue(0)->maxValue(50)->helperText('0 if you do not charge VAT.'),
                ]),
                Fields::textarea('quote_terms', 'Terms', false, 6),
            ]),
            Section::make('Currency')->schema([
                Toggle::make('usd_enabled')->label('Show prices in US dollars to visitors outside Bangladesh')
                    ->helperText('Visitors in Bangladesh always see Taka. The country comes from the visitor\'s internet address; anyone can switch with the ৳ / $ buttons. Checkout charges in Taka through EPS, which accepts international cards.'),
                \Filament\Schemas\Components\Grid::make(2)->schema([
                    \Filament\Forms\Components\TextInput::make('usd_rate')->label('Exchange rate (৳ for $1)')->numeric()->minValue(0)->step('0.01')->prefix('৳')
                        ->helperText('Used for plans without their own $ price. A plan\'s own $ price always wins. 0 = those plans show in Taka.'),
                    \Filament\Forms\Components\Select::make('usd_round')->label('Round converted prices')->options(['whole' => 'Up to whole dollars ($39)', '99' => 'To .99 ($38.99)'])->native(false),
                ]),
            ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testEps')->label('Test EPS login')->icon('heroicon-o-signal')->color('gray')
                ->action(function () {
                    try {
                        app(EpsGateway::class)->token();
                        Notification::make()->title('EPS accepted the credentials')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('EPS test failed')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
