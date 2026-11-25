<?php

namespace App\Filament\Resources\Posts;

use App\Models\Post;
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

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Blog post';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Section::make()->schema([
                    Fields::text('title', 'Title', true),
                    Fields::textarea('excerpt', 'Summary', false, 2),
                    Fields::rich('body', 'Article'),
                ])->columnSpan(2),
                Section::make()->schema([
                    Fields::slug(),
                    Select::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])->default('draft')->required()->native(false),
                    DateTimePicker::make('published_at')->default(now()),
                    Select::make('category_id')->relationship('category', 'slug')->getOptionLabelFromRecordUsing(fn ($record) => $record->tr('name', 'en'))->preload(),
                    Select::make('author_id')->relationship('author', 'name')->default(fn () => auth()->id()),
                    Fields::image('cover', 'Cover image', 'blog'),
                    TagsInput::make('tags'),
                ])->columnSpan(1),
            ])->columnSpanFull(),
            Fields::seo(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover')->disk('public_uploads')->label(''),                TextColumn::make('title')->label('Title')->formatStateUsing(fn ($record) => $record->tr('title', 'en'))->description(fn ($record) => $record->tr('title', 'bn'))->searchable(query: fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))->wrap(),
                TextColumn::make('category.slug')->label('Category'),
                TextColumn::make('status')->badge()->color(fn ($state) => $state === 'published' ? 'success' : 'gray'),
                TextColumn::make('published_at')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published']),
            ])
            ->recordActions([
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])->defaultSort('published_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
