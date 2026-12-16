<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\HasSpreadsheets;
use App\Models\Order;
use App\Services\OrderFulfillment;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListOrders extends ListRecords
{
    use HasSpreadsheets;

    protected function getHeaderActions(): array
    {
        return [$this->reconcileAction(), $this->spreadsheetActions(), ...parent::getHeaderActions()];
    }

    /** Health check: paid orders without a license (failed delivery, lost reply) are sent to the license server again in one click. */
    protected function reconcileAction(): Action
    {
        $missing = fn () => static::$resource::KIND === 'product' ? Order::where('kind', 'product')->licenseMissing()->count() : 0;

        return Action::make('reconcile')->label(fn () => 'Issue missing licenses ('.$missing().')')->icon('heroicon-o-key')->color('warning')
            ->visible(fn () => $missing() > 0)
            ->requiresConfirmation()
            ->modalDescription('Paid orders that have no license key yet are sent to the license server again. Anything it already delivered comes back as it is; the rest is issued now.')
            ->action(function (OrderFulfillment $fulfillment) {
                $ok = $failed = 0;
                Order::where('kind', 'product')->licenseMissing()->limit(50)->get()->each(function (Order $o) use ($fulfillment, &$ok, &$failed) {
                    $fulfillment->issueLicense($o);
                    $o->refresh()->license_error ? $failed++ : $ok++;
                });
                Notification::make()->title("{$ok} licenses delivered".($failed ? ", {$failed} still failing" : ''))
                    ->body($failed ? 'Open the "Paid, license missing" filter to see each error.' : null)->{$failed ? 'warning' : 'success'}()->send();
            });
    }

    protected static string $resource = OrderResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'verify' => Tab::make('To verify')->modifyQueryUsing(fn ($query) => $query->where('payment_method', 'manual')->where('payment_status', 'pending')),
            'license' => Tab::make(static::$resource::KIND === 'service' ? 'In progress' : 'Waiting for license')->modifyQueryUsing(fn ($query) => static::$resource::KIND === 'service'
                ? $query->where('payment_status', 'paid')->where('status', 'processing')
                : $query->where(fn ($q) => $q->where(fn ($q) => $q->where('payment_status', 'paid')->where('status', 'processing'))->orWhere(fn ($q) => $q->licenseMissing()))),
            'paid' => Tab::make('Paid')->modifyQueryUsing(fn ($query) => $query->where('payment_status', 'paid')),
            'deleted' => Tab::make('Deleted')->icon('heroicon-o-trash')->modifyQueryUsing(fn ($query) => $query->onlyTrashed()),
        ];
    }
}
