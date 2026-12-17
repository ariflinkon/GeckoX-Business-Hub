<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Automation;
use App\Models\Broadcast;
use App\Models\CheckoutCart;
use App\Models\MarketingMessage;
use App\Models\SmsDevice;
use App\Models\SmsMessage;
use App\Services\Marketing\Sender;
use App\Services\Reports as ReportData;
use App\Support\Sheets\Sheet;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Outreach → Reports → Message log: one log per channel (WhatsApp, SMS, e-mail) behind a switch. Each row is one message: who it
 * went to, whether it was delivered / seen (WhatsApp blue ticks) or opened (e-mail), whether its tracked link was clicked
 * and whether the person bought afterwards. Every filter also drives the numbers at the top and the export.
 */
class MessageReports extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Message log';

    protected static ?string $title = 'Message log';

    protected static ?string $slug = 'outreach-message-log';

    /** Opened from Outreach → Reports ("Message log"), so it has no menu item of its own. */
    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.message-reports';

    public const CHANNELS = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'E-mail'];

    public const STATUSES = ['waiting' => 'Waiting', 'sent' => 'Sent', 'delivered' => 'Delivered', 'seen' => 'Seen', 'failed' => 'Failed', 'cancelled' => 'Cancelled'];

    public const EMAIL_STATUSES = ['waiting' => 'Waiting', 'sent' => 'Sent', 'opened' => 'Opened', 'failed' => 'Failed', 'skipped' => 'Skipped'];

    public const SOURCES = ['campaign' => 'Campaign', 'automation' => 'Automation', 'cart' => 'Cart reminder', 'manual' => 'Sent by hand', 'service' => 'Service notice'];

    #[Url]
    public string $channel = 'whatsapp';

    #[Url]
    public string $range = '30d';

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function ranges(): array
    {
        return ['today' => 'Today', '7d' => 'Last 7 days'] + ReportData::RANGES + ['all' => 'All time', 'custom' => 'Custom dates'];
    }

    public function updatedChannel(): void
    {
        $this->channel = array_key_exists($this->channel, self::CHANNELS) ? $this->channel : 'whatsapp';
        $this->resetTable();
    }

    public function updatedRange(): void
    {
        $this->range = array_key_exists($this->range, self::ranges()) ? $this->range : '30d';
        $this->resetTable();
    }

    public function updatedFrom(): void
    {
        $this->resetTable();
    }

    public function updatedTo(): void
    {
        $this->resetTable();
    }

    /** @return array{0:?CarbonImmutable,1:?CarbonImmutable} */
    public function period(): array
    {
        return self::periodFor($this->range, $this->from, $this->to);
    }

    /** @return array{0:?CarbonImmutable,1:?CarbonImmutable} the start and end of a period picked in ranges() */
    public static function periodFor(string $range, ?string $from = null, ?string $to = null): array
    {
        $now = CarbonImmutable::now();
        $date = fn (?string $d) => $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? CarbonImmutable::parse($d) : null;

        return match ($range) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            '7d' => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
            'all' => [null, null],
            'custom' => [$date($from)?->startOfDay(), $date($to)?->endOfDay()],
            default => ReportData::period(array_key_exists($range, ReportData::RANGES) ? $range : '30d'),
        };
    }

    public function mount(): void
    {
        $this->updatedChannel(); // old links (?channel=all) land on WhatsApp
    }

    protected function isEmail(): bool
    {
        return $this->channel === 'email';
    }

    protected function base(): Builder
    {
        [$from, $to] = $this->period();
        $q = $this->isEmail() ? MarketingMessage::query()->where('marketing_messages.channel', 'email')
            : SmsMessage::query()->where('sms_messages.channel', $this->channel === 'sms' ? 'sms' : 'whatsapp');
        $at = $q->getModel()->getTable().'.created_at';

        return $q->when($from, fn ($q) => $q->where($at, '>=', $from))->when($to, fn ($q) => $q->where($at, '<=', $to));
    }

    /** Clicks live on what the text was sent for: a campaign message or a cart reminder (their links are tracked). */
    protected static function clicked(Builder $q, bool $yes = true): Builder
    {
        $hasClick = fn ($w) => $w->whereHasMorph('related', [MarketingMessage::class, CheckoutCart::class], fn ($m) => $m->whereNotNull('clicked_at'));

        return $yes ? $hasClick($q) : $q->whereNot($hasClick);
    }

    protected static function marketing(Builder $q, ?callable $where = null): Builder
    {
        return $q->whereHasMorph('related', [MarketingMessage::class], $where);
    }

    /** The numbers at the top follow every filter and the search, not just the channel and period. */
    public function stats(): array
    {
        $q = (isset($this->table) ? $this->getFilteredTableQuery() : null) ?? $this->base();
        $q = $q->setEagerLoads([])->reorder();
        if ($this->isEmail()) {
            $row = (clone $q)->selectRaw("count(*) as total, sum(marketing_messages.sent_at is not null) as sent,
                sum(marketing_messages.opened_at is not null) as opened, sum(marketing_messages.clicked_at is not null) as clicked,
                sum(marketing_messages.unsubscribed_at is not null) as unsubscribed, sum(marketing_messages.status = 'failed') as failed,
                sum(marketing_messages.status = 'queued') as waiting")->first();

            return array_map('intval', $row?->only(['total', 'sent', 'opened', 'clicked', 'unsubscribed', 'failed', 'waiting']) ?? []) + [
                'people' => (clone $q)->distinct()->count('marketing_messages.contact_id'),
                'bought' => (clone $q)->whereNotNull('marketing_messages.order_id')->distinct()->count('marketing_messages.order_id'),
            ];
        }
        $row = (clone $q)->selectRaw("count(*) as total,
            sum(sms_messages.sent_at is not null) as sent, sum(sms_messages.delivered_at is not null) as delivered, sum(sms_messages.read_at is not null) as seen,
            sum(sms_messages.status = 'failed') as failed, sum(sms_messages.status in ('queued','sending')) as waiting")->first();

        return [
            'total' => (int) $row?->total, 'sent' => (int) $row?->sent, 'delivered' => (int) $row?->delivered, 'seen' => (int) $row?->seen,
            'failed' => (int) $row?->failed, 'waiting' => (int) $row?->waiting, 'clicked' => self::clicked(clone $q)->count(),
            'numbers' => (clone $q)->distinct()->count('sms_messages.to'),
            'bought' => (clone $q)->whereNotNull('sms_messages.order_id')->distinct()->count('sms_messages.order_id'),
        ];
    }

    public function table(Table $table): Table
    {
        return $this->isEmail() ? $this->emailTable($table) : $this->textTable($table);
    }

    /** E-mail: every campaign and automation e-mail, with opens, clicks, unsubscribes and purchases. */
    protected function emailTable(Table $table): Table
    {
        $time = fn (string $col, string $label) => TextColumn::make($col)->label($label)->dateTime('d M, g:i a')->placeholder('—')->sortable();

        return $table
            ->query(fn () => $this->base()->with(['contact', 'broadcast', 'automation', 'order']))
            ->columns([
                TextColumn::make('contact.email')->label('E-mail')->searchable()->description(fn (MarketingMessage $m) => $m->contact?->name),
                TextColumn::make('source')->label('Sent for')->state(fn (MarketingMessage $m) => self::emailSource($m))->color('gray'),
                TextColumn::make('status')->badge()
                    ->state(fn (MarketingMessage $m) => $m->status === 'queued' ? 'waiting' : ($m->opened_at ? 'opened' : $m->status))
                    ->color(fn (string $state) => match ($state) {
                        'opened' => 'info', 'sent' => 'success', 'failed' => 'danger', 'skipped' => 'gray', default => 'warning'
                    })
                    ->description(fn (MarketingMessage $m) => in_array($m->status, ['failed', 'skipped'], true) ? $m->error : null),
                $time('sent_at', 'Sent'),
                $time('opened_at', 'Opened'),
                $time('clicked_at', 'Clicked'),
                $time('unsubscribed_at', 'Unsubscribed')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('provider')->label('Sent through')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('order.number')->label('Bought')->placeholder('—')->color('success')
                    ->description(fn (MarketingMessage $m) => $m->order ? $m->order->currency.' '.number_format((float) $m->order->amount).' · '.$m->purchased_at?->format('d M') : null)
                    ->url(fn (MarketingMessage $m) => $m->order_id ? OrderResource::getUrl('edit', ['record' => $m->order_id]) : null),
            ])
            ->filters([
                SelectFilter::make('state')->label('Status')->multiple()->options(self::EMAIL_STATUSES)
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [], fn ($q, $values) => $q->where(function ($w) use ($values) {
                        foreach ($values as $v) {
                            match ($v) {
                                'waiting' => $w->orWhere('status', 'queued'),
                                'opened' => $w->orWhereNotNull('opened_at'),
                                'sent' => $w->orWhere(fn ($x) => $x->where('status', 'sent')->whereNull('opened_at')),
                                default => $w->orWhere('status', $v),
                            };
                        }
                    }))),
                TernaryFilter::make('opened')->label('Opened')->trueLabel('Opened')->falseLabel('Not opened')
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('opened_at'), false: fn (Builder $query) => $query->whereNull('opened_at')),
                TernaryFilter::make('clicked')->label('Clicked a link')->trueLabel('Clicked')->falseLabel('Did not click')
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('clicked_at'), false: fn (Builder $query) => $query->whereNull('clicked_at')),
                TernaryFilter::make('bought')->label('Bought')->trueLabel('Bought')->falseLabel('Did not buy')
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('order_id'), false: fn (Builder $query) => $query->whereNull('order_id')),
                TernaryFilter::make('unsubscribed')->label('Unsubscribed')->trueLabel('Unsubscribed')->falseLabel('Still subscribed')
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('unsubscribed_at'), false: fn (Builder $query) => $query->whereNull('unsubscribed_at')),
                SelectFilter::make('source')->label('Sent for')->options(['campaign' => 'Campaign', 'automation' => 'Automation'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'campaign' => $query->whereNotNull('broadcast_id'), 'automation' => $query->whereNotNull('automation_id'), default => $query,
                    }),
                SelectFilter::make('campaign')->label('Campaign')->multiple()->searchable()
                    ->options(fn () => Broadcast::query()->where('channel', 'email')->latest('id')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [], fn ($q, $ids) => $q->whereIn('broadcast_id', $ids))),
                SelectFilter::make('automation')->label('Automation')->multiple()->searchable()
                    ->options(fn () => Automation::query()->where('channel', 'email')->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [], fn ($q, $ids) => $q->whereIn('automation_id', $ids))),
                SelectFilter::make('provider')->label('Sent through')->options(Sender::PROVIDERS),
                Filter::make('email')->schema([TextInput::make('email')->label('E-mail')->placeholder('name@…')])
                    ->query(fn (Builder $query, array $data) => $query->when(trim((string) ($data['email'] ?? '')), fn ($q, $e) => $q->whereHas('contact', fn ($c) => $c->where('email', 'like', '%'.$e.'%'))))
                    ->indicateUsing(fn (array $data) => filled($data['email'] ?? null) ? 'E-mail: '.$data['email'] : null),
            ])
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['md' => 2, 'xl' => 4])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No e-mails match these filters')
            ->emptyStateDescription('Campaign and automation e-mails show up here. Order and license e-mails are not counted.');
    }

    protected static function emailSource(MarketingMessage $m): string
    {
        return $m->broadcast?->name ? 'Campaign: '.$m->broadcast->name : ($m->automation?->name ? 'Automation: '.$m->automation->name : '—');
    }

    /** SMS and WhatsApp. */
    protected function textTable(Table $table): Table
    {
        $sms = $this->channel === 'sms';
        $time = fn (string $col, string $label) => TextColumn::make($col)->label($label)->dateTime('d M, g:i a')->placeholder('—')->sortable();

        return $table
            ->query(fn () => $this->base()->with(['related', 'user', 'order']))
            ->columns([
                TextColumn::make('to')->label('Number')->fontFamily('mono')->searchable()
                    ->description(fn (SmsMessage $m) => self::person($m)),
                TextColumn::make('body')->label('Message')->limit(60)->wrap()->tooltip(fn (SmsMessage $m) => $m->body)->searchable(),
                TextColumn::make('source')->label('Sent for')->state(fn (SmsMessage $m) => self::source($m))->color('gray'),
                TextColumn::make('status')->badge()
                    ->state(fn (SmsMessage $m) => $m->read_at ? 'seen' : $m->status)
                    ->color(fn (string $state) => match ($state) {
                        'seen' => 'info', 'delivered', 'sent' => 'success', 'failed' => 'danger', 'cancelled' => 'gray', default => 'warning'
                    })
                    ->description(fn (SmsMessage $m) => $m->status === 'failed' ? $m->error : null),
                $time('sent_at', 'Sent'),
                $time('delivered_at', 'Delivered'),
                $time('read_at', 'Seen')->visible(! $sms),
                TextColumn::make('clicked')->label('Clicked')->placeholder('—')
                    ->state(fn (SmsMessage $m) => $m->related instanceof MarketingMessage || $m->related instanceof CheckoutCart ? $m->related->clicked_at?->format('d M, g:i a') : null),
                TextColumn::make('order.number')->label('Bought')->placeholder('—')->color('success')
                    ->description(fn (SmsMessage $m) => $m->order ? $m->order->currency.' '.number_format((float) $m->order->amount).' · '.$m->purchased_at?->format('d M') : null)
                    ->url(fn (SmsMessage $m) => $m->order_id ? OrderResource::getUrl('edit', ['record' => $m->order_id]) : null),
            ])
            ->filters([
                SelectFilter::make('state')->label('Status')->multiple()->options(fn () => $sms ? array_diff_key(self::STATUSES, ['seen' => 1]) : self::STATUSES)
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [], fn ($q, $values) => $q->where(function ($w) use ($values) {
                        foreach ($values as $v) {
                            match ($v) {
                                'waiting' => $w->orWhereIn('status', ['queued', 'sending']),
                                'seen' => $w->orWhereNotNull('read_at'),
                                'sent', 'delivered' => $w->orWhere(fn ($x) => $x->where('status', $v)->whereNull('read_at')),
                                default => $w->orWhere('status', $v),
                            };
                        }
                    }))),
                TernaryFilter::make('clicked')->label('Clicked a link')->trueLabel('Clicked')->falseLabel('Did not click')
                    ->queries(true: fn (Builder $q) => self::clicked($q), false: fn (Builder $q) => self::clicked($q, false)),
                TernaryFilter::make('bought')->label('Bought')->trueLabel('Bought')->falseLabel('Did not buy')
                    ->queries(true: fn (Builder $q) => $q->whereNotNull('order_id'), false: fn (Builder $q) => $q->whereNull('order_id')),
                TernaryFilter::make('seen')->label('Seen (WhatsApp)')->trueLabel('Seen')->falseLabel('Not seen')->visible(! $sms)
                    ->queries(true: fn (Builder $q) => $q->whereNotNull('read_at'), false: fn (Builder $q) => $q->whereNull('read_at')),
                SelectFilter::make('source')->label('Sent for')->multiple()->options(self::SOURCES)
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [], fn ($q, $values) => $q->where(function ($w) use ($values) {
                        foreach ($values as $v) {
                            match ($v) {
                                'campaign' => $w->orWhere(fn ($x) => self::marketing($x, fn ($m) => $m->whereNotNull('broadcast_id'))),
                                'automation' => $w->orWhere(fn ($x) => self::marketing($x, fn ($m) => $m->whereNotNull('automation_id'))),
                                'cart' => $w->orWhere('related_type', (new CheckoutCart)->getMorphClass()),
                                'manual' => $w->orWhere(fn ($x) => $x->whereNull('related_type')->where('purpose', 'marketing')),
                                'service' => $w->orWhere(fn ($x) => $x->whereNull('related_type')->where('purpose', 'transactional')),
                            };
                        }
                    }))),
                SelectFilter::make('campaign')->label('Campaign')->multiple()->searchable()
                    ->options(fn () => Broadcast::query()->where('channel', $this->channel)->latest('id')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [], fn ($q, $ids) => self::marketing($q, fn ($m) => $m->whereIn('broadcast_id', $ids)))),
                SelectFilter::make('automation')->label('Automation')->multiple()->searchable()
                    ->options(fn () => Automation::query()->where('channel', $this->channel)->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [], fn ($q, $ids) => self::marketing($q, fn ($m) => $m->whereIn('automation_id', $ids)))),
                SelectFilter::make('sms_device_id')->label('Sent from')->multiple()
                    ->options(fn () => SmsDevice::query()->where('channel', $this->channel)->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('purpose')->label('Type')->options(['marketing' => 'Marketing', 'transactional' => 'Service notice']),
                TernaryFilter::make('customer')->label('Who')->trueLabel('Customers with an account')->falseLabel('Contacts without an account')
                    ->queries(true: fn (Builder $q) => $q->whereNotNull('user_id'), false: fn (Builder $q) => $q->whereNull('user_id')),
                Filter::make('number')->schema([TextInput::make('number')->label('Number')->placeholder('01711…')])
                    ->query(fn (Builder $query, array $data) => $query->when(preg_replace('/\D+/', '', (string) ($data['number'] ?? '')), fn ($q, $d) => $q->where('to', 'like', '%'.ltrim($d, '0').'%')))
                    ->indicateUsing(fn (array $data) => filled($data['number'] ?? null) ? 'Number: '.$data['number'] : null),
            ])
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['md' => 2, 'xl' => 4])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No messages match these filters');
    }

    protected static function person(SmsMessage $m): ?string
    {
        return ($m->related instanceof MarketingMessage ? $m->related->contact?->name : null)
            ?: ($m->related instanceof CheckoutCart ? $m->related->name : null)
            ?: $m->user?->name;
    }

    protected static function personEmail(SmsMessage $m): ?string
    {
        return ($m->related instanceof MarketingMessage ? $m->related->contact?->email : null)
            ?: ($m->related instanceof CheckoutCart ? $m->related->email : null)
            ?: $m->user?->email;
    }

    protected static function source(SmsMessage $m): string
    {
        if ($m->related instanceof MarketingMessage) {
            return $m->related->broadcast?->name ? 'Campaign: '.$m->related->broadcast->name
                : ($m->related->automation?->name ? 'Automation: '.$m->related->automation->name : 'Marketing');
        }
        if ($m->related instanceof CheckoutCart) {
            return 'Cart reminder';
        }

        return $m->purpose === 'transactional' ? 'Service notice' : 'Sent by hand';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Export')->icon('heroicon-m-arrow-down-tray')->color('gray')
                ->modalHeading('Export this report')->modalDescription('Exports the messages that match the current filters.')->modalSubmitActionLabel('Download')
                ->schema([ToggleButtons::make('format')->label('File type')->options(Sheet::FORMATS)->default('xlsx')->inline()->required()])
                ->action(function (array $data) {
                    [$from, $to] = $this->period();
                    if ($this->isEmail()) {
                        $q = ($this->getFilteredTableQuery() ?? $this->base())->with(['contact', 'broadcast', 'automation', 'order'])->reorder('id');

                        return Sheet::download('email-report-'.($from?->format('Y-m-d') ?? 'start').'-to-'.($to ?? now())->format('Y-m-d'), $data['format'],
                            ['name', 'phone', 'email', 'sent_for', 'status', 'sent_at', 'opened_at', 'clicked_at', 'unsubscribed_at', 'order', 'bought_at', 'error'],
                            function () use ($q) {
                                foreach ($q->lazyById(500) as $m) {
                                    yield [$m->contact?->name, $m->contact?->phone, $m->contact?->email, self::emailSource($m), $m->status, $m->sent_at?->format('Y-m-d H:i'),
                                        $m->opened_at?->format('Y-m-d H:i'), $m->clicked_at?->format('Y-m-d H:i'), $m->unsubscribed_at?->format('Y-m-d H:i'),
                                        $m->order?->number, $m->purchased_at?->format('Y-m-d H:i'), $m->error];
                                }
                            }, false);
                    }
                    $q = ($this->getFilteredTableQuery() ?? $this->base())->with(['related', 'user', 'order'])->reorder('id');
                    $name = $this->channel.'-report-'.($from?->format('Y-m-d') ?? 'start').'-to-'.($to ?? now())->format('Y-m-d');

                    return Sheet::download($name, $data['format'],
                        ['name', 'phone', 'email', 'channel', 'message', 'sent_for', 'status', 'sent_at', 'delivered_at', 'seen_at', 'clicked_at', 'order', 'bought_at', 'error'],
                        function () use ($q) {
                            foreach ($q->lazyById(500) as $m) {
                                $click = $m->related instanceof MarketingMessage || $m->related instanceof CheckoutCart ? $m->related->clicked_at : null;
                                yield [self::person($m), $m->to, self::personEmail($m), $m->channel, $m->body, self::source($m), $m->read_at ? 'seen' : $m->status,
                                    $m->sent_at?->format('Y-m-d H:i'), $m->delivered_at?->format('Y-m-d H:i'), $m->read_at?->format('Y-m-d H:i'),
                                    $click?->format('Y-m-d H:i'), $m->order?->number, $m->purchased_at?->format('Y-m-d H:i'), $m->error];
                            }
                        }, false);
                }),
        ];
    }

    public function getBreadcrumbs(): array
    {
        return [OutreachReports::getUrl(['channel' => $this->channel, 'range' => $this->range]) => 'Reports', 'Message log'];
    }

    public function getViewData(): array
    {
        return ['channels' => self::CHANNELS, 'ranges' => self::ranges(), 'stats' => $this->stats(), 'sms' => $this->channel === 'sms', 'email' => $this->isEmail()];
    }
}
