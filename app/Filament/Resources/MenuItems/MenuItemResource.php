<?php

namespace App\Filament\Resources\MenuItems;

use App\Filament\Support\Fields;
use App\Models\MenuItem;
use App\Support\MegaMenuDefaults;
use App\Support\Menu;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static string|UnitEnum|null $navigationGroup = 'Website & Content';

    protected static ?string $navigationParentItem = 'Website pages';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Menu link';

    protected static ?string $recordTitleAttribute = 'url';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Select::make('location')->options(Menu::LOCATIONS)->required()->default('header')->live()->native(false),
                Select::make('parent_id')->label('Inside dropdown of')->options(fn ($get) => MenuItem::where('location', $get('location'))->whereNull('parent_id')->get()->mapWithKeys(fn ($m) => [$m->id => $m->tr('label', 'en')]))->placeholder('— top level —')->live()->native(false),
                TextInput::make('url')->required()->placeholder('/services or https://…')->helperText('Use /page-slug for internal pages.'),
            ]),
            Fields::text('label', 'Label', true),
            Fields::text('description', 'Small description (dropdown menus)'),
            Select::make('source')->label('Fill this dropdown automatically')->native(false)
                ->options(['products' => 'Products: one column per product category, updated when products change', 'tools' => 'Tools: products in a category shown in the Tools menu'])
                ->placeholder('No, I add the sub-items by hand')
                ->visible(fn ($get) => $get('location') === 'header' && ! $get('parent_id')),
            Section::make('Mega menu')
                ->description('For items inside a header dropdown. Items with the same category share a column; items without a category go in the highlighted column on the right.')
                ->visible(fn ($get) => $get('location') === 'header' && $get('parent_id'))
                ->schema([
                    Select::make('icon')->searchable()->native(false)->allowHtml()
                        ->options(collect(MegaMenuDefaults::ICONS)->mapWithKeys(fn ($i) => [$i => '<span style="display:inline-flex;align-items:center;gap:.5rem">'.svg('heroicon-o-'.$i, '', ['style' => 'width:18px;height:18px'])->toHtml().e($i).'</span>'])->all()),
                    Fields::text('group', 'Category (column heading)'),
                    Fields::text('badge', 'Badge, e.g. New or Popular (optional)'),
                ]),
            Grid::make(3)->schema([Toggle::make('new_tab')->label('Open in new tab'), Toggle::make('is_active')->label('Visible')->default(true), TextInput::make('sort')->numeric()->default(0)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->state(fn ($record) => ($record->parent_id ? '↳ ' : '').$record->tr('label', 'en'))->description(fn ($record) => $record->tr('label', 'bn')),
                TextColumn::make('group')->label('Category')->state(fn ($record) => $record->tr('group', 'en'))->toggleable(),
                TextColumn::make('url'),
                TextColumn::make('location')->badge(),
                IconColumn::make('is_active')->boolean()->label('Visible'),
            ])
            ->filters([
                SelectFilter::make('location')->options(Menu::LOCATIONS),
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
            'index' => Pages\ListMenuItems::route('/'),
            'create' => Pages\CreateMenuItem::route('/create'),
            'edit' => Pages\EditMenuItem::route('/{record}/edit'),
        ];
    }
}
