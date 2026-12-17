<?php

namespace App\Filament\Resources\Coupons;

use App\Models\Coupon;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Segment;
use App\Models\User;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Sales & Orders → Coupons: discount codes with a targeting matrix (which products, categories, packages, billing cycles,
 * new purchase or renewal, which customers) and limits (total, per customer, minimum order per currency, schedule).
 */
class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Coupon';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        $fixed = fn (Get $get) => $get('type') === 'fixed';

        return $schema->components([
            Section::make('Discount')->description('Buyers type the code at checkout, or get it applied from a popup campaign or a reminder e-mail.')->schema([
                Grid::make(3)->schema([
                    TextInput::make('code')->required()->unique(ignoreRecord: true)->alphaDash()->maxLength(40)
                        ->dehydrateStateUsing(fn ($state) => strtoupper(trim((string) $state)))
                        ->suffixAction(Actions\Action::make('generate')->icon('heroicon-m-sparkles')->tooltip('Make a random code')
                            ->action(fn ($set) => $set('code', strtoupper(Str::random(8))))),
                    ToggleButtons::make('type')->options(['percent' => 'Percent off', 'fixed' => 'Fixed amount off'])->default('percent')->required()->inline()->live(),
                    TextInput::make('value')->label(fn (Get $get) => $get('type') === 'fixed' ? 'Amount off in Taka (৳)' : 'Percent off (%)')
                        ->numeric()->required()->minValue(1)->maxValue(fn (Get $get) => $get('type') === 'fixed' ? null : 100),
                ]),
                Grid::make(3)->visible($fixed)->schema([
                    TextInput::make('fixed_amounts.INR')->label('Amount off in Rupees (₹)')->numeric()->minValue(0)
                        ->helperText('Empty = the Taka amount converted at the package\'s own price ratio.'),
                    TextInput::make('fixed_amounts.USD')->label('Amount off in US dollars ($)')->numeric()->minValue(0),
                ]),
                TextInput::make('description')->label('Internal note')->placeholder('Facebook November campaign'),
            ]),

            Section::make('Who and what it applies to')->description('Leave a list empty to allow everything. All filled rules must match.')->columns(2)->schema([
                Select::make('product_ids')->label('Products')->multiple()->searchable()->preload()
                    ->options(fn () => Product::query()->orderBy('sort')->get()->mapWithKeys(fn ($p) => [$p->id => $p->tr('name', 'en')])),
                Select::make('category_ids')->label('Product categories')->multiple()->preload()
                    ->options(fn () => ProductCategory::query()->orderBy('sort')->get()->mapWithKeys(fn ($c) => [$c->id => $c->tr('name', 'en')])),
                Select::make('plan_ids')->label('Packages / plans')->multiple()->searchable()
                    ->options(fn () => Plan::with('product')->where('is_active', true)->get()->mapWithKeys(fn ($p) => [$p->id => ($p->product?->tr('name', 'en') ?? '?').' — '.$p->tr('name', 'en')])),
                CheckboxList::make('billing_periods')->label('Billing cycles')->columns(3)
                    ->options(collect(array_keys(Plan::PERIODS))->mapWithKeys(fn ($p) => [$p => Str::headline($p)])->all()),
                Select::make('division')->options(['studio' => 'GeckoX Studio only', 'technology' => 'GeckoX Technology only'])->placeholder('All divisions')->native(false),
                ToggleButtons::make('applies_to')->label('Order type')->options(Coupon::APPLIES_TO)->default('all')->required(),
                Select::make('customers')->label('Customers')->options(Coupon::CUSTOMERS)->default('all')->required()->native(false)->live(),
                Select::make('user_ids')->label('Customer accounts')->multiple()->searchable()
                    ->visible(fn (Get $get) => $get('customers') === 'listed')
                    ->getSearchResultsUsing(fn (string $search) => User::query()->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                        ->limit(30)->get()->mapWithKeys(fn ($u) => [$u->id => $u->name.' · '.$u->email]))
                    ->getOptionLabelsUsing(fn (array $values) => User::whereIn('id', $values)->get()->mapWithKeys(fn ($u) => [$u->id => $u->name.' · '.$u->email])),
                Select::make('segment_ids')->label('Outreach segments')->multiple()->preload()
                    ->visible(fn (Get $get) => $get('customers') === 'listed')
                    ->options(fn () => Segment::query()->orderBy('name')->pluck('name', 'id'))
                    ->helperText('Matched by the buyer\'s e-mail address.'),
            ]),

            Section::make('Limits')->schema([
                Grid::make(4)->schema([
                    TextInput::make('max_uses')->label('Total uses allowed')->numeric()->minValue(1)->helperText('Empty = unlimited'),
                    TextInput::make('per_customer_limit')->label('Uses per customer')->numeric()->minValue(1)->helperText('Empty = unlimited'),
                    TextInput::make('used_count')->label('Used so far')->numeric()->disabled()->dehydrated(false)->visibleOn('edit'),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('min_amount')->label('Minimum order (৳)')->numeric()->minValue(0),
                    TextInput::make('min_amounts.INR')->label('Minimum order (₹)')->numeric()->minValue(0),
                    TextInput::make('min_amounts.USD')->label('Minimum order ($)')->numeric()->minValue(0),
                ]),
                Grid::make(3)->schema([
                    DateTimePicker::make('starts_at')->label('Starts'),
                    DateTimePicker::make('ends_at')->label('Ends')->after('starts_at'),
                    Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->searchable()->weight('bold')->copyable()->description(fn (Coupon $c) => $c->description),
                TextColumn::make('value')->label('Discount')->formatStateUsing(fn ($state, Coupon $record) => $record->label()),
                TextColumn::make('target')->label('Applies to')->state(fn (Coupon $c) => self::targetSummary($c))->wrap(),
                TextColumn::make('used_count')->label('Used')->formatStateUsing(fn ($state, Coupon $record) => $state.($record->max_uses ? ' / '.$record->max_uses : ''))
                    ->description(fn (Coupon $c) => $c->per_customer_limit ? $c->per_customer_limit.' per customer' : null),
                TextColumn::make('ends_at')->dateTime('d M Y')->label('Ends')->placeholder('—')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Active')])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\ReplicateAction::make()->label('Duplicate')
                    ->excludeAttributes(['used_count'])
                    ->beforeReplicaSaved(fn (Coupon $replica) => $replica->forceFill(['used_count' => 0, 'code' => strtoupper($replica->code.'-'.Str::random(3))])),
            ])
            ->toolbarActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function targetSummary(Coupon $c): string
    {
        $parts = [];
        if ($n = count((array) $c->product_ids)) {
            $parts[] = $n.' product'.($n > 1 ? 's' : '');
        }
        if ($n = count((array) $c->category_ids)) {
            $parts[] = $n.' categor'.($n > 1 ? 'ies' : 'y');
        }
        if ($n = count((array) $c->plan_ids)) {
            $parts[] = $n.' plan'.($n > 1 ? 's' : '');
        }
        if ($p = (array) $c->billing_periods) {
            $parts[] = implode('/', array_map(fn ($x) => Str::headline($x), $p));
        }
        if ($c->division) {
            $parts[] = ucfirst($c->division);
        }
        if (($c->applies_to ?? 'all') !== 'all') {
            $parts[] = $c->applies_to === 'new' ? 'New purchases' : 'Renewals';
        }
        if (($c->customers ?? 'all') !== 'all') {
            $parts[] = Coupon::CUSTOMERS[$c->customers] ?? $c->customers;
        }

        return $parts ? implode(' · ', $parts) : 'Everything';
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
