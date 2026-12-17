<?php

namespace App\Filament\Resources\CheckoutCarts;

use App\Models\CheckoutCart;
use App\Services\CartRecovery;
use App\Support\AdminCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Unfinished checkouts and their reminder steps (Settings → Cart recovery). */
class CheckoutCartResource extends Resource
{
    protected static ?string $model = CheckoutCart::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?string $navigationParentItem = 'Product orders';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'unfinished checkout';

    protected static ?string $pluralModelLabel = 'Unfinished checkouts';

    protected static ?string $navigationLabel = 'Abandoned carts';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AdminCache::remember('badge:'.static::class, fn () => CheckoutCart::where('status', 'open')->where('created_at', '>=', now()->subDays(7))->count());

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Customer')->state(fn (CheckoutCart $c) => $c->name ?: $c->contact())->searchable(['name', 'email', 'phone'])
                    ->description(fn (CheckoutCart $c) => $c->name ? $c->contact() : null),
                TextColumn::make('email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('product')->label('Order')->state(fn (CheckoutCart $c) => $c->product?->tr('name', 'en'))
                    ->description(fn (CheckoutCart $c) => $c->plan?->tr('name', 'en'))->wrap(),
                TextColumn::make('amount')->money('BDT')->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => CheckoutCart::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'converted' => 'success', 'open' => 'warning', default => 'gray'
                    }),
                IconColumn::make('recovered')->label('Won back')->boolean()->trueIcon('heroicon-o-arrow-uturn-left')->falseIcon('heroicon-o-minus')->toggleable(),
                TextColumn::make('step')->label('Reminders')->formatStateUsing(fn (int $state, CheckoutCart $c) => $state.($c->clicked_at ? ' · clicked' : '')),
                TextColumn::make('utm.source')->label('Source')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_activity_at')->label('Last seen')->since()->sortable(),
                TextColumn::make('created_at')->label('Started')->dateTime('d M, H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(CheckoutCart::STATUSES)->default('open'),
                TernaryFilter::make('recovered')->label('Won back by a reminder'),
                SelectFilter::make('product_id')->label('Product')->relationship('product', 'slug'),
            ])
            ->recordActions([
                Action::make('remind')->label('Send next reminder now')->icon('heroicon-o-paper-airplane')
                    ->visible(fn (CheckoutCart $c) => $c->status === 'open' && $c->step < count((array) setting('recovery.steps', [])))
                    ->requiresConfirmation()
                    ->action(function (CheckoutCart $c, CartRecovery $carts) {
                        $steps = array_values((array) setting('recovery.steps', []));
                        [$mail, $sms] = $carts->remind($c, $steps[$c->step]);
                        $c->forceFill(['step' => $c->step + 1, 'reminded_at' => now()])->save();
                        Notification::make()->title("Sent: {$mail} e-mail, {$sms} SMS")->success()->send();
                    }),
                Action::make('lost')->label('Mark lost')->icon('heroicon-o-x-mark')->color('gray')
                    ->visible(fn (CheckoutCart $c) => $c->status === 'open')
                    ->action(fn (CheckoutCart $c) => $c->forceFill(['status' => 'lost'])->save()),
                Action::make('order')->label('Order')->icon('heroicon-o-receipt-percent')->visible(fn (CheckoutCart $c) => (bool) $c->order_id)
                    ->url(fn (CheckoutCart $c) => $c->order?->adminUrl()),
                DeleteAction::make()->modalDescription('The unfinished checkout is removed for good. No more reminders go to this person for it.'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()->label('Delete selected'),
            ])
            ->defaultSort('last_activity_at', 'desc')
            ->emptyStateHeading('No unfinished checkouts')
            ->emptyStateDescription('When someone types an e-mail or phone on the order form and leaves without paying, it shows up here.');
    }

    public static function getWidgets(): array
    {
        return [Widgets\RecoveryStats::class];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListCheckoutCarts::route('/')];
    }
}
