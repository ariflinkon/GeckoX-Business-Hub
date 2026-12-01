<?php

namespace App\Filament\Pages\Settings;

use App\Services\CatalogSync;
use App\Services\LicenseClient;
use App\Services\StoreApi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class LicenseSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationLabel = 'License server';

    protected static ?string $title = 'License server connection';

    protected static ?int $navigationSort = 6;

    public static function group(): string
    {
        return 'license';
    }

    protected function fields(): array
    {
        $hasSecret = (bool) setting('license.store_secret_enc') || (bool) config('services.gx_store.secret');
        $hasHook = (bool) setting('license.webhook_secret_enc') || (bool) config('services.gx_store.webhook_secret');

        return [
            Section::make('Connection')->description('When an order is paid, the website asks the License Server for a license, stores it in the customer portal and emails it. Refunds suspend the license there.')->schema([
                Grid::make(2)->schema([
                    Toggle::make('enabled')->label('Issue licenses automatically'),
                    Select::make('driver')->options([
                        'store' => 'GeckoX License Panel 2.0 — Store API (recommended)',
                        'geckox' => 'GeckoX License Dashboard 1.x — signed shop integration',
                        'generic' => 'Other REST API (advanced)',
                    ])->live()->native(false),
                ]),
                TextInput::make('base_url')->label('License server URL')->url()->placeholder('https://license.geckox.net'),
            ]),
            Section::make('Store API keys')->visible(fn (Get $get) => ($get('driver') ?: 'store') === 'store')
                ->description('In the License Panel: System → geckox.net Store → Create API key (gxk_… and gxs_…), then set the webhook URL below and create its secret (whsec_…). Secrets are stored encrypted; values in the server .env (GX_STORE_KEY_ID, GX_STORE_SECRET, GX_WEBHOOK_SECRET) win over these.')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('store_key_id')->label('API key ID')->placeholder('gxk_…'),
                        TextInput::make('store_secret')->label('API secret')->password()->revealable()->dehydrated(fn ($state) => filled($state))
                            ->placeholder($hasSecret ? 'Saved — leave empty to keep' : 'Paste the secret'),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('webhook_secret')->label('Webhook signing secret')->password()->revealable()->dehydrated(fn ($state) => filled($state))
                            ->placeholder($hasHook ? 'Saved — leave empty to keep' : 'Paste the webhook secret'),
                        TextInput::make('webhook_url')->label('Webhook URL (paste this into the License Panel)')
                            ->afterStateHydrated(fn ($component) => $component->state(route('api.license.webhook')))->readOnly()->dehydrated(false)->copyable(),
                    ]),
                    Grid::make(3)->schema([
                        Toggle::make('auto_sync_catalog')->label('Sync products every hour')->helperText('New products and plans arrive hidden with price 0 until you set a price.'),
                        TextInput::make('license_refresh_minutes')->label('Portal refresh (minutes)')->numeric()->minValue(1)->helperText('Customer licenses are re-read when older than this.'),
                        TextInput::make('device_refresh_minutes')->label('Device list refresh (minutes)')->numeric()->minValue(1),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('retry_after_minutes')->label('Retry failed license delivery after (minutes)')->numeric()->minValue(1),
                        TextInput::make('retry_for_days')->label('Keep retrying for (days)')->numeric()->minValue(1),
                    ]),
                    Toggle::make('sso_enabled')->label('Show the one-click “License server” button for staff')
                        ->helperText('Turn on “Website sign-in” in the License Panel too. Staff sign in there as the admin with the same email; two-step sign-in still applies.'),
                    Toggle::make('sso_in_enabled')->label('Let the License Panel sign staff in here with one click')
                        ->helperText('The panel’s “geckox.net admin” button opens this admin as the staff member with the same email. Turn on “Sign-in to geckox.net” in the License Panel too.'),
                ]),
            Section::make('GeckoX License Dashboard 1.x')->visible(fn (Get $get) => $get('driver') === 'geckox')->schema([
                TextInput::make('shop_secret')->label('Shop secret')->password()->revealable()
                    ->helperText('In the License Dashboard: System Settings → WooCommerce → Generate secret. Generating a new one disconnects any other shop using the old secret.'),
                Grid::make(2)->schema([
                    TextInput::make('shop_path')->label('Integration endpoint'),
                    TextInput::make('order_prefix')->label('Order reference prefix')->helperText('Keeps website orders apart from WooCommerce orders in the dashboard.'),
                ]),
                TextInput::make('portal_url')->label('Customer portal URL (shown to customers)')->url(),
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
            Section::make('Renewal reminders by e-mail')->description('Sent to customers before a fixed-period license or subscription ends, with the renewal prices and a "Renew now" button. SMS and WhatsApp reminders are set in SMS settings.')->schema([
                Grid::make(2)->schema([
                    Toggle::make('renew_email')->label('Send renewal e-mails')->inline(false),
                    TextInput::make('renew_days')->label('Days before the end (comma separated)')->placeholder('14,3'),
                ]),
                \App\Filament\Support\Fields::text('renew_subject', 'Subject'),
                \App\Filament\Support\Fields::textarea('renew_text', 'Message', false, 4),
                Text::make('Placeholders: {name}, {product}, {license}, {date}.'),
            ]),
        ];
    }

    /** Secrets are typed in plain text but stored encrypted with APP_KEY. */
    protected function mutateBeforeSave(array $data): array
    {
        foreach (['store_secret' => 'store_secret_enc', 'webhook_secret' => 'webhook_secret_enc'] as $plain => $enc) {
            if (filled($data[$plain] ?? null)) {
                $data[$enc] = Crypt::encryptString(trim((string) $data[$plain]));
            }
            unset($data[$plain]);
        }
        unset($data['webhook_url']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('Test connection')->icon('heroicon-o-signal')->color('gray')
                ->action(function () {
                    try {
                        $result = app(LicenseClient::class)->ping();
                        Cache::forever('geckox.license_products', $result['products'] ?? []);
                        $list = collect($result['products'] ?? [])->map(fn ($p) => $p['code'].' — '.$p['name'])->implode("\n");
                        Notification::make()->title('Connected to the license server')->body($list ? nl2br(e($list)) : 'No product list returned.')->success()->persistent()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Connection failed')->body($e->getMessage())->danger()->persistent()->send();
                    }
                }),
            Action::make('sync')->label('Sync products now')->icon('heroicon-o-arrow-path')
                ->visible(fn () => app(StoreApi::class)->configured())
                ->action(function () {
                    try {
                        $s = app(CatalogSync::class)->run();
                        Notification::make()->title('Products synced')
                            ->body("New products: {$s['created']} · updated: {$s['updated']} · new plans: {$s['plans_created']} · hidden: {$s['hidden']}. New items stay hidden until you set a price.")
                            ->success()->persistent()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Sync failed')->body($e->getMessage())->danger()->persistent()->send();
                    }
                }),
        ];
    }
}
