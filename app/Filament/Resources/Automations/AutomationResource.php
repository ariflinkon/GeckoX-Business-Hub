<?php

namespace App\Filament\Resources\Automations;

use App\Filament\Resources\Broadcasts\RelationManagers\RecipientsRelationManager;
use App\Filament\Support\Fields;
use App\Filament\Support\TemplateFields;
use App\Models\Automation;
use App\Models\Product;
use App\Services\Marketing\Campaigns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Messages that go out by themselves on any channel, from a template: after payment, renewal and trial reminders, welcome, win back … */
class AutomationResource extends Resource
{
    protected static ?string $model = Automation::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach';

    protected static ?string $navigationParentItem = 'Campaigns';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->schema([
                Grid::make(3)->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    Select::make('trigger')->label('When')->options(Automation::TRIGGERS)->required()->live(),
                    TextInput::make('delay_days')->label(fn (Get $get) => match (true) {
                        $get('trigger') === 'win_back' => 'Days without a purchase',
                        in_array($get('trigger'), Automation::DAYS_BEFORE, true) => 'Days before the end',
                        default => 'Days after',
                    })->numeric()->minValue(0)->default(0)->required()
                        ->helperText(fn (Get $get) => match ($get('trigger')) {
                            'welcome' => '0 = right after they join.',
                            'after_purchase' => 'E.g. 0 for the payment confirmation (right after payment), 1 for setup tips, 14 for a review request.',
                            'win_back' => 'E.g. 120. Sent once per quiet spell; a new purchase starts a new one.',
                            'trial_started' => '0 = as soon as the trial shows up from the License Panel.',
                            'trial_expiring', 'license_expiring' => 'E.g. 7, 3 or 1. Make one automation per reminder.',
                            'trial_expired', 'license_expired' => 'Days after it ended, e.g. 1.',
                            'lead_follow_up' => 'Days after the enquiry, while it is still New or Contacted.',
                            'quote_follow_up' => 'Days after the quotation was sent, while it is not accepted or declined.',
                            default => null,
                        }),
                ]),
                Grid::make(3)->schema([
                    ToggleButtons::make('channel')->label('Channel')->options(Campaigns::CHANNELS)->inline()->required()->live()
                        ->default(fn () => array_key_exists((string) request()->query('channel'), Campaigns::CHANNELS) ? request()->query('channel') : 'email')
                        ->disabledOn('edit')
                        ->icons(['email' => 'heroicon-o-envelope', 'sms' => 'heroicon-o-chat-bubble-left', 'whatsapp' => 'heroicon-o-chat-bubble-left-right']),
                    Select::make('product_id')->label('Only for this product')->placeholder('Any product')->visible(fn (Get $get) => $get('trigger') === 'after_purchase')
                        ->options(fn () => Product::orderBy('sort')->get()->mapWithKeys(fn ($p) => [$p->id => $p->tr('name', 'en')])),
                    Toggle::make('is_active')->label('On')->inline(false)
                        ->helperText('Only people who join, buy or go quiet after you switch it on get it; nobody from before.'),
                ]),
            ]),
            Section::make('Template')->columnSpanFull()
                ->description('Placeholders: {name} (first name), {full_name}, {email}, {coupon}; for licenses, trials and orders also {product}, {category}, {date}, {days}, {link}; after a purchase {order_number} and {amount}. Right after payment and before a license or trial ends, texts go out as service notices.')
                ->schema([TemplateFields::make()]),
            Section::make('E-mail')->columnSpanFull()->visible(fn (Get $get) => $get('channel') === 'email')
                ->description('An unsubscribe link is added at the bottom.')->schema([
                    Fields::text('subject', 'Subject', true),
                    Fields::rich('body', 'Message'),
                ]),
            Section::make('Text')->columnSpanFull()->visible(fn (Get $get) => in_array($get('channel'), ['sms', 'whatsapp'], true))->schema([
                TemplateFields::text(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (Automation $a) => Automation::TRIGGERS[$a->trigger] ?? $a->trigger),
                TextColumn::make('delay_days')->label('Timing')->formatStateUsing(fn (int $state, Automation $a) => match (true) {
                    $a->trigger === 'win_back' => "after {$state} quiet days",
                    in_array($a->trigger, Automation::DAYS_BEFORE, true) => "{$state} days before",
                    default => $state ? "{$state} days after" : 'right away',
                }),
                TextColumn::make('template')->label('Template')->placeholder('Own text')->toggleable()
                    ->formatStateUsing(fn (?string $state, Automation $a) => $state ? (collect(TemplateFields::options($a->channel))->collapse()[$state] ?? $state) : null),
                TextColumn::make('channel')->badge()->formatStateUsing(fn (string $state) => Campaigns::CHANNELS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'email' => 'info', 'whatsapp' => 'success', default => 'gray'
                    }),
                TextColumn::make('sent')->label('Sent')->alignEnd()->state(fn (Automation $a) => number_format($a->messages()->where('status', 'sent')->count())),
                TextColumn::make('opened')->label('Opened')->alignEnd()->state(function (Automation $a) {
                    $sent = $a->messages()->where('status', 'sent')->count();

                    return $a->channel === 'email' && $sent ? round($a->messages()->whereNotNull('opened_at')->count() * 100 / $sent).'%' : '—';
                }),
                TextColumn::make('clicked')->label('Clicked')->alignEnd()->state(function (Automation $a) {
                    $sent = $a->messages()->where('status', 'sent')->count();

                    return $sent ? round($a->messages()->whereNotNull('clicked_at')->count() * 100 / $sent).'%' : '—';
                }),
                TextColumn::make('bought')->label('Bought')->alignEnd()->tooltip('Paid orders within a few days of the message')
                    ->state(fn (Automation $a) => number_format($a->messages()->whereNotNull('order_id')->count())),
                ToggleColumn::make('is_active')->label('On'),
            ])
            ->recordActions([EditAction::make(), self::testAction()])
            ->emptyStateHeading('No automations');
    }

    public static function testAction(): Action
    {
        return Action::make('test')->label('Send test')->icon('heroicon-o-beaker')->color('gray')
            ->schema(fn (Automation $record) => [TextInput::make('to')->label($record->channel === 'email' ? 'E-mail' : 'Phone number')->required()
                ->default(fn () => $record->channel === 'email' ? auth()->user()?->email : auth()->user()?->phone)])
            ->action(function (Automation $record, array $data, Campaigns $campaigns) {
                $r = $campaigns->test($record, $data['to']);
                $r['ok'] ? Notification::make()->title('Test sent to '.$data['to'])->success()->send()
                    : Notification::make()->title('Test not sent')->body($r['error'] ?? '')->danger()->send();
            });
    }

    public static function getRelations(): array
    {
        return [RecipientsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAutomations::route('/'),
            'create' => Pages\CreateAutomation::route('/create'),
            'edit' => Pages\EditAutomation::route('/{record}/edit'),
        ];
    }
}
