<?php

namespace App\Filament\Resources\Coupons;

use App\Models\Coupon;
use App\Models\Plan;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $navigationParentItem = 'Product orders';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Coupon';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->description('Discount codes for campaigns, e.g. NEWYEAR20. Buyers type the code at checkout.')->schema([
                Grid::make(3)->schema([
                    TextInput::make('code')->required()->unique(ignoreRecord: true)->alphaDash()->maxLength(40)
                        ->dehydrateStateUsing(fn ($state) => strtoupper(trim((string) $state))),
                    Select::make('type')->options(['percent' => 'Percent off', 'fixed' => 'Fixed taka off'])->default('percent')->required()->native(false),
                    TextInput::make('value')->label('Discount (% or ৳)')->numeric()->required()->minValue(1),
                ]),
                TextInput::make('description')->label('Internal note')->placeholder('Facebook November campaign'),
            ]),
            Section::make('Limits')->schema([
                Grid::make(3)->schema([
                    Select::make('division')->options(['studio' => 'GeckoX Studio only', 'technology' => 'GeckoX Technology only'])->placeholder('All divisions')->native(false),
                    TextInput::make('min_amount')->label('Minimum package price (৳)')->numeric(),
                    TextInput::make('max_uses')->label('Total uses allowed')->numeric()->helperText('Empty = unlimited'),
                ]),
                Select::make('plan_ids')->label('Only these packages/plans')->multiple()->searchable()
                    ->options(fn () => Plan::with('product')->where('is_active', true)->get()->mapWithKeys(fn ($p) => [$p->id => ($p->product?->tr('name', 'en') ?? '?').' — '.$p->tr('name', 'en')])),
                Grid::make(3)->schema([
                    DateTimePicker::make('starts_at'),
                    DateTimePicker::make('ends_at'),
                    Toggle::make('is_active')->default(true)->inline(false),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->weight('bold')->copyable(),
                TextColumn::make('value')->formatStateUsing(fn ($state, $record) => $record->type === 'fixed' ? '৳'.number_format((float) $state) : rtrim(rtrim((string) $state, '0'), '.').'%')->label('Discount'),
                TextColumn::make('division')->placeholder('All'),
                TextColumn::make('used_count')->label('Used')->formatStateUsing(fn ($state, $record) => $state.($record->max_uses ? ' / '.$record->max_uses : '')),
                TextColumn::make('ends_at')->dateTime('d M Y')->label('Ends')->placeholder('—'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([Actions\EditAction::make()])
            ->toolbarActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCoupons::route('/'),
            'create' => Pages\CreateCoupon::route('/create'),
            'edit' => Pages\EditCoupon::route('/{record}/edit'),
        ];
    }
}
