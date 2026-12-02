<?php

namespace App\Filament\Pages;

use App\Models\MarketingMessage;
use App\Models\SmsDevice;
use App\Models\SmsMessage;
use App\Services\SmsGateway;
use App\Support\AdminCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Outreach Hub → Outbox: one outbox for every channel, with a switch for WhatsApp, SMS and e-mail
 * (ajl's rule: never a separate outbox menu per channel).
 */
class Outbox extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach Hub';

    protected static ?int $navigationSort = 40;

    protected static ?string $navigationLabel = 'Outbox';

    protected static ?string $title = 'Outbox';

    protected static ?string $slug = 'outbox';

    protected string $view = 'filament.pages.outbox';

    public const CHANNELS = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'E-mail'];

    #[Url]
    public string $channel = 'whatsapp';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AdminCache::remember('badge:outbox', fn () => SmsMessage::where('status', 'queued')->count() + MarketingMessage::where('status', 'queued')->count());

        return $n ? (string) $n : null;
    }

    public function updatedChannel(): void
    {
        $this->channel = array_key_exists($this->channel, self::CHANNELS) ? $this->channel : 'whatsapp';
        $this->resetTable();
    }

    /** @var array<string, array<string, bool>> */
    protected array $senders = [];

    /** Whether the channel has an active sender, and one that also sends marketing (asked once per page render). */
    protected function senders(string $channel): array
    {
        return $this->senders[$channel] ??= [
            'any' => SmsDevice::where('channel', $channel)->where('is_active', true)->exists(),
            'marketing' => SmsDevice::where('channel', $channel)->where('is_active', true)->where('allow_marketing', true)->exists(),
        ];
    }

    protected function isEmail(): bool
    {
        return $this->channel === 'email';
    }

    public function table(Table $table): Table
    {
        return $this->isEmail() ? $this->emailTable($table) : $this->textTable($table);
    }

    /** SMS and WhatsApp: the messages your phones and WhatsApp number send. */
    protected function textTable(Table $table): Table
    {
        $channel = $this->channel === 'sms' ? 'sms' : 'whatsapp';

        return $table
            ->query(fn () => SmsMessage::query()->where('channel', $channel)->with(['user', 'device']))
            ->columns([
                TextColumn::make('to')->label('Number')->searchable()->fontFamily('mono')->description(fn (SmsMessage $m) => $m->user?->name),
                TextColumn::make('body')->label('Message')->limit(70)->wrap()->searchable()->tooltip(fn (SmsMessage $m) => $m->body),
                TextColumn::make('purpose')->badge()->color(fn (string $state) => $state === 'marketing' ? 'warning' : 'gray'),
                TextColumn::make('status')->badge()
                    ->state(fn (SmsMessage $m) => $m->read_at ? 'seen' : $m->status)
                    ->color(fn (string $state) => match ($state) {
                        'seen' => 'info', 'delivered', 'sent' => 'success', 'failed' => 'danger', 'sending' => 'info', 'cancelled' => 'gray', default => 'warning'
                    })
                    ->description(fn (SmsMessage $m) => $m->status === 'queued'
                        ? ($m->error ?: app(SmsGateway::class)->waitReason($m, $this->senders($m->channel)))
                        : $m->error),
                TextColumn::make('device.name')->label('Sent from')->placeholder('—'),
                TextColumn::make('attempts')->label('Tries')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Queued')->since()->sortable(),
                TextColumn::make('sent_at')->label('Sent')->since()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options(['queued' => 'Waiting', 'sending' => 'Sending', 'sent' => 'Sent', 'delivered' => 'Delivered', 'failed' => 'Failed', 'cancelled' => 'Cancelled']),
                SelectFilter::make('purpose')->options(['marketing' => 'Marketing', 'transactional' => 'Service notice']),
            ])
            ->recordActions([
                Action::make('retry')->label('Send again')->icon('heroicon-o-arrow-path')->visible(fn (SmsMessage $m) => in_array($m->status, ['failed', 'cancelled'], true))
                    ->action(fn (SmsMessage $m) => $m->forceFill(['status' => 'queued', 'attempts' => 0, 'sms_device_id' => null, 'claim_token' => null, 'send_after' => null, 'expires_at' => now()->addHours(max(1, (int) setting('sms.ttl_hours', 48))), 'error' => null])->save()),
                Action::make('sendNow')->label('Send now')->icon('heroicon-o-bolt')->color('warning')
                    ->tooltip('Send this marketing message even during quiet hours')
                    ->visible(fn (SmsMessage $m) => $m->status === 'queued' && $m->purpose === 'marketing' && ! $m->skip_quiet_hours)
                    ->action(fn (SmsMessage $m) => $m->forceFill(['skip_quiet_hours' => true, 'send_after' => null])->save()),
                Action::make('cancel')->label('Cancel')->icon('heroicon-o-x-mark')->color('danger')->visible(fn (SmsMessage $m) => $m->status === 'queued')
                    ->action(fn (SmsMessage $m) => $m->forceFill(['status' => 'cancelled', 'error' => 'Cancelled in the admin'])->save()),
                DeleteAction::make()->modalHeading('Delete this message?')
                    ->modalDescription('It is removed from the Outbox and the reports. A message already handed to the phone may still go out.'),
            ])
            ->toolbarActions([
                BulkAction::make('sendNowQueued')->label('Send now')->icon('heroicon-o-bolt')->color('warning')->requiresConfirmation()
                    ->modalDescription('Waiting marketing messages go out at once, even during quiet hours.')
                    ->action(fn (Collection $records) => SmsMessage::whereIn('id', $records->where('status', 'queued')->modelKeys())->update(['skip_quiet_hours' => true, 'send_after' => null])),
                BulkAction::make('cancelQueued')->label('Cancel waiting')->icon('heroicon-o-x-mark')->color('danger')->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->where('status', 'queued')->each->forceFill(['status' => 'cancelled', 'error' => 'Cancelled in the admin'])->each->save()),
                DeleteBulkAction::make()->label('Delete selected'),
            ])
            ->emptyStateHeading($channel === 'whatsapp' ? 'No WhatsApp messages yet' : 'No SMS yet')
            ->defaultSort('id', 'desc')
            ->poll('15s');
    }

    /** E-mail: every campaign and automation e-mail, with opens and clicks. */
    protected function emailTable(Table $table): Table
    {
        return $table
            ->query(fn () => MarketingMessage::query()->where('channel', 'email')->with(['contact', 'broadcast', 'automation']))
            ->columns([
                TextColumn::make('contact.email')->label('E-mail')->searchable()->description(fn (MarketingMessage $m) => $m->contact?->name),
                TextColumn::make('source')->label('Sent for')->state(fn (MarketingMessage $m) => $m->broadcast?->name ? 'Campaign: '.$m->broadcast->name
                    : ($m->automation?->name ? 'Automation: '.$m->automation->name : '—'))->color('gray'),
                TextColumn::make('status')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'sent' => 'success', 'failed' => 'danger', 'skipped' => 'gray', default => 'warning'
                    })
                    ->description(fn (MarketingMessage $m) => $m->error ?: ($m->status === 'queued' && app(SmsGateway::class)->quietHours(null, 'email')
                        ? 'Quiet hours: goes out after '.app(SmsGateway::class)->quietWindow('email')[1].'.' : null)),
                TextColumn::make('provider')->label('Sent through')->placeholder('—')->toggleable(),
                TextColumn::make('sent_at')->label('Sent')->since()->placeholder('—')->sortable(),
                TextColumn::make('opened_at')->label('Opened')->since()->placeholder('—'),
                TextColumn::make('clicked_at')->label('Clicked')->since()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options(['queued' => 'Waiting', 'sent' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Skipped']),
                SelectFilter::make('broadcast_id')->label('Campaign')->relationship('broadcast', 'name'),
            ])
            ->recordActions([
                DeleteAction::make()->modalHeading('Delete this e-mail?')->modalDescription('It is removed from the Outbox and the reports.'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()->label('Delete selected'),
            ])
            ->emptyStateHeading('No e-mails yet')
            ->emptyStateDescription('Campaign and automation e-mails show up here. Order and license e-mails are not listed.')
            ->defaultSort('id', 'desc')
            ->poll('30s');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('send')->label('Send a message')->icon('heroicon-o-paper-airplane')
                ->modalHeading('Send an SMS or WhatsApp message')
                ->schema([
                    ToggleButtons::make('channel')->label('Send by')->options(SmsGateway::CHANNELS)->default(fn () => $this->channel === 'sms' ? 'sms' : 'whatsapp')->inline()->required()->live(),
                    TextInput::make('to')->label('Phone number')->required()->placeholder('01XXXXXXXXX'),
                    Textarea::make('body')->label('Message')->required()->rows(4)->maxLength(4000),
                    Select::make('purpose')->options(['marketing' => 'Marketing (skips people who replied STOP)', 'transactional' => 'Service notice'])->default('marketing')->native(false)->live(),
                    Toggle::make('now')->label('Send now, even during quiet hours')->default(true)
                        ->helperText(fn ($get) => ($w = app(SmsGateway::class)->quietWindow($get('channel') ?: 'whatsapp'))
                            ? "Quiet hours: {$w[0]} to {$w[1]}. Change them in Outreach settings, in this channel's tab."
                            : 'This channel has no quiet hours.')
                        ->visible(fn ($get) => $get('purpose') === 'marketing'),
                ])
                ->action(function (array $data) {
                    $wa = $data['channel'] === 'whatsapp';
                    $m = app(SmsGateway::class)->queue($data['to'], $data['body'], $data['purpose'], ['force' => true, 'now' => ! empty($data['now']), 'user' => auth()->id(), 'channel' => $wa ? 'whatsapp' : 'sms']);
                    $m ? Notification::make()->title($wa ? 'Queued. Your WhatsApp number sends it within a minute.' : 'Queued. A paired phone sends it within a minute.')->success()->send()
                       : Notification::make()->title('Not queued')->body('Check the number, or the person replied STOP to marketing messages.')->danger()->send();
                }),
        ];
    }

    public function getViewData(): array
    {
        return [
            'channels' => self::CHANNELS,
            'waiting' => [
                'whatsapp' => SmsMessage::where('channel', 'whatsapp')->where('status', 'queued')->count(),
                'sms' => SmsMessage::where('channel', 'sms')->where('status', 'queued')->count(),
                'email' => MarketingMessage::where('channel', 'email')->where('status', 'queued')->count(),
            ],
        ];
    }
}
