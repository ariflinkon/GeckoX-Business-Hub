<?php

namespace App\Filament\Resources\EmailTemplates;

use App\Filament\Support\Fields;
use App\Mail\TemplatedMail;
use App\Models\EmailTemplate;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailHtml;
use App\Services\Mail\EmailTemplateLibrary;
use App\Services\Mail\EmailTemplates;
use App\Services\Mail\EmailTemplateTransfer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;
use UnitEnum;

/**
 * Outreach → Email templates: every e-mail the site sends (order, account, cart reminders, automations, campaigns),
 * with a light / dark ready-made design to start from, a live preview, test send and JSON / HTML import & export.
 */
class EmailTemplateResource extends Resource
{
    protected static ?string $model = EmailTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paint-brush';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach';

    protected static ?string $navigationLabel = 'Email templates';

    protected static ?string $modelLabel = 'e-mail template';

    protected static ?int $navigationSort = 55;

    protected static ?string $recordTitleAttribute = 'key';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /** One row per e-mail, so every e-mail is listed (an empty row = the built-in design). */
    public static function ensureRows(): void
    {
        $have = EmailTemplate::query()->pluck('key')->flip();
        foreach (array_keys(EmailTemplateLibrary::keys()) as $key) {
            if (! isset($have[$key])) {
                EmailTemplate::create(['key' => $key, 'theme' => (string) setting('mail.template_theme', 'light'), 'layout' => 'card', 'is_active' => true]);
            }
        }
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(fn (?EmailTemplate $record) => $record?->label() ?? 'E-mail')
                ->description(fn (?EmailTemplate $record) => $record ? (EmailTemplateLibrary::keys()[$record->key]['hint'] ?? null) : null)
                ->schema([
                    Grid::make(3)->schema([
                        ToggleButtons::make('theme')->label('Version')->options(EmailDesign::THEMES)->inline()->default('light')->live()
                            ->icons(['light' => 'heroicon-o-sun', 'dark' => 'heroicon-o-moon']),
                        ToggleButtons::make('layout')->label('Layout')->options(EmailDesign::LAYOUTS)->inline()->default('card')->live(),
                        Toggle::make('is_active')->label('Use this template')->inline(false)
                            ->helperText('Off: the built-in design is sent instead.'),
                    ]),
                    Fields::text('subject', 'Subject (empty = built-in)'),
                    Fields::text('preheader', 'Preview text (empty = built-in)'),
                    Text::make(fn (?EmailTemplate $record) => $record ? static::placeholderHelp($record->key) : ''),
                ]),
            Section::make('HTML')
                ->description('Leave empty to send the built-in design in the version and layout above. Paste or import your own HTML: inline styles are best; <style> rules and gx-… classes are inlined once on save, so sending stays instant.')
                ->schema([
                    Tabs::make('html')->tabs([
                        Tab::make('বাংলা')->schema([Textarea::make('html.bn')->hiddenLabel()->rows(14)->live(debounce: 900)->extraInputAttributes(['style' => 'font-family:monospace;font-size:12px'])]),
                        Tab::make('English')->schema([Textarea::make('html.en')->hiddenLabel()->rows(14)->live(debounce: 900)->extraInputAttributes(['style' => 'font-family:monospace;font-size:12px'])]),
                    ]),
                ]),
            Section::make('Live preview')->collapsible()->schema([
                Radio::make('preview_locale')->hiddenLabel()->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn')->inline()->live()->dehydrated(false),
                View::make('filament.email-preview')->viewData(fn (Get $get, ?EmailTemplate $record) => $record
                    ? static::preview($record->key, (string) ($get('preview_locale') ?: 'bn'), static::formRow($get)) : ['html' => '', 'subject' => '']),
            ]),
        ]);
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

    public static function placeholderHelp(string $key): string
    {
        $p = EmailTemplates::placeholders($key);

        return 'Text placeholders: '.implode(' ', array_map(fn ($v) => '{'.$v.'}', $p['text']))
            .($p['blocks'] ? '. Blocks the site builds: '.implode(' ', array_map(fn ($v) => '{'.$v.'}', $p['blocks'])) : '')
            .(EmailTemplateLibrary::hasFooter($key) ? ' {unsubscribe_footer}' : '').'.';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->label('E-mail')->formatStateUsing(fn (EmailTemplate $record) => $record->label())
                    ->description(fn (EmailTemplate $record) => $record->key)->searchable(),
                TextColumn::make('category')->label('Used for')->badge()
                    ->state(fn (EmailTemplate $record) => EmailTemplateLibrary::CATEGORIES[EmailTemplateLibrary::keys()[$record->key]['category'] ?? ''] ?? '—'),
                TextColumn::make('theme')->label('Version')->badge()->color(fn (string $state) => $state === 'dark' ? 'gray' : 'warning')
                    ->formatStateUsing(fn (string $state, EmailTemplate $record) => (EmailDesign::THEMES[$state] ?? $state).' · '.(EmailDesign::LAYOUTS[$record->layout] ?? $record->layout)),
                TextColumn::make('source')->label('Design')
                    ->state(fn (EmailTemplate $record) => array_filter((array) $record->html) ? 'Own HTML · '.EmailHtml::humanSize(max(array_map('strlen', array_filter((array) $record->html)))) : 'Built-in'),
                ToggleColumn::make('is_active')->label('On'),
            ])
            ->filters([
                SelectFilter::make('category')->label('Used for')->options(EmailTemplateLibrary::CATEGORIES)
                    ->query(fn ($query, array $data) => $data['value']
                        ? $query->whereIn('key', array_keys(array_filter(EmailTemplateLibrary::keys(), fn ($t) => $t['category'] === $data['value'])))
                        : $query),
            ])
            ->recordActions([EditAction::make(), static::previewAction(), static::testAction()])
            ->toolbarActions([
                BulkAction::make('export')->label('Export selected (JSON)')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Collection $records) => response()->streamDownload(fn () => print (app(EmailTemplateTransfer::class)->export($records)), 'geckox-email-templates.json', ['Content-Type' => 'application/json'])),
            ])
            ->defaultSort('id')
            ->paginated(false);
    }

    public static function previewAction(): Action
    {
        return Action::make('preview')->label('Preview')->icon('heroicon-o-eye')->color('gray')
            ->modalSubmitAction(false)->modalCancelActionLabel('Close')->modalWidth('5xl')
            ->modalHeading(fn (EmailTemplate $record) => $record->label())
            ->modalContent(fn (EmailTemplate $record) => view('filament.email-preview', static::preview($record->key, 'bn', $record->only(['theme', 'layout', 'subject', 'preheader', 'html']))));
    }

    public static function testAction(): Action
    {
        return Action::make('test')->label('Send test')->icon('heroicon-o-paper-airplane')->color('gray')
            ->schema([
                TextInput::make('to')->label('Send to')->email()->required()->default(fn () => auth()->user()?->email),
                Radio::make('locale')->label('Language')->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn')->inline(),
            ])
            ->action(function (EmailTemplate $record, array $data) {
                [$vars, $blocks] = EmailTemplates::sample($record->key, $data['locale']);
                try {
                    $out = EmailTemplates::renderWith($record->only(['theme', 'layout', 'subject', 'preheader', 'html']), $record->key, $data['locale'], $vars, $blocks);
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
            'index' => Pages\ListEmailTemplates::route('/'),
            'edit' => Pages\EditEmailTemplate::route('/{record}/edit'),
        ];
    }
}
