<?php

namespace App\Filament\Resources\Campaigns;

use App\Models\Campaign;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|UnitEnum|null $navigationGroup = 'Ads & tracking';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'Ad campaign';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Campaign')->columnSpanFull()
                ->description('Use the same utm_campaign value in your ad links, e.g. geckox.net/landing-page?utm_source=facebook&utm_campaign=nov-ecom')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('name')->required()->placeholder('November e-commerce'),
                        TextInput::make('utm_campaign')->label('utm_campaign value')->required()->alphaDash()->placeholder('nov-ecom'),
                        Select::make('platform')->options(['meta' => 'Facebook / Instagram', 'google' => 'Google Ads', 'tiktok' => 'TikTok', 'other' => 'Other'])
                            ->default('meta')->native(false)->selectablePlaceholder(false),
                        Select::make('status')->options(['planned' => 'Planned', 'active' => 'Active', 'paused' => 'Paused', 'ended' => 'Ended'])
                            ->default('active')->native(false)->selectablePlaceholder(false),
                    ]),
                ]),
            Section::make('Landing page, budget and dates')->columnSpanFull()->schema([
                Grid::make(['default' => 1, 'md' => 2, 'xl' => 4])->schema([
                    Select::make('page_id')->label('Landing page')->relationship('page', 'slug')
                        ->getOptionLabelFromRecordUsing(fn ($record) => '/'.ltrim((string) $record->slug, '/'))
                        ->searchable()->preload()->placeholder('Choose a page'),
                    TextInput::make('budget')->numeric()->minValue(0)->prefix('৳'),
                    DatePicker::make('starts_on')->label('Starts on')->native(false)->displayFormat('d M Y'),
                    DatePicker::make('ends_on')->label('Ends on')->native(false)->displayFormat('d M Y')->afterOrEqual('starts_on'),
                ]),
                Textarea::make('notes')->rows(3)->columnSpanFull(),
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
                    ->modalContent(fn ($record) => new HtmlString('<code style="word-break:break-all">'.e(url($record->page?->slug ?? '/').'?utm_source='.$record->platform.'&utm_medium=paid&utm_campaign='.$record->utm_campaign).'</code>')),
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
