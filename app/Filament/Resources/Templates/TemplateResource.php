<?php

namespace App\Filament\Resources\Templates;

use App\Filament\Support\Fields;
use App\Mail\TemplatedMail;
use App\Models\MessageTemplate;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailHtml;
use App\Services\Mail\EmailTemplateLibrary;
use App\Services\Mail\EmailTemplates;
use App\Services\Mail\EmailTemplateTransfer;
use App\Services\SmsGateway;
use App\Services\Templates\TemplateCatalog;
use App\Services\Templates\TextTemplateLibrary;
use App\Support\SmsText;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Throwable;
use UnitEnum;

/**
 * Outreach → Templates: one library for WhatsApp, SMS and e-mail, a tab per channel. Every channel has the same
 * ready-made flows (order & account, cart recovery, product flow, customer flow, marketing funnel, product category),
 * and admins can add their own. Campaigns, automations and cart recovery pick their message from here.
 *
 *  - E-mail: light / dark designs, live preview, test send, HTML and JSON import & export.
 *  - SMS: one SMS each, with a live character and SMS-part counter: 160 English (GSM-7) or 70 Bangla (Unicode) characters.
 *  - WhatsApp: plain text with *bold*, sent from your own numbers.
 */
class TemplateResource extends Resource
{
    protected static ?string $model = MessageTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach';

    protected static ?string $navigationLabel = 'Templates';

    protected static ?string $modelLabel = 'template';

    protected static ?string $pluralModelLabel = 'Templates';

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'outreach-templates';

    protected static ?string $recordTitleAttribute = 'key';

    /** Opt-in / opt-out lines do not belong in SMS templates: they carry only the message or offer. */
    public const OPT_OUT_PATTERN = '/\b(reply|text|send|sms)\s+stop\b|\bopt[\s-]?(out|in)\b|\bunsubscribe\b|STOP\s*লিখে|বন্ধ করতে/iu';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof MessageTemplate ? $record->label() : 'Template';
    }

    public static function form(Schema $schema): Schema
    {
        $channel = fn (Get $get, ?MessageTemplate $record) => $record?->channel ?? $get('channel') ?? 'email';
        $isEmail = fn (Get $get, ?MessageTemplate $record) => $channel($get, $record) === 'email';
        $isText = fn (Get $get, ?MessageTemplate $record) => ! $isEmail($get, $record);

        return $schema->columns(1)->components([
            Section::make(fn (?MessageTemplate $record) => $record ? $record->label().' · '.TemplateCatalog::CHANNELS[$record->channel] : 'New template')
                ->description(fn (?MessageTemplate $record) => $record && ! $record->isCustom() ? (TemplateCatalog::library($record->channel)[$record->key]['hint'] ?? null) : null)
                ->schema([
                    ToggleButtons::make('channel')->label('Channel')->options(TemplateCatalog::CHANNELS)->icons(TemplateCatalog::CHANNEL_ICONS)->inline()->required()->live()
                        ->default(fn () => array_key_exists((string) request()->query('channel'), TemplateCatalog::CHANNELS) ? request()->query('channel') : 'whatsapp')
                        ->visibleOn('create'),
                    Grid::make(2)->visible(fn (?MessageTemplate $record) => ! $record || $record->isCustom())->schema([
                        TextInput::make('name')->label('Name (only you see it)')->required()->maxLength(120)->placeholder('Eid offer'),
                        Select::make('category')->label('Category')->options(TemplateCatalog::CATEGORIES)->default(TemplateCatalog::CUSTOM)->required()->native(false)
                            ->helperText('Where it is listed. "Order & account" e-mails carry no unsubscribe line.'),
                    ]),
                    Grid::make(3)->schema([
                        ToggleButtons::make('theme')->label('Version')->options(EmailDesign::THEMES)->inline()->default(fn () => (string) setting('mail.template_theme', 'light'))->live()
                            ->icons(['light' => 'heroicon-o-sun', 'dark' => 'heroicon-o-moon'])->visible($isEmail),
                        ToggleButtons::make('layout')->label('Layout')->options(EmailDesign::LAYOUTS)->inline()->default('card')->live()->visible($isEmail),
                        Toggle::make('is_active')->label('Use this template')->inline(false)->default(true)
                            ->helperText(fn (Get $get, ?MessageTemplate $record) => $isEmail($get, $record) && ! $record?->isCustom()
                                ? 'Off: the built-in design is sent instead.'
                                : 'Off: it is hidden from campaigns and automations, and automations using it send nothing.'),
                    ]),
                    Text::make(fn (Get $get, ?MessageTemplate $record) => static::placeholderHelp($channel($get, $record), $record?->key)),
                ]),

            // ------------------------------------------------------------ e-mail
            Section::make('Subject')->visible($isEmail)->schema([
                Fields::text('subject', 'Subject (empty = built-in)'),
                Fields::text('preheader', 'Preview text (empty = built-in)'),
            ]),
            Section::make('HTML')->visible($isEmail)
                ->description('Leave empty to send the built-in design in the version and layout above (own templates: write or import your HTML, or load a ready-made design). Inline styles are best; <style> rules and gx-… classes are inlined once on save, so sending stays instant.')
                ->schema([
                    Tabs::make('html')->tabs([
                        Tab::make('বাংলা')->schema([Textarea::make('html.bn')->hiddenLabel()->rows(14)->live(debounce: 900)->extraInputAttributes(['style' => 'font-family:monospace;font-size:12px'])]),
                        Tab::make('English')->schema([Textarea::make('html.en')->hiddenLabel()->rows(14)->live(debounce: 900)->extraInputAttributes(['style' => 'font-family:monospace;font-size:12px'])]),
                    ]),
                ]),
            Section::make('Live preview')->visible(fn (Get $get, ?MessageTemplate $record) => $isEmail($get, $record) && $record)->collapsible()->schema([
                Radio::make('preview_locale')->hiddenLabel()->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn')->inline()->live()->dehydrated(false),
                View::make('filament.email-preview')->viewData(fn (Get $get, ?MessageTemplate $record) => $record
                    ? static::preview($record->key, (string) ($get('preview_locale') ?: 'bn'), static::formRow($get) + ['category' => $record->categoryKey()]) : ['html' => '', 'subject' => '']),
            ]),

            // ------------------------------------------------------------ SMS / WhatsApp
            Section::make('Message')->visible($isText)
                ->description(fn (Get $get, ?MessageTemplate $record) => $channel($get, $record) === 'sms'
                    ? 'One SMS: at most 160 characters in English (GSM-7) or 70 in Bangla (Unicode). Keep to the message or offer, with no opt-in or opt-out line. Placeholders count as typed; {name} and {link} grow a little when sent.'
                    : 'WhatsApp: plain text, *bold* and _italic_ work. Line breaks are kept.')
                ->schema([
                    Grid::make(2)->schema([
                        static::textField('en', 'English', $channel),
                        static::textField('bn', 'বাংলা', $channel),
                    ]),
                ]),
        ]);
    }

    /** One language of an SMS / WhatsApp text: empty = the built-in text (shown greyed out), SMS with a live counter and the one-SMS limit. */
    protected static function textField(string $locale, string $lang, Closure $channel): Textarea
    {
        $isSms = fn (Get $get, ?MessageTemplate $record) => $channel($get, $record) === 'sms';

        return Textarea::make("body.$locale")->label($lang)->rows(5)->live(debounce: 300)
            ->required(fn (?MessageTemplate $record) => $locale === 'en' && (! $record || $record->isCustom()))
            ->placeholder(fn (Get $get, ?MessageTemplate $record) => $record && ! $record->isCustom() ? TextTemplateLibrary::text($record->channel, $record->key, $locale) : null)
            ->hint(fn (Get $get, ?MessageTemplate $record, ?string $state) => $isSms($get, $record)
                ? SmsText::counter(filled($state) ? $state : ($record ? TextTemplateLibrary::text('sms', $record->key, $locale) : ''))
                : mb_strlen((string) $state).' characters')
            ->hintColor(fn (Get $get, ?MessageTemplate $record, ?string $state) => $isSms($get, $record) && ! SmsText::analyze((string) $state)['single'] ? 'danger' : 'gray')
            ->rule(fn (Get $get, ?MessageTemplate $record) => function (string $attribute, mixed $value, Closure $fail) use ($isSms, $get, $record) {
                if (! $isSms($get, $record) || blank($value)) {
                    return;
                }
                $a = SmsText::analyze((string) $value);
                if (! $a['single']) {
                    $fail("Too long for one SMS: {$a['chars']} of {$a['limit']} characters ({$a['label']}).");
                }
                if (preg_match(self::OPT_OUT_PATTERN, (string) $value)) {
                    $fail('Leave out opt-in / opt-out lines: SMS templates carry only the message or offer.');
                }
            });
    }

    /** The form's current values as a template row (HTML prepared like on save), for the live preview. */
    protected static function formRow(Get $get): array
    {
        return [
            'theme' => $get('theme'), 'layout' => $get('layout'),
            'subject' => (array) $get('subject'), 'preheader' => (array) $get('preheader'),
            'html' => array_map(fn ($h) => EmailHtml::prepare((string) $h), array_filter((array) $get('html'))),
        ];
    }

    /** @return array{html: string, subject: string, size: string} */
    public static function preview(string $key, string $locale, ?array $row): array
    {
        [$vars, $blocks] = EmailTemplates::sample($key, $locale);
        try {
            $out = EmailTemplates::renderWith($row, $key, $locale, $vars, $blocks);
        } catch (Throwable $e) {
            return ['html' => '<p style="font-family:sans-serif">Preview failed: '.e($e->getMessage()).'</p>', 'subject' => '', 'size' => ''];
        }
        $size = EmailHtml::bytes($out['html']);

        return ['html' => $out['html'], 'subject' => $out['subject'], 'size' => EmailHtml::humanSize($size).($size > EmailHtml::WARN_BYTES ? ' (Gmail cuts e-mails over ~100 KB)' : '')];
    }

    public static function placeholderHelp(string $channel, ?string $key): string
    {
        $vars = $key ? (TemplateCatalog::library($channel)[$key]['vars'] ?? []) : [];
        $text = array_values(array_unique([...EmailTemplates::GLOBALS, ...$vars, ...($key && isset(TemplateCatalog::library($channel)[$key]) ? [] : ['product', 'category', 'date', 'days', 'link', 'coupon', 'order_number', 'amount'])]));
        $text = array_diff($text, $channel === 'email' ? [] : ['preheader']);
        $blocks = $channel === 'email' && $key ? (EmailTemplateLibrary::keys()[$key]['blocks'] ?? []) : [];

        return 'Placeholders: '.implode(' ', array_map(fn ($v) => '{'.$v.'}', $text))
            .($blocks ? '. Blocks the site builds: '.implode(' ', array_map(fn ($v) => '{'.$v.'}', $blocks)) : '')
            .($channel === 'email' && $key && EmailTemplateLibrary::hasFooter($key) ? ' {unsubscribe_footer}' : '')
            .($channel === 'email' && (! $key || ! isset(EmailTemplateLibrary::keys()[$key])) ? ' {content} (the campaign\'s message) {coupon_box} {unsubscribe_footer}' : '').'.';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->label('Template')->formatStateUsing(fn (MessageTemplate $record) => $record->label())
                    ->description(fn (MessageTemplate $record) => $record->isCustom() ? 'Own template' : $record->key)->searchable(['key', 'name']),
                TextColumn::make('category')->label('Category')->badge()->color('gray')
                    ->state(fn (MessageTemplate $record) => TemplateCatalog::CATEGORIES[$record->categoryKey()] ?? '—'),
                TextColumn::make('theme')->label('Design')->badge()->color(fn (MessageTemplate $record) => $record->theme === 'dark' ? 'gray' : 'warning')
                    ->visible(fn ($livewire) => ($livewire->activeTab ?? 'email') === 'email')
                    ->state(fn (MessageTemplate $record) => (EmailDesign::THEMES[$record->theme] ?? $record->theme).' · '.(EmailDesign::LAYOUTS[$record->layout] ?? $record->layout)
                        .' · '.(array_filter((array) $record->html) ? 'own HTML' : 'built-in')),
                TextColumn::make('text')->label('Text')->wrap()->limit(90)
                    ->visible(fn ($livewire) => in_array($livewire->activeTab ?? 'email', ['sms', 'whatsapp'], true))
                    ->state(fn (MessageTemplate $record) => $record->channel === 'email' ? null : $record->text('bn'))
                    ->description(fn (MessageTemplate $record) => $record->channel === 'sms'
                        ? 'EN '.SmsText::analyze($record->text('en'))['chars'].'/'.SmsText::GSM_LIMIT.' · BN '.SmsText::analyze($record->text('bn'))['chars'].'/'.SmsText::UNICODE_LIMIT
                        : null),
                ToggleColumn::make('is_active')->label('On'),
            ])
            ->filters([
                SelectFilter::make('category')->label('Category')->options(TemplateCatalog::CATEGORIES)
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->where(function (Builder $w) use ($data) {
                        $keys = collect(TemplateCatalog::CHANNELS)->keys()
                            ->flatMap(fn ($c) => array_keys(array_filter(TemplateCatalog::library($c), fn ($t) => $t['category'] === $data['value'])))->unique()->all();
                        $w->where(fn ($x) => $x->whereNull('category')->whereIn('key', $keys))->orWhere('category', $data['value']);
                    }) : $query),
            ])
            ->recordActions([EditAction::make(), static::previewAction(), static::testAction(),
                DeleteAction::make()->visible(fn (MessageTemplate $record) => $record->isCustom())])
            ->toolbarActions([
                BulkAction::make('export')->label('Export selected (JSON)')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Collection $records) => response()->streamDownload(fn () => print (app(EmailTemplateTransfer::class)->export($records)), 'geckox-templates.json', ['Content-Type' => 'application/json'])),
            ])
            ->defaultSort('id')
            ->paginated(false);
    }

    public static function previewAction(): Action
    {
        return Action::make('preview')->label('Preview')->icon('heroicon-o-eye')->color('gray')
            ->visible(fn (MessageTemplate $record) => $record->channel === 'email')
            ->modalSubmitAction(false)->modalCancelActionLabel('Close')->modalWidth('5xl')
            ->modalHeading(fn (MessageTemplate $record) => $record->label())
            ->modalContent(fn (MessageTemplate $record) => view('filament.email-preview', static::preview($record->key, 'bn', $record->only(['category', 'theme', 'layout', 'subject', 'preheader', 'html']))));
    }

    /** Example values for a text test, filled the way a real message is. */
    public static function sampleText(MessageTemplate $record, string $locale): string
    {
        [$vars] = EmailTemplates::sample($record->key, $locale);

        return html_entity_decode(EmailTemplates::fillText($record->text($locale), EmailTemplates::globals($vars, $locale)), ENT_QUOTES);
    }

    public static function testAction(): Action
    {
        return Action::make('test')->label('Send test')->icon('heroicon-o-paper-airplane')->color('gray')
            ->schema(fn (MessageTemplate $record) => [
                TextInput::make('to')->label($record->channel === 'email' ? 'Send to' : 'Phone number')->required()
                    ->email($record->channel === 'email')->tel($record->channel !== 'email')
                    ->default(fn () => $record->channel === 'email' ? auth()->user()?->email : auth()->user()?->phone),
                Radio::make('locale')->label('Language')->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn')->inline(),
            ])
            ->action(function (MessageTemplate $record, array $data) {
                if ($record->channel !== 'email') {
                    $text = static::sampleText($record, $data['locale']);
                    $m = $text !== '' ? app(SmsGateway::class)->queue($data['to'], $text, 'transactional', ['channel' => $record->channel, 'force' => true, 'now' => true, 'user' => auth()->id()]) : null;
                    $m ? Notification::make()->title('Queued for '.$data['to'].'. It goes out within a minute (Outreach → Outbox).')->success()->send()
                        : Notification::make()->title('Not queued')->body($text === '' ? 'The template is empty.' : 'Check the number.')->danger()->send();

                    return;
                }
                [$vars, $blocks] = EmailTemplates::sample($record->key, $data['locale']);
                try {
                    $out = EmailTemplates::renderWith($record->only(['category', 'theme', 'layout', 'subject', 'preheader', 'html']), $record->key, $data['locale'], $vars, $blocks);
                    $out['subject'] = '[Test] '.$out['subject'];
                    Mail::to($data['to'])->send(new TemplatedMail($out));
                    Notification::make()->title('Test sent to '.$data['to'])->success()->send();
                } catch (Throwable $e) {
                    Notification::make()->title('Test not sent')->body(mb_substr($e->getMessage(), 0, 300))->danger()->persistent()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTemplates::route('/'),
            'create' => Pages\CreateTemplate::route('/create'),
            'edit' => Pages\EditTemplate::route('/{record}/edit'),
        ];
    }
}
