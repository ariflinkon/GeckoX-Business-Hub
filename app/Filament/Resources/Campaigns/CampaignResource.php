<?php

namespace App\Filament\Resources\Campaigns;

use App\Models\Campaign;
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

class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Marketing';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Ad campaign';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->description('Track an ad campaign. Use the same utm_campaign value in your ad links, e.g. https://geckox.net/landing-page?utm_source=facebook&utm_campaign=nov-ecom')->schema([
                Grid::make(3)->schema([
                    TextInput::make('name')->required(),
                    Select::make('platform')->options(['meta' => 'Meta (Facebook/Instagram)', 'google' => 'Google Ads', 'tiktok' => 'TikTok', 'other' => 'Other'])->default('meta')->native(false),
                    TextInput::make('utm_campaign')->label('utm_campaign value')->required()->alphaDash(),
                ]),
                Grid::make(4)->schema([
                    Select::make('page_id')->label('Landing page')->relationship('page', 'slug')->searchable()->preload(),
                    TextInput::make('budget')->numeric()->prefix('৳'),
                    DatePicker::make('starts_on'), DatePicker::make('ends_on'),
                ]),
                Select::make('status')->options(['planned' => 'Planned', 'active' => 'Active', 'paused' => 'Paused', 'ended' => 'Ended'])->default('active')->native(false),
                Textarea::make('notes')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->description(fn ($record) => $record->utm_campaign)->searchable(),
                TextColumn::make('platform')->badge(),
                TextColumn::make('leads')->label('Leads')->state(fn ($record) => $record->leadCount()),
                TextColumn::make('sales')->label('Paid orders')->state(fn ($record) => $record->paidOrders()->count()),
                TextColumn::make('revenue')->label('Revenue')->state(fn ($record) => '৳'.number_format((float) $record->paidOrders()->sum('amount'))),
                TextColumn::make('budget')->money('BDT'),
                TextColumn::make('status')->badge(),
            ])
            ->filters([

            ])
            ->recordActions([
                Actions\Action::make('link')->label('Ad link')->icon('heroicon-o-link')->color('gray')
                    ->modalHeading('Link to use in your ads')->modalSubmitAction(false)
                    ->modalContent(fn ($record) => new \Illuminate\Support\HtmlString('<code style="word-break:break-all">'.e(url($record->page?->slug ?? '/').'?utm_source='.$record->platform.'&utm_medium=paid&utm_campaign='.$record->utm_campaign).'</code>')),
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCampaigns::route('/'),
            'create' => Pages\CreateCampaign::route('/create'),
            'edit' => Pages\EditCampaign::route('/{record}/edit'),
        ];
    }
}
