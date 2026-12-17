<?php

namespace App\Filament\Resources\TeamMembers;

use App\Filament\Support\Fields;
use App\Models\TeamMember;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|UnitEnum|null $navigationGroup = 'Website & Content';

    protected static ?int $navigationSort = 9;

    protected static ?string $modelLabel = 'Team member';

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Fields::text('name', 'Name', true),
            Fields::text('role', 'Role'),
            Fields::textarea('bio', 'Short bio'),
            Grid::make(2)->schema([Fields::image('photo', 'Photo (portrait)', 'people'), Toggle::make('is_active')->label('Visible')->default(true)->inline(false)]),
            KeyValue::make('socials')->keyLabel('Network')->valueLabel('URL'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo')->disk('public_uploads')->circular()->label(''),
                TextColumn::make('name')->state(fn ($record) => $record->tr('name', 'en')),
                TextColumn::make('role')->state(fn ($record) => $record->tr('role', 'en')),
                IconColumn::make('is_active')->boolean()->label('Visible'),
            ])
            ->filters([

            ])
            ->recordActions([
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])->reorderable('sort')->defaultSort('sort');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeamMembers::route('/'),
            'create' => Pages\CreateTeamMember::route('/create'),
            'edit' => Pages\EditTeamMember::route('/{record}/edit'),
        ];
    }
}
