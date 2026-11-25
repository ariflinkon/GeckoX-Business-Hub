<?php

namespace App\Filament\Pages\Settings;

use App\Services\LicenseClient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Cache;
use Throwable;

class LicenseSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationLabel = 'License dashboard';

    protected static ?string $title = 'License dashboard connection';

    protected static ?int $navigationSort = 6;

    public static function group(): string
    {
        return 'license';
    }

    protected function fields(): array
    {
        return [
            Section::make('Connection')->description('When an order is paid, the website asks the License Dashboard for a license and emails it to the customer. Refunds suspend the license there.')->schema([
                Grid::make(2)->schema([
                    Toggle::make('enabled')->label('Issue licenses automatically'),
                    Select::make('driver')->options(['geckox' => 'GeckoX License Dashboard (signed shop integration)', 'generic' => 'Other REST API (advanced)'])->live()->native(false),
                ]),
                TextInput::make('base_url')->label('Dashboard URL')->url()->placeholder('https://license.geckox.net'),
                TextInput::make('portal_url')->label('Customer portal URL (shown to customers)')->url(),
            ]),
            Section::make('GeckoX License Dashboard')->visible(fn (Get $get) => $get('driver') !== 'generic')->schema([
                TextInput::make('shop_secret')->label('Shop secret')->password()->revealable()
                    ->helperText('In the License Dashboard: System Settings → WooCommerce → Generate secret. Generating a new one disconnects any other shop using the old secret.'),
                Grid::make(2)->schema([
                    TextInput::make('shop_path')->label('Integration endpoint'),
                    TextInput::make('order_prefix')->label('Order reference prefix')->helperText('Keeps website orders apart from WooCommerce orders in the dashboard.'),
                ]),
            ]),
            Section::make('Other REST API')->visible(fn (Get $get) => $get('driver') === 'generic')->schema([
                Grid::make(3)->schema([
                    TextInput::make('api_key')->password()->revealable(),
                    Select::make('auth_style')->options(['bearer' => 'Authorization: Bearer', 'header' => 'Custom header', 'query' => '?api_key='])->native(false),
                    TextInput::make('auth_header')->label('Header name'),
                ]),
                Grid::make(2)->schema([
                    Select::make('issue_method')->options(['POST' => 'POST', 'PUT' => 'PUT'])->native(false),
                    TextInput::make('issue_path')->label('Create-license path'),
                ]),
                Textarea::make('issue_template')->label('Request body (JSON)')->rows(10)
                    ->helperText('Placeholders: {{order_number}} {{customer_name}} {{email}} {{phone}} {{company}} {{domain}} {{product_code}} {{plan_code}} {{billing_period}} {{duration_days}} {{max_activations}} {{amount}} {{currency}}'),
                Grid::make(3)->schema([
                    TextInput::make('key_path')->label('License key in response')->placeholder('data.license_key'),
                    TextInput::make('expiry_path')->label('Expiry in response'),
                    TextInput::make('status_path')->label('Status in response'),
                ]),
            ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('Test connection & fetch product codes')->icon('heroicon-o-signal')->color('gray')
                ->action(function () {
                    try {
                        $result = app(LicenseClient::class)->ping();
                        Cache::forever('geckox.license_products', $result['products'] ?? []);
                        $list = collect($result['products'] ?? [])->map(fn ($p) => $p['code'].' — '.$p['name'])->implode("\n");
                        Notification::make()->title('Connected to the License Dashboard')->body($list ? nl2br(e($list)) : 'No product list returned.')->success()->persistent()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Connection failed')->body($e->getMessage())->danger()->persistent()->send();
                    }
                }),
        ];
    }
}
