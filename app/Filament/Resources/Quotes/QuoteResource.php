<?php

namespace App\Filament\Resources\Quotes;

use App\Models\Lead;
use App\Models\Quote;
use App\Services\Quotes;
use App\Support\AdminCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Throwable;
use UnitEnum;

class QuoteResource extends Resource
{
    protected static ?string $model = Quote::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?string $navigationParentItem = 'Service orders';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Quotations';

    protected static ?string $modelLabel = 'Quotation';

    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Customer')->columnSpanFull()->schema([
                Select::make('lead_id')->label('From lead')->relationship('lead', 'name')->searchable()->preload()->live()
                    ->getOptionLabelFromRecordUsing(fn (Lead $l) => trim($l->name.($l->company ? ' · '.$l->company : '').($l->phone ? ' · '.$l->phone : '')))
                    ->afterStateUpdated(function ($state, Set $set, Get $get) {
                        if ($lead = Lead::find($state)) {
                            foreach (['customer_name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone, 'company' => $lead->company] as $k => $v) {
                                $get($k) ?: $set($k, $v);
                            }
                            $get('title') ?: $set('title', $lead->service_interest);
                            $lead->locale && $set('locale', $lead->locale === 'en' ? 'en' : 'bn');
                        }
                    })
                    ->helperText('Fills the details below and keeps the lead\'s history up to date.'),
                Grid::make(4)->schema([
                    TextInput::make('customer_name')->label('Name')->required(),
                    TextInput::make('company'),
                    TextInput::make('email')->email()->required()->helperText('The quotation link is sent here.'),
                    TextInput::make('phone')->tel(),
                ]),
                Textarea::make('address')->rows(2),
            ]),
            Section::make('Quotation')->columnSpanFull()->schema([
                Grid::make(3)->schema([
                    TextInput::make('title')->label('Project title')->required()->maxLength(190)->columnSpan(2)->placeholder('Business website with online booking'),
                    ToggleButtons::make('locale')->label('Language')->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn')->inline()->required()->live()
                        ->afterStateUpdated(function ($state, $old, Set $set, Get $get) {
                            // Swap the standard terms to the new language unless they were edited.
                            if (trim((string) $get('terms')) === trim((string) t(setting('payment.quote_terms'), $old))) {
                                $set('terms', t(setting('payment.quote_terms'), $state));
                            }
                        }),
                ]),
                Textarea::make('intro')->label('Opening note (optional)')->rows(3)->placeholder('Thank you for the meeting. Below is the scope and price we discussed.'),
                Repeater::make('items')->label('Line items')->required()->minItems(1)->defaultItems(1)->reorderable()->live(debounce: 500)
                    ->schema([
                        Grid::make(12)->schema([
                            TextInput::make('description')->label('Item')->required()->columnSpan(6),
                            TextInput::make('qty')->label('Qty')->numeric()->default(1)->minValue(0)->required()->columnSpan(2),
                            TextInput::make('price')->label('Price (৳)')->numeric()->minValue(0)->required()->columnSpan(4),
                        ]),
                        Textarea::make('details')->label('What is included (optional)')->rows(2),
                    ])->itemLabel(fn (array $state) => $state['description'] ?? null)->collapsible()->addActionLabel('Add item'),
                Grid::make(4)->schema([
                    TextInput::make('discount')->label('Discount (৳)')->numeric()->minValue(0)->default(0)->live(debounce: 500),
                    TextInput::make('tax_percent')->label('VAT (%)')->numeric()->minValue(0)->maxValue(50)->default(fn () => (float) setting('payment.quote_vat', 0))->live(debounce: 500),
                    TextInput::make('deposit_percent')->label('Advance (%)')->numeric()->minValue(0)->maxValue(100)->default(fn () => (int) setting('payment.quote_deposit', 50))
                        ->helperText('Paid first to start. 0 or 100 = pay in full.'),
                    DatePicker::make('valid_until')->label('Valid until')->native(false)->default(fn () => now()->addDays((int) setting('payment.quote_valid_days', 14))),
                ]),
                Placeholder::make('totals')->hiddenLabel()->content(fn (Get $get) => self::totals($get)),
                Textarea::make('terms')->rows(6)->default(fn () => t(setting('payment.quote_terms'), 'bn')),
            ]),
        ]);
    }

    protected static function totals(Get $get): HtmlString
    {
        $q = new Quote(['items' => array_values((array) $get('items')), 'discount' => (float) $get('discount'), 'tax_percent' => (float) $get('tax_percent')]);
        $q->calculate();
        $dep = (int) $get('deposit_percent');

        return new HtmlString('<div style="display:flex;gap:2rem;flex-wrap:wrap;font-size:.95rem">'
            .'<span>Subtotal <b>'.e(money($q->subtotal)).'</b></span>'
            .((float) $q->tax > 0 ? '<span>VAT <b>'.e(money($q->tax)).'</b></span>' : '')
            .'<span>Total <b style="font-size:1.1rem">'.e(money($q->total)).'</b></span>'
            .($dep > 0 && $dep < 100 ? '<span>Advance <b>'.e(money(round($q->total * $dep / 100, 2))).'</b></span>' : '')
            .'</div>');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->searchable()->weight('medium')->description(fn (Quote $r) => $r->created_at?->format('d M Y')),
                TextColumn::make('title')->searchable(['title', 'customer_name', 'company', 'email', 'phone'])->wrap()->limit(60)
                    ->description(fn (Quote $r) => trim($r->customer_name.($r->company ? ' · '.$r->company : ''))),
                TextColumn::make('total')->money('BDT')->sortable()->alignEnd(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Quote::STATUSES[$state] ?? $state)->color(fn ($state) => Quote::statusColor($state)),
                TextColumn::make('paid')->label('Paid')->state(fn (Quote $r) => $r->status === 'accepted' ? $r->paid() : null)->money('BDT')->placeholder('—')->alignEnd(),
                TextColumn::make('valid_until')->label('Valid until')->date('d M Y')->sortable()
                    ->color(fn (Quote $r) => $r->isExpired() ? 'danger' : null),
            ])
            ->filters([SelectFilter::make('status')->options(Quote::STATUSES)])
            ->recordActions([
                ActionGroup::make([
                    self::sendAction(),
                    self::whatsappAction(),
                    Action::make('open')->label('Open customer page')->icon('heroicon-o-arrow-top-right-on-square')->url(fn (Quote $r) => $r->url(), true),
                    self::copyAction(),
                    EditAction::make(),
                    DeleteAction::make()->visible(fn (Quote $r) => ! $r->orders()->where('payment_status', 'paid')->exists()),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function sendAction(): Action
    {
        return Action::make('send')->label(fn (Quote $r) => $r->sent_at ? 'Send again' : 'Send by e-mail')->icon('heroicon-o-paper-airplane')->color('primary')
            ->requiresConfirmation()->modalDescription(fn (Quote $r) => 'The customer gets an e-mail at '.$r->email.' with a link to read, accept and pay.')
            ->visible(fn (Quote $r) => in_array($r->status, ['draft', 'sent', 'viewed', 'expired'], true) && $r->email)
            ->action(function (Quote $record, Quotes $quotes) {
                try {
                    $quotes->send($record);
                    Notification::make()->title('Quotation sent to '.$record->email)->success()->send();
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->title('Could not send the e-mail')->body('Check Settings → Mail. '.$e->getMessage())->danger()->send();
                }
            });
    }

    public static function whatsappAction(): Action
    {
        return Action::make('whatsapp')->label('Share on WhatsApp')->icon('heroicon-o-chat-bubble-left-ellipsis')->color('success')
            ->visible(fn (Quote $r) => $r->phone && $r->status !== 'draft')
            ->url(fn (Quote $r) => 'https://wa.me/'.preg_replace('/^0/', '880', preg_replace('/\D/', '', (string) $r->phone)).'?text='
                .rawurlencode(__('site.quote.mail_subject', ['number' => $r->number, 'title' => $r->title], $r->locale)."\n".$r->url()), true);
    }

    public static function copyAction(): Action
    {
        return Action::make('copy')->label('Duplicate')->icon('heroicon-o-document-duplicate')
            ->action(function (Quote $record) {
                $new = $record->replicate(['number', 'token', 'status', 'sent_at', 'viewed_at', 'accepted_at', 'declined_at', 'decline_reason']);
                $new->fill(['status' => 'draft', 'valid_until' => now()->addDays((int) setting('payment.quote_valid_days', 14)), 'created_by' => auth()->id()])->save();
                redirect(self::getUrl('edit', ['record' => $new]));
            });
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AdminCache::remember('badge:'.static::class, fn () => Quote::where('status', 'viewed')->count());

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Opened by the customer, waiting for a reply';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuotes::route('/'),
            'create' => Pages\CreateQuote::route('/create'),
            'edit' => Pages\EditQuote::route('/{record}/edit'),
        ];
    }
}
