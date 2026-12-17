<?php

namespace App\Filament\Resources\Trials;

use App\Filament\Resources\Licenses\LicenseResource;
use App\Models\License;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Sales & Orders → Product orders → Trials: free trials the GeckoX License Panel issued (from website trial orders or
 * started inside the apps), next to the paid Licenses. Shows how long each has left and whether the customer bought.
 * Read-only like Licenses: changes are made on the license server.
 */
class TrialResource extends Resource
{
    protected static ?string $model = License::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?string $navigationParentItem = 'Product orders';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Trials';

    protected static ?string $modelLabel = 'trial';

    protected static ?string $pluralModelLabel = 'Trials';

    protected static ?string $slug = 'trials';

    protected static ?string $recordTitleAttribute = 'license_id';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', 'trial');
    }

    /** Bought a paid license for the same product after (or while) trying it. */
    public static function converted(License $trial): bool
    {
        return $trial->status === 'converted' || ($trial->user_id && License::query()->where('user_id', $trial->user_id)
            ->where('product_code', $trial->product_code)->where('type', '!=', 'trial')->exists());
    }

    public static function table(Table $table): Table
    {
        $paid = fn (Builder $q) => $q->where(fn ($w) => $w->where('status', 'converted')->orWhereExists(fn ($e) => $e->selectRaw('1')->from('licenses as paid')
            ->whereColumn('paid.user_id', 'licenses.user_id')->whereColumn('paid.product_code', 'licenses.product_code')->where('paid.type', '!=', 'trial')));

        return $table
            ->columns([
                TextColumn::make('license_id')->label('Trial')->searchable()->copyable()->fontFamily('mono')
                    ->description(fn (License $r) => $r->product_name ?: $r->product_code),
                TextColumn::make('user.name')->label('Customer')->searchable()->description(fn (License $r) => $r->user?->email),
                TextColumn::make('issued_at')->label('Started')->date('d M Y')->sortable()->placeholder('—'),
                TextColumn::make('expires_at')->label('Ends')->date('d M Y')->sortable()->placeholder('—')
                    ->description(fn (License $r) => $r->expires_at ? $r->expires_at->diffForHumans() : null),
                TextColumn::make('state')->label('Status')->badge()->state(fn (License $r) => $r->state())
                    ->color(fn (string $state) => match ($state) {
                        'active' => 'success', 'expiring', 'grace', 'pending' => 'warning', 'converted' => 'info', 'expired', 'revoked' => 'danger', default => 'gray'
                    }),
                TextColumn::make('bought')->label('Bought')->badge()
                    ->state(fn (License $r) => static::converted($r) ? 'Paid license' : 'Not yet')
                    ->color(fn (string $state) => $state === 'Paid license' ? 'success' : 'gray'),
                TextColumn::make('active_devices')->label('Devices')->formatStateUsing(fn (License $r) => $r->max_devices ? $r->active_devices.' / '.$r->max_devices : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(['active' => 'Active', 'expired' => 'Expired', 'converted' => 'Converted', 'revoked' => 'Revoked']),
                SelectFilter::make('product_code')->label('Product')->options(fn () => License::query()->where('type', 'trial')->distinct()->orderBy('product_code')->pluck('product_code', 'product_code')->all()),
                Filter::make('ending')->label('Ends in the next 7 days')
                    ->query(fn (Builder $query) => $query->whereBetween('expires_at', [now(), now()->addDays(7)])->where('status', 'active')),
                Filter::make('bought')->label('Bought a paid license')->query($paid),
                Filter::make('lost')->label('Ended without buying')
                    ->query(fn (Builder $query) => $query->where('expires_at', '<', now())->whereNot($paid)),
            ])
            ->recordActions(LicenseResource::recordButtons())
            ->defaultSort('issued_at', 'desc')
            ->emptyStateHeading('No trials yet')
            ->emptyStateDescription('Trials show up here when the License Panel issues them, from a website trial order or inside the apps.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListTrials::route('/')];
    }
}
