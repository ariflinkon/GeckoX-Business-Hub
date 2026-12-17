<?php

namespace App\Filament\Resources\Orders;

use App\Mail\OrderCompleted;
use App\Models\Order;
use App\Services\OrderFulfillment;
use App\Services\OrderLifecycle;
use App\Support\AdminCache;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'number';

    protected static ?string $navigationLabel = 'Product orders';

    protected static ?string $modelLabel = 'Product order';

    /** Software sales. Service packages and quotation payments are in Sales → Service orders. */
    public const KIND = 'product';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('kind', static::KIND);
    }

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AdminCache::remember('badge:'.static::class, fn () => Order::where('kind', static::KIND)->where(fn ($q) => $q->where(fn ($q) => $q->where('payment_method', 'manual')->where('payment_status', 'pending'))
            ->orWhere(fn ($q) => $q->where('payment_status', 'paid')->where('status', 'processing')))->count());

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return static::KIND === 'service' ? 'Manual payments to verify, or paid orders still in progress' : 'Manual payments to verify, or paid orders waiting for a license';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Customer')->schema([
                Grid::make(3)->schema([TextInput::make('customer_name')->required(), TextInput::make('email')->email()->required(), TextInput::make('phone')]),
                Grid::make(3)->schema([TextInput::make('company')->label('Business name'), TextInput::make('domain')->label('Website / domain'), TextInput::make('country')->maxLength(2)]),
                KeyValue::make('extra')->label('More details from the checkout form')->keyLabel('Field')->valueLabel('Answer')
                    ->visible(fn (?Order $record) => ! empty($record?->extra))->disabled(),
            ])->columnSpanFull(),
            Section::make('Order')->schema([
                Grid::make(4)->schema([
                    TextInput::make('number')->disabled(),
                    TextInput::make('item_name')->disabled()->columnSpan(2),
                    TextInput::make('amount')->numeric()->prefix('৳'),
                ]),
                Grid::make(4)->schema([
                    TextInput::make('payment_method')->disabled(),
                    Select::make('payment_status')->options(['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'])->native(false)
                        ->helperText('Use the "Mark paid" button to also issue the license.'),
                    Select::make('status')->options(self::STATUSES)->native(false),
                    TextInput::make('gateway_txn_id')->label('Gateway transaction'),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('cancel_reason')->label('Why it was closed')->disabled()->dehydrated(false)
                        ->formatStateUsing(fn ($state) => OrderLifecycle::REASONS[$state] ?? $state),
                    TextInput::make('cancelled_at')->label('Closed at')->disabled()->dehydrated(false),
                ])->visible(fn (?Order $record) => (bool) $record?->cancel_reason),
                Grid::make(3)->schema([
                    TextInput::make('display_amount')->label('Customer saw')->disabled()->dehydrated(false)
                        ->formatStateUsing(fn ($state, ?Order $record) => $record ? money($record->shown(), $record->shownCurrency()).' (charged '.money($record->amount).')' : null),
                    TextInput::make('custom_price_id')->label('Custom price used')->disabled()->dehydrated(false)
                        ->formatStateUsing(fn ($state, ?Order $record) => $record?->customPrice ? $record->customPrice->label() : null),
                    TextInput::make('extend_months')->label('Months added to license')->disabled()->dehydrated(false),
                ])->visible(fn (?Order $record) => $record && ($record->shownInOtherCurrency() || $record->custom_price_id || $record->extend_months)),
                Grid::make(3)->schema([TextInput::make('manual_method'), TextInput::make('manual_sender'), TextInput::make('manual_trx')->label('Customer’s transaction ID')]),
            ])->columnSpanFull(),
            Section::make('License')->visible(static::KIND === 'product')->schema([
                Grid::make(3)->schema([TextInput::make('license_key'), TextInput::make('license_ref')->label('Dashboard license ID'), TextInput::make('license_status')]),
                Textarea::make('license_error')->rows(2)->disabled(),
            ])->columnSpanFull(),
            Section::make('Notes & tracking')->collapsed()->schema([
                Textarea::make('notes')->rows(3),
                KeyValue::make('utm')->label('Campaign data')->disabled(),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->searchable()->copyable()->weight('bold'),
                TextColumn::make('customer_name')->description(fn ($record) => $record->email)->searchable(['customer_name', 'email', 'phone']),
                TextColumn::make('item_name')->label('Item')->wrap()->lineClamp(2)->tooltip(fn ($record) => $record->item_name)
                    ->extraHeaderAttributes(['style' => 'min-width: 17rem']),
                TextColumn::make('amount')->money('BDT')->sortable()
                    ->description(fn (Order $record) => (float) $record->refunded_amount > 0 ? 'refunded '.money($record->refunded_amount)
                        : ($record->shownInOtherCurrency() ? 'shown as '.money($record->shown(), $record->shownCurrency()) : null)),
                TextColumn::make('payment_method')->badge()->color('gray'),
                TextColumn::make('payment_status')->badge()->color(fn ($state) => match ($state) {
                    'paid' => 'success', 'pending' => 'warning', 'refunded' => 'gray', default => 'danger'
                }),
                TextColumn::make('status')->badge()->color(fn ($state) => match ($state) {
                    'completed' => 'success', 'processing' => 'warning', default => 'gray'
                }),
                TextColumn::make('license_key')->label('License')->limit(18)->copyable()->placeholder('—')->visible(static::KIND === 'product'),
                TextColumn::make('quote.number')->label('Quotation')->placeholder('—')->visible(static::KIND === 'service'),
                TextColumn::make('created_at')->dateTime('d M Y, H:i')->sortable(),
                TextColumn::make('deleted_at')->label('Deleted')->dateTime('d M Y, H:i')->description(fn (Order $record) => $record->delete_reason)
                    ->visible(fn ($livewire) => ($livewire->activeTab ?? null) === 'deleted'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('payment_status')->options(['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded']),
                SelectFilter::make('payment_method')->options(['eps' => 'EPS', 'manual' => 'Manual', 'free' => 'Free']),
                SelectFilter::make('status')->options(self::STATUSES),
                Filter::make('license_missing')->label('Paid, license missing')->visible(static::KIND === 'product')
                    ->query(fn (Builder $q) => $q->licenseMissing()),
            ])
            ->recordActions([...self::orderActions(), Actions\EditAction::make()->hidden(fn (Order $record) => $record->trashed()), ...self::trashActions()])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\BulkAction::make('deleteSelected')->label('Delete selected')->icon('heroicon-o-trash')->color('danger')->requiresConfirmation()
                        ->hidden(fn ($livewire) => ($livewire->activeTab ?? null) === 'deleted')
                        ->modalHeading('Delete the selected orders?')
                        ->modalDescription('They move to the Deleted tab, where you can restore them. Licenses already issued are not cancelled.')
                        ->schema([TextInput::make('reason')->label('Reason (only you see it)')->maxLength(250)->default('Fake order')])
                        ->action(function (Collection $records, array $data) {
                            $n = $records->reject->trashed()->each(fn (Order $o) => static::trash($o, $data['reason'] ?? null))->count();
                            Notification::make()->title($n.' '.str('order')->plural($n).' deleted')->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    Actions\BulkAction::make('restoreSelected')->label('Restore selected')->icon('heroicon-o-arrow-uturn-left')->color('gray')
                        ->visible(fn ($livewire) => ($livewire->activeTab ?? null) === 'deleted')
                        ->action(function (Collection $records) {
                            $records->filter->trashed()->each->restore();
                            Notification::make()->title('Restored')->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    Actions\BulkAction::make('forceDeleteSelected')->label('Delete selected forever')->icon('heroicon-o-x-circle')->color('danger')
                        ->visible(fn ($livewire) => ($livewire->activeTab ?? null) === 'deleted')
                        ->requiresConfirmation()->modalHeading('Delete the selected orders forever?')
                        ->modalDescription('Only orders already in the Deleted tab are removed. This cannot be undone. Licenses they issued are kept, without the link to the order.')
                        ->modalSubmitActionLabel('Delete forever')
                        ->action(function (Collection $records) {
                            $gone = $records->filter->trashed()->each(fn (Order $o) => static::purge($o));
                            $n = $gone->count();
                            Notification::make()->title($n.' '.str('order')->plural($n).' deleted forever')->success()->send();
                        })->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    /** Delete (to the Deleted tab), restore, and delete forever. Deleting never touches a license already issued. */
    public static function trashActions(): array
    {
        return [
            Actions\Action::make('trash')->label('Delete')->icon('heroicon-o-trash')->color('danger')
                ->visible(fn (Order $record) => ! $record->trashed())
                ->requiresConfirmation()->modalHeading(fn (Order $record) => 'Delete order '.$record->number.'?')
                ->modalDescription(fn (Order $record) => $record->isPaid()
                    ? 'This order is paid. It moves to the Deleted tab and stops counting in reports. A license it issued stays active: use "Refund / cancel" first if you want that suspended.'
                    : 'It moves to the Deleted tab and stops counting in reports. You can restore it from there.')
                ->schema([TextInput::make('reason')->label('Reason (only you see it)')->maxLength(250)->default('Fake order')
                    ->datalist(['Fake order', 'Test order', 'Duplicate order', 'Customer asked to remove it'])])
                ->action(function (Order $record, array $data) {
                    static::trash($record, $data['reason'] ?? null);
                    Notification::make()->title('Order '.$record->number.' deleted')->body('It is in the Deleted tab if you need it back.')->success()->send();
                }),
            Actions\Action::make('restore')->label('Restore')->icon('heroicon-o-arrow-uturn-left')->color('gray')
                ->visible(fn (Order $record) => $record->trashed())
                ->action(function (Order $record) {
                    $record->restore();
                    $record->forceFill(['delete_reason' => null])->saveQuietly();
                    Notification::make()->title('Order '.$record->number.' restored')->success()->send();
                }),
            Actions\Action::make('forceDelete')->label('Delete forever')->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn (Order $record) => $record->trashed())
                ->requiresConfirmation()->modalHeading(fn (Order $record) => 'Delete order '.$record->number.' forever?')
                ->modalDescription('This cannot be undone. Licenses it issued are kept, without the link to this order.')
                ->modalSubmitActionLabel('Delete forever')
                ->action(function (Order $record) {
                    $number = $record->number;
                    static::purge($record);
                    Notification::make()->title('Order '.$number.' deleted forever')->success()->send();
                }),
        ];
    }

    public static function trash(Order $order, ?string $reason): void
    {
        $order->forceFill(['delete_reason' => filled($reason) ? mb_substr(trim($reason), 0, 250) : null])->saveQuietly();
        $order->delete();
        Log::info('Order '.$order->number.' deleted by admin '.auth()->id().($reason ? ': '.$reason : ''));
    }

    /** Removes a deleted order for good. Only orders already in the Deleted tab. */
    public static function purge(Order $order): void
    {
        if (! $order->trashed()) {
            return;
        }
        $number = $order->number;
        $order->forceDelete();
        Log::warning('Order '.$number.' deleted forever by admin '.auth()->id());
    }

    /** Shared between the table rows and the edit page header. */
    public const STATUSES = ['pending' => 'Pending', 'processing' => 'Processing', 'completed' => 'Completed', 'failed' => 'Failed', 'cancelled' => 'Cancelled'];

    public static function orderActions(): array
    {
        return [
            Actions\Action::make('markPaid')->label(fn (Order $record) => $record->isService() || ! $record->plan?->requires_license ? 'Mark paid' : 'Mark paid & issue license')->icon('heroicon-o-check-badge')->color('success')
                ->visible(fn (Order $record) => ! $record->isPaid() && $record->payment_status !== 'refunded')
                ->requiresConfirmation()
                ->modalDescription(fn (Order $record) => 'Confirm you received ৳'.$record->amount.($record->manual_trx ? ' (transaction '.$record->manual_trx.')' : '').'. '.($record->isService() ? 'The customer gets the payment confirmation by e-mail.' : 'The license and download link are e-mailed right away.'))
                ->action(function (Order $record) {
                    $record = app(OrderFulfillment::class)->markPaid($record);
                    $record->license_error
                        ? Notification::make()->title('Paid, but the license was not issued')->body($record->license_error)->warning()->send()
                        : Notification::make()->title('Order completed')->body($record->license_key ? 'License: '.$record->license_key : null)->success()->send();
                }),
            // Re-sends the order to the license server: it answers with what it already delivered (orders are idempotent), or issues it now.
            Actions\Action::make('issueLicense')->label('Re-sync / Issue license')->icon('heroicon-o-key')->color('warning')
                ->visible(fn (Order $record) => $record->needsLicense() || ($record->isPaid() && $record->license_error && ! $record->license_key && ! $record->license_ref))
                ->action(function (Order $record) {
                    app(OrderFulfillment::class)->issueLicense($record);
                    $record->refresh();
                    $record->license_error
                        ? Notification::make()->title('License dashboard error')->body($record->license_error)->danger()->send()
                        : Notification::make()->title('License issued')->body($record->license_key)->success()->send();
                }),
            Actions\Action::make('resend')->label('Email customer')->icon('heroicon-o-envelope')->color('gray')
                ->visible(fn (Order $record) => $record->isPaid())
                ->action(function (Order $record) {
                    try {
                        Mail::to($record->email)->send(new OrderCompleted($record));
                        Notification::make()->title('Email sent to '.$record->email)->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Email failed')->body($e->getMessage())->danger()->send();
                    }
                }),
            Actions\Action::make('refund')->label('Refund / cancel')->icon('heroicon-o-receipt-refund')->color('danger')
                ->visible(fn (Order $record) => $record->isPaid() && (float) $record->refunded_amount < (float) $record->amount)
                ->fillForm(fn (Order $record) => ['why' => 'refunded', 'amount' => (float) $record->amount - (float) $record->refunded_amount, 'suspend' => true])
                ->schema([
                    Grid::make(2)->schema([
                        Select::make('why')->label('What happened')->options(['refunded' => 'Money returned', 'cancelled' => 'Cancelled, nothing returned'])->required()->live(),
                        TextInput::make('amount')->label('Amount returned (৳)')->numeric()->minValue(1)
                            ->maxValue(fn (Order $record) => (float) $record->amount - (float) $record->refunded_amount)
                            ->visible(fn (Get $get) => $get('why') === 'refunded')->required(fn (Get $get) => $get('why') === 'refunded')
                            ->helperText('Less than the full amount = a part refund; the order stays paid.'),
                    ]),
                    TextInput::make('reason')->label('Reason (only you see it)')->maxLength(250)
                        ->datalist(['Customer changed their mind', 'Software did not fit their need', 'Paid twice', 'Project cancelled']),
                    Toggle::make('suspend')->label('Suspend the license on the License Server'),
                ])
                ->modalDescription('Records the refund in reports. Return the money in EPS / bKash yourself.')
                ->action(function (Order $record, array $data) {
                    app(OrderFulfillment::class)->reverse($record, $data['why'], $data['why'] === 'refunded' ? (float) $data['amount'] : null, $data['reason'] ?? null, (bool) ($data['suspend'] ?? false));
                    Notification::make()->title($data['why'] === 'refunded' ? 'Refund of '.money($data['amount']).' recorded' : 'Order cancelled')->success()->send();
                }),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
