<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use App\Services\EpsGateway;
use App\Services\UsdRate;
use App\Support\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon;
use Throwable;

class PaymentSettings extends SettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Payments';

    protected static ?string $title = 'Payments';

    protected static ?int $navigationSort = 90;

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
            Section::make('Quotations')->description('Starting values for every new quotation (Sales & Orders → Service orders → Quotations). You can change them on each quotation.')->schema([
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
                Toggle::make('usd_auto')->label('Update the exchange rate automatically every morning')->live()
                    ->helperText(fn () => static::rateStatus()),
                Grid::make(2)->schema([
                    TextInput::make('usd_rate')->label('Exchange rate (৳ for $1)')->numeric()->minValue(0)->step('0.01')->prefix('৳')
                        ->disabled(fn (Get $get) => (bool) $get('usd_auto'))
                        ->helperText(fn (Get $get) => $get('usd_auto') ? 'Set from the market each morning (plus the adjustment). Turn automatic off to type your own.'
                            : 'Used for plans without their own $ price. A plan\'s own $ price always wins. 0 = those plans show in Taka.'),
                    TextInput::make('usd_rate_adjust')->label('Add to the market rate (৳)')->numeric()->step('0.01')->prefix('৳')->minValue(-50)->maxValue(50)
                        ->visible(fn (Get $get) => (bool) $get('usd_auto'))->helperText('For example 2 to cover card conversion fees. Use a minus number to go below the market. 0 = market rate.'),
                    Select::make('usd_round')->label('Round converted prices')->options(['whole' => 'Up to whole dollars ($39)', '99' => 'To .99 ($38.99)'])->native(false),
                ]),
                Toggle::make('inr_enabled')->label('Show prices in Indian Rupees (₹) to visitors in India')
                    ->helperText('Bangladesh → ৳ Taka, India → ₹ Rupees, every other country → $ dollars. A plan\'s own ₹ price wins; otherwise the Taka price is converted. Checkout still charges the Taka amount.'),
                Grid::make(2)->schema([
                    TextInput::make('inr_rate')->label('Exchange rate (৳ for ₹1)')->numeric()->minValue(0)->step('0.0001')->prefix('৳')
                        ->disabled(fn (Get $get) => (bool) $get('usd_auto'))
                        ->helperText(fn (Get $get) => $get('usd_auto') ? 'Updated each morning together with the dollar rate.' : 'Used for plans without their own ₹ price. 0 = those plans show in Taka.'),
                    Select::make('inr_round')->label('Round converted ₹ prices')->options(['whole' => 'Up to whole rupees (₹1,286)', '9' => 'Up to a price ending in 9 (₹1,289)'])->native(false),
                ]),
            ]),
            Section::make('Unpaid orders and renewal prices')->schema([
                Grid::make(2)->schema([
                    TextInput::make('unpaid_timeout_minutes')->label('Cancel unpaid online orders after (minutes)')->numeric()->minValue(0)->maxValue(10080)->suffix('min')
                        ->helperText('Like WooCommerce: an EPS order not paid in this time is cancelled (EPS is asked once more first). Customers can always order again; a new order also closes their older unpaid order for the same plan. Manual bKash/Nagad orders wait for you. 0 = never.'),
                    Toggle::make('grandfather_renewals')->label('Keep each customer\'s first purchase price for their renewals')
                        ->helperText('After a first paid purchase, its price is saved as the customer\'s renewal rate (Users → edit → Custom prices), so a later price rise does not reach existing customers. You can change or switch off each one.'),
                ]),
            ]),
        ];
    }

    /** "Last updated 2 Dec, 06:00 from open.er-api.com: market ৳122.40" for the automatic-rate switch. */
    protected static function rateStatus(): string
    {
        $p = app(Settings::class)->group('payment');
        if (empty($p['usd_rate_checked_at'])) {
            return 'Not checked yet. It runs every morning at 6:00, or press "Update USD rate now" at the top.';
        }
        $at = Carbon::parse($p['usd_rate_checked_at'])->timezone((string) setting('general.timezone', 'Asia/Dhaka'))->format('j M, H:i');
        $line = 'Last checked '.$at.(! empty($p['usd_rate_source']) ? ' from '.$p['usd_rate_source'].': market ৳'.$p['usd_rate_market'] : '').'.';

        return ! empty($p['usd_rate_held']) ? $line.' A new rate of ৳'.$p['usd_rate_held'].' was too far from the current one and is waiting: press "Update USD rate now" to accept it.' : $line;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('usdRate')->label('Update USD rate now')->icon('heroicon-o-arrow-path')->color('gray')
                ->action(function () {
                    $r = app(UsdRate::class)->refresh(manual: true);
                    $this->form->fill(app(Settings::class)->group(static::group()));
                    Notification::make()->title($r['ok'] ? 'Exchange rate updated' : 'Exchange rate not updated')->body($r['message'])->{$r['ok'] ? 'success' : 'danger'}()->send();
                }),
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
