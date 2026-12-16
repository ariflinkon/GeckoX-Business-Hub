<?php

namespace App\Filament\Resources\PopupCampaigns;

use App\Filament\Support\Fields;
use App\Models\Coupon;
use App\Models\PopupCampaign;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Sales & Orders → Coupons → Popup campaigns: promotional popups on the website (centre modal, slide-in or top bar), each
 * usually tied to a coupon the visitor can copy or have applied to checkout in one click.
 */
class PopupCampaignResource extends Resource
{
    protected static ?string $model = PopupCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?string $navigationParentItem = 'Coupons';

    protected static ?int $navigationSort = 31;

    protected static ?string $navigationLabel = 'Popup campaigns';

    protected static ?string $modelLabel = 'Popup campaign';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Popup')->schema([
                Grid::make(3)->schema([
                    TextInput::make('name')->label('Campaign name (internal)')->required()->maxLength(120)->placeholder('Eid offer 2027'),
                    ToggleButtons::make('style')->options(PopupCampaign::STYLES)->default('modal')->required()->inline()->columnSpan(2),
                ]),
                Fields::text('heading', 'Heading', true),
                Fields::textarea('body', 'Text', false, 2),
                Grid::make(3)->schema([
                    Select::make('coupon_id')->label('Coupon')->relationship('coupon', 'code')->searchable()->preload()->live()
                        ->helperText('Shown as a code the visitor can copy, or applied for them.'),
                    ToggleButtons::make('coupon_action')->label('Coupon button')->inline()->default('copy')
                        ->options(['copy' => 'Copy the code', 'apply' => 'Apply it to checkout'])
                        ->visible(fn (Get $get) => filled($get('coupon_id'))),
                    TextInput::make('button_url')->label('Button link')->placeholder('/products')->maxLength(500)
                        ->helperText('Where the button goes. With "Apply", the coupon is saved first, then the visitor lands here.'),
                ]),
                Fields::text('button_label', 'Button text'),
                Fields::image('image', 'Image (optional)', 'popups')->columnSpanFull(),
            ]),
            Section::make('When it shows')->columns(2)->schema([
                Select::make('trigger')->options(PopupCampaign::TRIGGERS)->default('delay')->required()->native(false)->live(),
                TextInput::make('delay_seconds')->label('Delay (seconds)')->numeric()->minValue(0)->maxValue(600)->default(5)
                    ->visible(fn (Get $get) => $get('trigger') === 'delay'),
                TextInput::make('scroll_percent')->label('After scrolling (% of the page)')->numeric()->minValue(5)->maxValue(100)->default(50)
                    ->visible(fn (Get $get) => $get('trigger') === 'scroll'),
                TagsInput::make('pages')->label('Only on these pages')->placeholder('/, /products*, /technology')
                    ->helperText('Empty = every page. Use * for "and everything under it".'),
                TagsInput::make('exclude_pages')->label('Never on these pages')->placeholder('/checkout*, /account*'),
                Select::make('audience')->options(['all' => 'Everyone', 'guests' => 'Visitors who are not signed in', 'customers' => 'Signed-in customers'])->default('all')->required()->native(false),
                Select::make('devices')->options(['all' => 'Computers and phones', 'desktop' => 'Computers only', 'mobile' => 'Phones only'])->default('all')->required()->native(false),
                Select::make('frequency')->label('How often')->options(PopupCampaign::FREQUENCIES)->default('days')->required()->native(false)->live(),
                TextInput::make('frequency_days')->label('Show again after (days)')->numeric()->minValue(1)->default(3)
                    ->visible(fn (Get $get) => $get('frequency') === 'days'),
                DateTimePicker::make('starts_at')->label('Starts'),
                DateTimePicker::make('ends_at')->label('Ends')->after('starts_at'),
                TextInput::make('priority')->numeric()->default(0)->helperText('When several popups fit a page, the highest shows.'),
                Toggle::make('is_active')->label('Active')->default(true)->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('priority', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->weight('bold')->description(fn (PopupCampaign $p) => $p->tr('heading', 'en')),
                TextColumn::make('style')->badge()->formatStateUsing(fn ($state) => PopupCampaign::STYLES[$state] ?? $state),
                TextColumn::make('coupon.code')->label('Coupon')->placeholder('—')->copyable(),
                TextColumn::make('trigger')->formatStateUsing(fn ($state, PopupCampaign $p) => match ($state) {
                    'delay' => 'After '.$p->delay_seconds.'s', 'scroll' => 'At '.$p->scroll_percent.'% scroll', 'exit' => 'Exit intent', default => 'On load',
                }),
                TextColumn::make('views')->numeric()->sortable(),
                TextColumn::make('clicks')->numeric()->sortable()
                    ->description(fn (PopupCampaign $p) => $p->views ? round($p->clicks / $p->views * 100, 1).'% click rate' : null),
                TextColumn::make('ends_at')->label('Ends')->dateTime('d M Y')->placeholder('—'),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->recordActions([Actions\EditAction::make(), Actions\ReplicateAction::make()->label('Duplicate')->excludeAttributes(['views', 'clicks'])])
            ->toolbarActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPopupCampaigns::route('/'),
            'create' => Pages\CreatePopupCampaign::route('/create'),
            'edit' => Pages\EditPopupCampaign::route('/{record}/edit'),
        ];
    }
}
