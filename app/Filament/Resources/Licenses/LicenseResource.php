<?php

namespace App\Filament\Resources\Licenses;

use App\Models\License;
use App\Services\LicenseSync;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;
use UnitEnum;

/**
 * Sales & Orders → Product orders → Licenses: customers' paid licenses (lifetime, fixed period, subscription) as the
 * license server reports them (read-only copy). Trials have their own list next to it (Trials).
 * Changes are made on the license server; one click opens the same license there.
 */
class LicenseResource extends Resource
{
    protected static ?string $model = License::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?string $navigationParentItem = 'Product orders';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'license_id';

    protected static ?string $navigationLabel = 'Licenses';

    protected static ?string $pluralModelLabel = 'Licenses';

    /** Paid licenses only: trials are listed under Trials. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', '!=', 'trial');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('license_id')->label('License')->searchable()->copyable()->fontFamily('mono')
                    ->description(fn (License $r) => $r->product_name ?: $r->product_code),
                TextColumn::make('user.name')->label('Customer')->searchable()->description(fn (License $r) => $r->user?->email),
                TextColumn::make('type')->badge()->description(fn (License $r) => $r->plan_name ?: $r->period),
                TextColumn::make('state')->label('Status')->badge()->state(fn (License $r) => $r->state())
                    ->color(fn (string $state) => match ($state) {
                        'active' => 'success', 'expiring', 'grace', 'pending' => 'warning', 'expired', 'revoked' => 'danger', default => 'gray'
                    }),
                TextColumn::make('expires_at')->label('Valid until')->date('d M Y')->sortable()->placeholder('—')
                    ->description(fn (License $r) => $r->expires_at ? $r->expires_at->diffForHumans() : null),
                TextColumn::make('active_devices')->label('Devices')->formatStateUsing(fn (License $r) => $r->max_devices ? $r->active_devices.' / '.$r->max_devices : '—'),
                TextColumn::make('synced_at')->label('Synced')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(['active' => 'Active', 'suspended' => 'Suspended', 'revoked' => 'Revoked', 'expired' => 'Expired']),
                SelectFilter::make('type')->options(['lifetime' => 'Lifetime', 'term' => 'Fixed period', 'subscription' => 'Subscription']),
                SelectFilter::make('product_code')->label('Product')->options(fn () => License::query()->where('type', '!=', 'trial')->distinct()->orderBy('product_code')->pluck('product_code', 'product_code')->all()),
                Filter::make('expiring')->label('Ends in the next 30 days')
                    ->query(fn (Builder $query) => $query->whereBetween('expires_at', [now(), now()->addDays(30)])->where('status', 'active')),
            ])
            ->recordActions(static::recordButtons())
            ->defaultSort('issued_at', 'desc');
    }

    /** "Open on license server" and "Refresh", shared with the Trials list. */
    public static function recordButtons(): array
    {
        return [
            Action::make('open')->label('Open on license server')->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn (License $r) => route('license-server', ['to' => '/admin/search', 'q' => $r->license_id]), shouldOpenInNewTab: true),
            Action::make('refresh')->label('Refresh')->icon('heroicon-o-arrow-path')->color('gray')
                ->action(function (License $r) {
                    try {
                        app(LicenseSync::class)->refresh($r->user);
                        Notification::make()->title('Refreshed from the license server')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Refresh failed')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListLicenses::route('/')];
    }
}
