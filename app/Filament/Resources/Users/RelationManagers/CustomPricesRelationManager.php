<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Models\CustomerPrice;
use App\Models\Plan;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Users → edit → Custom prices: this customer's own price for a plan (e.g. keep ৳1,500/year for renewals after the public
 * price went up). Checkout and the renewal pages use it before the public price and show "Your locked renewal rate".
 */
class CustomPricesRelationManager extends RelationManager
{
    protected static string $relationship = 'customPrices';

    protected static ?string $title = 'Custom prices';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                Select::make('product_id')->label('Product')->options(fn () => Product::query()->orderBy('sort')->get()->mapWithKeys(fn (Product $p) => [$p->id => $p->tr('name', 'en')])->all())
                    ->searchable()->required()->live()->afterStateUpdated(fn (Set $set) => $set('plan_id', null)),
                Select::make('plan_id')->label('Plan')->placeholder('Every plan of this product')
                    ->options(fn (Get $get) => Plan::where('product_id', $get('product_id'))->orderBy('sort')->get()
                        ->mapWithKeys(fn (Plan $p) => [$p->id => $p->tr('name', 'en').' · '.$p->billing_period.' · public '.money($p->price_bdt)])->all())
                    ->live()->afterStateUpdated(function ($state, Set $set, Get $get) {
                        if ($state && ! $get('price_bdt') && ($plan = Plan::find($state))) {
                            $set('price_bdt', (float) $plan->price_bdt);
                        }
                    }),
            ]),
            Grid::make(3)->schema([
                TextInput::make('price_bdt')->label('Price (৳)')->numeric()->minValue(0)->required()->prefix('৳'),
                TextInput::make('price_inr')->label('Price (₹, optional)')->numeric()->minValue(0)->prefix('₹')->helperText('Empty = converted from Taka.'),
                TextInput::make('price_usd')->label('Price ($, optional)')->numeric()->minValue(0)->prefix('$')->helperText('Empty = converted from Taka.'),
            ]),
            Grid::make(2)->schema([
                Select::make('applies_to')->label('Use it for')->options(CustomerPrice::APPLIES)->default('renewal')->required()->native(false),
                Toggle::make('is_active')->label('Active')->default(true)->inline(false),
            ]),
            TextInput::make('notes')->maxLength(500)->placeholder('e.g. Early customer: keep the 2026 price'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')->label('Product')->formatStateUsing(fn ($state, CustomerPrice $r) => $r->product?->tr('name', 'en'))
                    ->description(fn (CustomerPrice $r) => $r->plan ? $r->plan->tr('name', 'en').' · '.$r->plan->billing_period.' (public '.money($r->plan->price_bdt).')' : 'Every plan'),
                TextColumn::make('price_bdt')->label('Their price')->state(fn (CustomerPrice $r) => $r->label()),
                TextColumn::make('applies_to')->label('For')->badge()->formatStateUsing(fn ($state) => $state === 'all' ? 'Every purchase' : 'Renewals')->color('gray'),
                TextColumn::make('source')->badge()->formatStateUsing(fn ($state) => $state === 'grandfathered' ? 'Kept from first purchase' : 'Set by admin')
                    ->color(fn ($state) => $state === 'grandfathered' ? 'info' : 'gray'),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('notes')->limit(40)->placeholder('—')->toggleable(),
            ])
            ->headerActions([CreateAction::make()->label('Add custom price')])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('No custom prices')
            ->emptyStateDescription('Give this customer their own price for a plan, for example to keep their original renewal rate after a price rise.');
    }
}
