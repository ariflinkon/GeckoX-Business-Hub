<?php

namespace App\Filament\Resources\Broadcasts;

use App\Filament\Resources\Broadcasts\RelationManagers\RecipientsRelationManager;
use App\Filament\Support\Fields;
use App\Filament\Support\TemplateFields;
use App\Models\Broadcast;
use App\Models\MessageTemplate;
use App\Models\Segment;
use App\Services\Marketing\Audience;
use App\Services\Marketing\Campaigns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** One-off e-mail, SMS or WhatsApp campaigns to a segment. */
class BroadcastResource extends Resource
{
    protected static ?string $model = Broadcast::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'campaign';

    protected static ?string $pluralModelLabel = 'Campaigns';

    protected static ?string $slug = 'marketing-campaigns';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?Broadcast $record) => $record && ! $record->editable();

        return $schema->components([
            Section::make('Results')->columnSpanFull()->visible(fn (?Broadcast $record) => $record && ! $record->editable())->schema([
                Placeholder::make('results')->hiddenLabel()->content(fn (Broadcast $record) => self::results($record)),
            ]),
            Section::make()->columnSpanFull()->disabled($locked)->schema([
                Grid::make(3)->schema([
                    TextInput::make('name')->label('Name (only you see it)')->required()->maxLength(120)->placeholder('Eid offer 2027'),
                    ToggleButtons::make('channel')->label('Channel')->options(Campaigns::CHANNELS)->inline()->required()->live()
                        ->default(fn () => array_key_exists((string) request()->query('channel'), Campaigns::CHANNELS) ? request()->query('channel') : 'email')
                        ->disabledOn('edit')
                        ->icons(['email' => 'heroicon-o-envelope', 'sms' => 'heroicon-o-chat-bubble-left', 'whatsapp' => 'heroicon-o-chat-bubble-left-right']),
                    Select::make('segment_id')->label('Send to')->relationship('segment', 'name')->required()->live()
                        ->createOptionForm([TextInput::make('name')->required()])
                        ->helperText(fn (Get $get) => ($s = Segment::find($get('segment_id'))) ? number_format(app(Audience::class)->query((array) $s->rules, $get('channel') === 'email' ? 'email' : 'sms')->count()).' people right now' : 'Make segments in Outreach → Contacts → Segments.'),
                ]),
            ]),
            Section::make('Template')->columnSpanFull()->disabled($locked)
                ->description('Placeholders: {name} (first name), {full_name}, {email}, {coupon}, {site_name}, {link}.')
                ->schema([TemplateFields::make()]),
            Section::make('E-mail')->columnSpanFull()->disabled($locked)->visible(fn (Get $get) => $get('channel') === 'email')
                ->description('An unsubscribe link and your address are added at the bottom.')->schema([
                    Fields::text('subject', 'Subject', true),
                    Fields::text('preheader', 'Preview text (shown after the subject in the inbox)'),
                    Fields::rich('body', 'Message'),
                ]),
            Section::make('Text')->columnSpanFull()->disabled($locked)->visible(fn (Get $get) => in_array($get('channel'), ['sms', 'whatsapp'], true))
                ->description('SMS: one SMS holds 160 English or 70 Bangla characters; longer texts go as several parts.')->schema([
                    TemplateFields::text(),
                ]),
            Section::make('When')->columnSpanFull()->disabled($locked)->schema([
                DateTimePicker::make('scheduled_at')->label('Send at (optional)')->seconds(false)->minDate(now()->startOfDay())
                    ->helperText('Leave empty and press "Send now" when ready. With a time, press "Schedule".'),
            ]),
        ]);
    }

    protected static function results(Broadcast $b): HtmlString
    {
        $s = $b->stats();
        $sent = max(1, $s['sent']);
        $pct = fn (int $n) => round($n * 100 / $sent).'%';
        $items = [
            ['Recipients', number_format($b->recipients)],
            ['Sent', number_format($s['sent']).($s['queued'] ? ' · '.number_format($s['queued']).' waiting' : '')],
        ];
        if ($b->channel === 'email') {
            $items[] = ['Opened', number_format($s['opened']).' ('.$pct($s['opened']).')'];
            $items[] = ['Clicked', number_format($s['clicked']).' ('.$pct($s['clicked']).')'];
            $items[] = ['Clicked after opening', $s['opened'] ? round($s['clicked'] * 100 / $s['opened']).'%' : '—'];
            $items[] = ['Unsubscribed', number_format($s['unsubscribed'])];
        } else {
            $items[] = ['Delivered', number_format($s['delivered']).' ('.$pct($s['delivered']).')'];
            $items[] = ['Clicked a link', number_format($s['clicked']).' ('.$pct($s['clicked']).')'];
        }
        if ($s['failed']) {
            $items[] = ['Failed', number_format($s['failed'])];
        }

        return new HtmlString('<div style="display:flex;flex-wrap:wrap;gap:28px">'.collect($items)->map(fn ($i) => '<div><div style="font-size:12px;opacity:.65">'.e($i[0]).'</div><div style="font-size:20px;font-weight:600">'.e($i[1]).'</div></div>')->implode('').'</div>');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (Broadcast $b) => $b->channel === 'email' ? $b->tr('subject') : mb_strimwidth($b->tr('sms_text') ?: MessageTemplate::textFor($b->channel, $b->template, app()->getLocale()), 0, 60, '…')),
                TextColumn::make('channel')->badge()->formatStateUsing(fn (string $state) => Campaigns::CHANNELS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'email' => 'info', 'whatsapp' => 'success', default => 'gray'
                    }),
                TextColumn::make('segment.name')->label('To')->placeholder('—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => Broadcast::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'sent' => 'success', 'sending' => 'warning', 'scheduled' => 'info', 'cancelled' => 'danger', default => 'gray'
                    }),
                TextColumn::make('recipients')->numeric()->alignEnd(),
                TextColumn::make('opens')->label('Opened / delivered')->alignEnd()->state(function (Broadcast $b) {
                    if ($b->editable()) {
                        return '—';
                    }
                    $s = $b->stats();

                    return $s['sent'] ? round(($b->channel === 'email' ? $s['opened'] : $s['delivered']) * 100 / $s['sent']).'%' : '—';
                }),
                TextColumn::make('clicks')->label('Clicked')->alignEnd()->state(function (Broadcast $b) {
                    if ($b->editable()) {
                        return '—';
                    }
                    $s = $b->stats();

                    return $s['sent'] ? round($s['clicked'] * 100 / $s['sent']).'%' : '—';
                }),
                TextColumn::make('when')->label('When')->state(fn (Broadcast $b) => $b->finished_at ?? $b->started_at ?? $b->scheduled_at)->dateTime('d M, H:i')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options(Broadcast::STATUSES),
            ])
            ->recordActions([EditAction::make()->label(fn (Broadcast $b) => $b->editable() ? 'Edit' : 'View'), ...self::actions()])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No campaigns yet')
            ->emptyStateDescription('Write an e-mail, SMS or WhatsApp message once and send it to a segment. E-mail opens and clicks are counted per person; links in SMS and WhatsApp become short tracked links, so their clicks are counted too.');
    }

    /** Test, send, schedule, cancel and copy: on the list and on the edit page. */
    public static function actions(): array
    {
        // On the edit page, save what was typed before testing or sending.
        $save = fn ($livewire) => $livewire instanceof EditRecord && $livewire->getRecord()->editable() ? $livewire->save(false, false) : null;

        return [
            Action::make('test')->label('Send test')->icon('heroicon-o-beaker')->color('gray')
                ->schema(fn (Broadcast $record) => [TextInput::make('to')->label($record->channel === 'email' ? 'E-mail' : 'Phone number')->required()
                    ->default(fn () => $record->channel === 'email' ? auth()->user()?->email : auth()->user()?->phone)])
                ->before($save)
                ->action(function (Broadcast $record, array $data, Campaigns $campaigns) {
                    $r = $campaigns->test($record, $data['to']);
                    $r['ok'] ? Notification::make()->title('Test sent to '.$data['to'])->success()->send()
                        : Notification::make()->title('Test not sent')->body($r['error'] ?? '')->danger()->send();
                }),
            Action::make('send')->label('Send now')->icon('heroicon-o-paper-airplane')->color('success')
                ->visible(fn (Broadcast $record) => $record->editable() && $record->segment_id)
                ->requiresConfirmation()
                ->modalDescription(fn (Broadcast $record) => 'This goes to '.number_format(app(Audience::class)->query((array) $record->segment?->rules, $record->channel === 'email' ? 'email' : 'sms')->count()).' people. E-mails go out a few every minute within your limits.')
                ->before($save)
                ->action(function (Broadcast $record, Campaigns $campaigns, $livewire) {
                    $record->forceFill(['scheduled_at' => null])->save();
                    $n = $campaigns->start($record);
                    Notification::make()->title('Sending to '.number_format($n).' people')->success()->send();
                    $livewire instanceof EditRecord && $livewire->redirect(self::getUrl('edit', ['record' => $record]));
                }),
            Action::make('schedule')->label('Schedule')->icon('heroicon-o-clock')->color('info')
                ->visible(fn (Broadcast $record) => $record->status === 'draft' && $record->segment_id)
                ->before($save)
                ->action(function (Broadcast $record) {
                    $record->refresh();
                    if (! $record->scheduled_at?->isFuture()) {
                        Notification::make()->title('Pick a time in "Send at" first')->warning()->send();

                        return;
                    }
                    $record->forceFill(['status' => 'scheduled'])->save();
                    Notification::make()->title('Scheduled for '.$record->scheduled_at->timezone(setting('general.timezone', 'Asia/Dhaka'))->format('d M, H:i'))->success()->send();
                }),
            Action::make('cancel')->label('Cancel')->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn (Broadcast $record) => in_array($record->status, ['scheduled', 'sending'], true))
                ->requiresConfirmation()->modalDescription('Messages not sent yet are dropped. Already sent ones stay sent.')
                ->action(function (Broadcast $record) {
                    $record->messages()->where('status', 'queued')->update(['status' => 'skipped', 'error' => 'Campaign cancelled']);
                    $record->forceFill(['status' => $record->status === 'scheduled' ? 'draft' : 'cancelled', 'finished_at' => $record->status === 'sending' ? now() : null])->save();
                }),
            Action::make('copy')->label('Copy')->icon('heroicon-o-document-duplicate')->color('gray')
                ->action(function (Broadcast $record, $livewire) {
                    $copy = $record->replicate(['status', 'scheduled_at', 'started_at', 'finished_at', 'recipients']);
                    $copy->name = $record->name.' (copy)';
                    $copy->status = 'draft';
                    $copy->save();
                    $livewire->redirect(self::getUrl('edit', ['record' => $copy]));
                }),
        ];
    }

    public static function getRelations(): array
    {
        return [RecipientsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBroadcasts::route('/'),
            'create' => Pages\CreateBroadcast::route('/create'),
            'edit' => Pages\EditBroadcast::route('/{record}/edit'),
        ];
    }
}
