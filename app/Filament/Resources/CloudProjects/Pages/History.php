<?php

namespace App\Filament\Resources\CloudProjects\Pages;

use App\Models\ToolAudit;
use BackedEnum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/** What administrators changed in the project from here, and why. */
class History extends ProjectPage implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'History';

    protected string $view = 'filament.pages.cloud-project.table';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ToolAudit::query()->where('product_code', $this->code())->with('user'))
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('d M Y, H:i', 'Asia/Dhaka')->sortable(),
                TextColumn::make('user.name')->label('Who')->placeholder('Deleted account')->description(fn (ToolAudit $r) => $r->user_id ? '#'.$r->user_id : null),
                TextColumn::make('action')->fontFamily('mono'),
                TextColumn::make('subject')->placeholder('—')->searchable(),
                TextColumn::make('reason')->wrap()->searchable(),
                TextColumn::make('result')->badge()->formatStateUsing(fn (string $state) => ToolAudit::RESULTS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'ok' => 'success', 'refused' => 'gray', default => 'warning'
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No changes yet')
            ->emptyStateDescription('Changes made in the tool from this admin are written down here with their reason.');
    }
}
