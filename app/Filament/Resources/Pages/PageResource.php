<?php

namespace App\Filament\Resources\Pages;

use App\Models\Page;
use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Website pages';

    protected static ?string $modelLabel = 'Page';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('page')->tabs([
                Tab::make('Content')->icon('heroicon-o-squares-plus')->schema([
                    Fields::text('title', 'Page title', true),
                    \Filament\Forms\Components\Builder::make('blocks')->label('Page sections')
                        ->blocks(\App\Filament\Support\PageBlocks::all())
                        ->blockNumbers(false)->collapsible()->collapsed()->cloneable()->reorderableWithButtons()
                        ->addActionLabel('Add a section')->columnSpanFull(),
                ]),
                Tab::make('Settings')->icon('heroicon-o-cog-6-tooth')->schema([
                    Grid::make(3)->schema([
                        Fields::slug(),
                        Select::make('layout')->options(['default' => 'Standard (header + footer)', 'landing' => 'Landing page (minimal header, for ads)', 'blank' => 'Blank (no header/footer)'])->default('default')->required()->native(false),
                        Select::make('status')->options(['published' => 'Published', 'draft' => 'Draft (only admins can see it)'])->default('published')->required()->native(false),
                    ]),
                    Toggle::make('is_home')->label('Use as homepage'),
                    Textarea::make('custom_head')->label('Extra <head> code for this page only')->rows(3)->helperText('E.g. a page-specific pixel event. Runs on this page only.'),
                    Textarea::make('custom_css')->label('Extra CSS for this page')->rows(3),
                ]),
                Tab::make('SEO')->icon('heroicon-o-magnifying-glass')->schema([
                    Fields::text('seo.title', 'Meta title'),
                    Fields::textarea('seo.description', 'Meta description', false, 2),
                    Fields::image('seo.og_image', 'Share image (1200×630)', 'og'),
                    Toggle::make('seo.noindex')->label('Hide from Google (noindex)'),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->formatStateUsing(fn ($record) => $record->tr('title', 'en'))->description(fn ($record) => $record->tr('title', 'bn'))->searchable(query: fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))->wrap(),
                TextColumn::make('slug')->formatStateUsing(fn ($state, $record) => $record->is_home ? '/ (home)' : '/'.$state)->url(fn ($record) => $record->url(), true)->color('primary'),
                TextColumn::make('layout')->badge(),
                TextColumn::make('status')->badge()->color(fn ($state) => $state === 'published' ? 'success' : 'gray'),
                TextColumn::make('updated_at')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['published' => 'Published', 'draft' => 'Draft']),
                SelectFilter::make('layout')->options(['default' => 'Standard', 'landing' => 'Landing', 'blank' => 'Blank']),
            ])
            ->recordActions([
                Actions\Action::make('view')->icon('heroicon-o-arrow-top-right-on-square')->url(fn ($record) => $record->url(), true),
                Actions\ReplicateAction::make()->label('Duplicate')->mutateRecordDataUsing(function (array $data) { $data['slug'] .= '-copy-'.rand(100, 999); $data['is_home'] = false; $data['status'] = 'draft'; return $data; }),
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
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
