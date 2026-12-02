<?php

namespace App\Filament\Resources\Segments;

use App\Models\Contact;
use App\Models\Product;
use App\Models\Segment;
use App\Services\Marketing\Audience;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Saved audiences for campaigns, e.g. "Bought Payroll Excel" or "No purchase in 6 months". */
class SegmentResource extends Resource
{
    protected static ?string $model = Segment::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-funnel';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach Hub';

    protected static ?string $navigationParentItem = 'Contacts';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->schema([
                TextInput::make('name')->required()->maxLength(120)->placeholder('Bought Payroll Excel, Bangla'),
            ]),
            Section::make('Who is in it')->columnSpanFull()->description('Every rule you fill narrows the list. Unsubscribed people are always left out.')->schema([
                Radio::make('rules.consent')->label('Permission')->default('opted_in')->live()->options([
                    'opted_in' => 'Only people who agreed to get offers (newsletter, order form tick, import marked as agreed)',
                    'customers' => 'Also customers who bought and did not unsubscribe (for news about what they bought: updates, renewals)',
                ]),
                Grid::make(2)->schema([
                    Select::make('rules.who')->label('Came from (any of)')->multiple()->options(Contact::SOURCES)->live(),
                    Select::make('rules.locale')->label('Language')->options(['bn' => 'বাংলা', 'en' => 'English'])->placeholder('Both')->live(),
                    Select::make('rules.tags')->label('Has a tag (any of)')->multiple()->options(fn () => Contact::allTags())->live(),
                    Select::make('rules.exclude_tags')->label('Leave out tags')->multiple()->options(fn () => Contact::allTags())->live(),
                ]),
                Grid::make(3)->schema([
                    Select::make('rules.products')->label('Bought (any of)')->multiple()->searchable()->live()
                        ->options(fn () => Product::orderBy('sort')->get()->mapWithKeys(fn ($p) => [$p->id => $p->tr('name', 'en')])),
                    Select::make('rules.bought')->label('Bought anything')->options(['yes' => 'Yes, customers only', 'no' => 'No, not yet customers'])->placeholder('Doesn\'t matter')->live(),
                    TextInput::make('rules.no_order_days')->label('No purchase for at least (days)')->numeric()->minValue(1)->live(onBlur: true),
                ]),
                Placeholder::make('count')->label('People in this segment now')->content(function (Get $get) {
                    $rules = (array) $get('rules');
                    $a = app(Audience::class);

                    return number_format($a->query($rules, 'email')->count()).' by e-mail · '.number_format($a->query($rules, 'sms')->count()).' by SMS / WhatsApp';
                }),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email_count')->label('E-mail')->state(fn (Segment $s) => number_format($s->size('email'))),
                TextColumn::make('sms_count')->label('SMS / WhatsApp')->state(fn (Segment $s) => number_format($s->size('sms'))),
                TextColumn::make('broadcasts_count')->counts('broadcasts')->label('Campaigns'),
                TextColumn::make('updated_at')->label('Changed')->since(),
            ])
            ->recordActions([Actions\EditAction::make()])
            ->toolbarActions([Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSegments::route('/'),
            'create' => Pages\CreateSegment::route('/create'),
            'edit' => Pages\EditSegment::route('/{record}/edit'),
        ];
    }
}
