<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestLeads extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table->heading('Latest enquiries')
            ->query(Lead::query()->latest()->limit(8))
            ->paginated(false)
            ->recordUrl(fn (Lead $r) => LeadResource::getUrl('edit', ['record' => $r]))
            ->columns([
                TextColumn::make('name')->description(fn ($record) => $record->phone),
                TextColumn::make('service_interest')->placeholder('—')->limit(40),
                TextColumn::make('utm.campaign')->label('Campaign')->placeholder('direct'),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->since(),
            ]);
    }
}
