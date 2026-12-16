<?php

namespace App\Filament\Resources\Users;

use App\Models\User;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'User';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([TextInput::make('name')->label('Name (the person)')->required(), TextInput::make('email')->email()->required()->unique(ignoreRecord: true)]),
            Grid::make(3)->schema([
                TextInput::make('phone'), TextInput::make('company')->label('Business name'),
                Select::make('role')->options(User::ROLES)->default('customer')->required()->native(false)
                    ->disabled(fn ($record) => $record && auth()->user()?->is($record))
                    ->helperText(fn ($record) => $record && auth()->user()?->is($record)
                        ? 'You can\'t change your own role, so the site never loses its administrator.'
                        : 'Admins manage everything; editors manage content only; customers only see their account.'),
            ]),
            TextInput::make('password')->password()->revealable()->minLength(8)
                ->dehydrated(fn ($state) => filled($state))->required(fn (string $operation) => $operation === 'create')
                ->helperText('Leave empty to keep the current password.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->description(fn ($record) => trim($record->email.($record->company ? ' · '.$record->company : '')))->searchable(['name', 'email', 'phone', 'company']),
                TextColumn::make('role')->badge()->color(fn ($state) => match ($state) {
                    'admin' => 'danger', 'editor' => 'warning', default => 'gray'
                }),
                TextColumn::make('orders_count')->counts('orders')->label('Orders'),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->options(User::ROLES),
            ])
            ->recordActions([
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make()
                        ->modalDescription('Your own account and the last administrator are always kept.')
                        ->using(fn ($records) => $records->filter(fn ($u) => $u->canBeDeletedBy(auth()->user()))->each->delete()),
                ]),
            ])->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [RelationManagers\CustomPricesRelationManager::class];
    }

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
