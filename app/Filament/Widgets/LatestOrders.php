<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function table(Table $table): Table
    {
        return $table->heading('Latest orders')
            ->query(Order::query()->latest()->limit(8))
            ->paginated(false)
            ->recordUrl(fn (Order $r) => $r->adminUrl())
            ->columns([
                TextColumn::make('number')->weight('bold'),
                TextColumn::make('customer_name')->description(fn ($record) => $record->phone),
                TextColumn::make('item_name')->limit(40),
                TextColumn::make('amount')->money('BDT'),
                TextColumn::make('payment_status')->badge()->color(fn ($state) => match ($state) { 'paid' => 'success', 'pending' => 'warning', default => 'danger' }),
                TextColumn::make('created_at')->since(),
            ]);
    }
}
