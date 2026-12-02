<?php

namespace App\Filament\Resources\SmsMessages;

use App\Models\SmsMessage;
use App\Services\SmsGateway;
use App\Support\AdminCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class SmsMessageResource extends Resource
{
    protected static ?string $model = SmsMessage::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationParentItem = 'SMS & WhatsApp';

    protected static ?int $navigationSort = 22;

    protected static ?string $modelLabel = 'SMS';

    protected static ?string $pluralModelLabel = 'SMS outbox';

    protected static ?string $slug = 'sms-messages';

    /** Which messages this outbox shows and sends. WhatsappMessageResource is the WhatsApp one. */
    protected static string $channel = 'sms';

    public static function isWhatsapp(): bool
    {
        return static::$channel === 'whatsapp';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('channel', static::$channel);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AdminCache::remember('badge:'.static::class, fn () => SmsMessage::where('channel', static::$channel)->where('status', 'queued')->count());

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('to')->searchable()->fontFamily('mono')->description(fn (SmsMessage $m) => $m->user?->name),
                TextColumn::make('body')->limit(70)->wrap()->searchable()->tooltip(fn (SmsMessage $m) => $m->body),
                TextColumn::make('purpose')->badge()->color(fn (string $state) => $state === 'marketing' ? 'warning' : 'gray'),
                TextColumn::make('status')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'delivered', 'sent' => 'success', 'failed' => 'danger', 'sending' => 'info', 'cancelled' => 'gray', default => 'warning'
                    })
                    ->description(fn (SmsMessage $m) => $m->error),
                TextColumn::make('device.name')->label(static::isWhatsapp() ? 'Server' : 'Phone')->placeholder('—'),
                TextColumn::make('parts')->label('Parts')->visible(! static::isWhatsapp()),
                TextColumn::make('attempts')->label('Tries')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Queued')->since()->sortable(),
                TextColumn::make('sent_at')->since()->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['queued' => 'Queued', 'sending' => 'Sending', 'sent' => 'Sent', 'delivered' => 'Delivered', 'failed' => 'Failed', 'cancelled' => 'Cancelled']),
                SelectFilter::make('purpose')->options(['marketing' => 'Marketing', 'transactional' => 'Service notice']),
                SelectFilter::make('sms_device_id')->label(static::isWhatsapp() ? 'Server' : 'Phone')
                    ->relationship('device', 'name', fn ($query) => $query->where('channel', static::$channel)),
            ])
            ->recordActions([
                Action::make('retry')->label('Send again')->icon('heroicon-o-arrow-path')->visible(fn (SmsMessage $m) => in_array($m->status, ['failed', 'cancelled'], true))
                    ->action(fn (SmsMessage $m) => $m->forceFill(['status' => 'queued', 'attempts' => 0, 'sms_device_id' => null, 'claim_token' => null, 'send_after' => null, 'expires_at' => now()->addHours(max(1, (int) setting('sms.ttl_hours', 48))), 'error' => null])->save()),
                Action::make('cancel')->label('Cancel')->icon('heroicon-o-x-mark')->color('danger')->visible(fn (SmsMessage $m) => $m->status === 'queued')
                    ->action(fn (SmsMessage $m) => $m->forceFill(['status' => 'cancelled', 'error' => 'Cancelled in the admin'])->save()),
            ])
            ->toolbarActions([
                BulkAction::make('cancelQueued')->label('Cancel queued')->icon('heroicon-o-x-mark')->color('danger')->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->where('status', 'queued')->each->forceFill(['status' => 'cancelled', 'error' => 'Cancelled in the admin'])->each->save()),
            ])
            ->emptyStateHeading(static::isWhatsapp() ? 'No WhatsApp messages yet' : 'No SMS yet')
            ->defaultSort('id', 'desc')
            ->poll('15s');
    }

    public static function sendAction(): Action
    {
        $wa = static::isWhatsapp();

        return Action::make('send')->label($wa ? 'Send a WhatsApp message' : 'Send an SMS')->icon('heroicon-o-paper-airplane')
            ->modalHeading($wa ? 'Send a WhatsApp message' : 'Send an SMS')
            ->schema([
                TextInput::make('to')->label($wa ? 'WhatsApp number' : 'Phone number')->required()->placeholder('01XXXXXXXXX'),
                Textarea::make('body')->label('Message')->required()->rows(4)->maxLength($wa ? 4000 : 1000),
                Select::make('purpose')->options(['marketing' => 'Marketing (skips people who replied STOP)', 'transactional' => 'Service notice'])->default('marketing')->native(false),
            ])
            ->action(function (array $data) use ($wa) {
                $m = app(SmsGateway::class)->queue($data['to'], $data['body'], $data['purpose'], ['force' => true, 'user' => auth()->id(), 'channel' => static::$channel]);
                $m ? Notification::make()->title($wa ? 'Queued. Your WhatsApp server will send it within a minute.' : 'Queued. A paired phone will send it within a minute.')->success()->send()
                   : Notification::make()->title('Not queued')->body('Check the number, or the person replied STOP to marketing messages.')->danger()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSmsMessages::route('/')];
    }
}
