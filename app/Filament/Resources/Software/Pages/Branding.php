<?php

namespace App\Filament\Resources\Software\Pages;

use App\Services\Mail\EmailDesign;
use App\Services\ToolFace;
use App\Support\PageCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The name and the logo of an online tool that has a look of its own. The tool keeps and checks them, also what an SVG may hold;
 * this website shows them on the sign-in and first setup of that tool, beside its licence in My account, and in account e-mails
 * (App\Services\ToolFace). Its product page keeps the menu and footer of this website.
 */
class Branding extends ProjectPage
{
    private const PICTURES = [
        'light' => ['Logo for a light background', 'Sign-in, My account and e-mails.'],
        'dark' => ['Logo for a dark background', 'The side menu.'],
        'icon' => ['App icon', 'The side menu when it is folded, and the app on a phone. Square, 512 pixels or more.'],
        'favicon' => ['Favicon', 'The browser tab. Square.'],
    ];

    protected static ?string $section = 'branding';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static ?string $navigationLabel = 'Branding';

    protected string $view = 'filament.pages.software.branding';

    /** @var array<string, mixed>|null null while the tool does not answer */
    public ?array $data = null;

    /** @var array<string, mixed> what counts now, as the tool told it */
    public array $now = [];

    /** @var array<string, mixed>|null what "back to the one before" brings */
    public ?array $before = null;

    /** @var array<string, string> the fonts that come with the tool, for Bangla and English together when is empty */
    public array $fonts = [];

    /** @var array<string, string> its fonts for English alone */
    public array $fontsEn = [];

    /** @var list<array{name: string, main: string, accent: string}> pairs of colours to choose with one click */
    public array $themes = [];

    /** The address of the plain mark, with {main} and {accent} in it, for a tool that draws it in any colours. */
    public ?string $markIn = null;

    /** @var array<string, array<string, string>> the font files of the tool for Bangla (bn) and English (en), for the preview */
    public array $fontFiles = [];

    /** The app icon as a square PNG, drawn by the browser, because phones show no SVG. */
    public ?string $app = null;

    /** The light logo as PNG, drawn by the browser from an SVG, because mail programs show no SVG. */
    public ?string $mail = null;

    public ?string $silent = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->show($this->ask('branding'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Name')->columns(2)->schema([
                TextInput::make('name')->label('In Bangla')->required()->maxLength(60)->live(onBlur: true),
                TextInput::make('name_en')->label('In English')->required()->maxLength(60)->live(onBlur: true),
                TextInput::make('title')->label('Browser title in Bangla')->maxLength(80)->live(onBlur: true)->placeholder(fn (): ?string => $this->data['name'] ?? null)->visible(fn (): bool => $this->has('title')),
                TextInput::make('title_en')->label('Browser title in English')->maxLength(80)->live(onBlur: true)->placeholder(fn (): ?string => $this->data['name_en'] ?? null)->visible(fn (): bool => $this->has('title_en'))
                    ->helperText('Empty: the name.'),
            ]),
            // Only for a tool that lets it be chosen: it then tells its `main` colour by itself.
            Section::make(fn (): string => $this->themes === [] ? 'Colour' : 'Colours of your own')->visible(fn (): bool => isset($this->now['main']))->columns(fn (): int => isset($this->now['accent']) ? 2 : 1)->schema([
                ColorPicker::make('main')->label('Main colour')->required()->regex('/^#[0-9a-fA-F]{6}$/')->live(onBlur: true)
                    ->helperText('Menus and main buttons, with white letters on it. The tool refuses a colour that is too light for that.'),
                ColorPicker::make('accent')->label('Supporting colour')->required()->regex('/^#[0-9a-fA-F]{6}$/')->live(onBlur: true)->visible(fn (): bool => isset($this->now['accent']))
                    ->helperText(fn (): string => $this->special('accent_hint') ?? ($this->special('accent_letters') === null ? 'Lines, marks and small badges, with dark letters on it. The tool refuses a colour that is too dark for that.'
                        : 'Marks and small buttons, with white letters on it. The tool refuses a colour that is too light for that.')),
            ]),
            Section::make('Font')->visible(fn (): bool => $this->fonts !== [])->columns(fn (): int => $this->fontsEn === [] ? 1 : 2)->schema([
                Select::make('font')->label(fn (): string => $this->special('font_labels')[0] ?? ($this->fontsEn === [] ? 'Font inside the software' : 'Bangla letters inside the software'))->options(fn (): array => $this->storeFont() + $this->fonts)->required()->selectablePlaceholder(false)->native(false)->live()
                    ->helperText(fn (): string => $this->special('font_hint') ?? ($this->storeFont() === [] ? 'Printed papers keep their font.' : 'The font of the store is the one in Theme & colours, and changes with it. A customer can choose another one in its own settings, where the software has that. PDFs keep their font.')),
                Select::make('font_en')->label(fn (): string => $this->special('font_labels')[1] ?? 'English letters inside the software')->options(fn (): array => $this->storeFont() + $this->fontsEn)->required()->selectablePlaceholder(false)->native(false)->live()->visible(fn (): bool => $this->fontsEn !== []),
            ]),
            Section::make('Pictures')->description('PNG or SVG, 2 MB at most. Without a picture the name stands there as plain text.')->schema([
                Grid::make(2)->schema(array_map(fn (string $key, array $words) => Grid::make(1)->schema([
                    FileUpload::make($key)->label($words[0])->helperText($words[1])->acceptedFileTypes(['image/png', 'image/svg+xml'])->maxSize(2048)->storeFiles(false)->live()->previewable(false),
                    Checkbox::make("clear.$key")->label('Take away the picture that is there now')->live()->visible(fn (): bool => filled($this->now['pictures'][$key] ?? null)),
                ]), array_keys(self::PICTURES), self::PICTURES)),
            ]),
        ]);
    }

    protected function getViewData(): array
    {
        $shown = [];
        foreach (array_keys(self::PICTURES) as $picture) {
            $shown[$picture] = ($this->data['clear'][$picture] ?? false) ? null : ($this->now['pictures'][$picture] ?? null);
            $file = $this->file($picture);
            if ($file !== null && ($bytes = $this->bytes($file)) !== null) {
                // Only ever put into an <img>, where a script in an SVG does not run.
                $shown[$picture] = 'data:'.(str_starts_with($bytes, "\x89PNG") ? 'image/png' : 'image/svg+xml').';base64,'.base64_encode($bytes);
            }
        }

        $chosen = array_filter(array_map(fn (string $part): ?string => isset($this->now[$part]) && preg_match('/^#[0-9a-fA-F]{6}$/D', (string) ($this->data[$part] ?? '')) ? strtoupper($this->data[$part]) : null, ['main' => 'main', 'accent' => 'accent']));
        // The tool reckons the dark shade from the main colour. Until it is saved this is close enough.
        if ($this->themes !== [] && ! $this->special('top_menu') && isset($chosen['main']) && $chosen['main'] !== strtoupper($this->now['main'])) {
            $chosen['deep'] = EmailDesign::mix($chosen['main'], '#000000', 0.45);
        }
        $colours = $chosen + ($this->now['colours'] ?? []);
        $mark = $this->markIn === null || ! isset($colours['main'], $colours['accent']) ? asset("images/tools/{$this->code()}.svg") : strtr($this->markIn, ['{main}' => ltrim($colours['main'], '#'), '{accent}' => ltrim($colours['accent'], '#')]);

        return ['shown' => $shown, 'name' => $this->data['name'] ?? '', 'title' => ($this->data['title'] ?? null) ?: ($this->data['name'] ?? ''), 'draws' => str_starts_with((string) $shown['light'], 'data:image/svg'),
            // Drawn only from a new file: the one that is there has its PNG already.
            'drawsApp' => array_key_exists('app', $this->now['pictures'] ?? []) && (str_starts_with((string) $shown['icon'], 'data:image/') || $this->drawsMark($shown['icon'])),
            'topMenu' => (bool) $this->special('top_menu'), 'accentLetters' => $this->special('accent_letters') ?? '#16242A', 'letters' => $this->letters(), 'mark' => $mark, 'colours' => $colours];
    }

    /** One click fills in both colours. They count after saving, like everything else here. */
    public function theme(int $number): void
    {
        $theme = $this->themes[$number] ?? null;
        if ($theme !== null) {
            $this->data['main'] = $theme['main'];
            $this->data['accent'] = $theme['accent'];
        }
    }

    /** How the page differs for this tool ("branding_page" in config/tools.php). */
    private function special(string $key): mixed
    {
        return config("tools.{$this->code()}.branding_page.$key");
    }

    /** @return array<string, string> */
    private function storeFont(): array
    {
        return $this->special('store_font') === false ? [] : ['store' => 'Font of the store'];
    }

    /** Without an icon the plain mark is drawn for phones, in the colours that are chosen. */
    private function drawsMark(?string $icon): bool
    {
        return $icon === null && $this->markIn !== null && $this->special('mark_as_app');
    }

    /** @return array<string, string> addresses of the chosen fonts, English before Bangla */
    private function letters(): array
    {
        $files = ['en' => $this->fontFiles['en'][$this->data['font_en'] ?? ''] ?? null, 'bn' => $this->fontFiles['bn'][$this->data['font'] ?? ''] ?? null];

        return array_filter($files, fn (mixed $file): bool => is_string($file) && preg_match('#^https?://[\w./:-]+\.woff2$#D', $file) === 1);
    }

    /** Only what the tool tells can be chosen for it. */
    private function has(string $part): bool
    {
        return array_key_exists($part, $this->now);
    }

    protected function getHeaderActions(): array
    {
        return [
            self::withReason(Action::make('back')->label('Back to the one before')->icon('heroicon-o-arrow-uturn-left')->color('gray')->visible(fn (): bool => $this->before !== null)
                ->modalDescription(fn (): string => 'Name, colours, fonts and pictures change places with the ones before'.($this->before ? ' ("'.$this->before['name'].'")' : '').'. Customers see it at once.'),
                fn (array $data) => $this->took($this->tell('branding/back', [], $data['reason'], null, 'The one before is back'))),
            Action::make('save')->label('Save and show to everybody')->icon('heroicon-o-check')->visible(fn (): bool => $this->data !== null)
                // A mistake in the form shows before the reason is asked for.
                ->mountUsing(function (Schema $schema): void {
                    $this->form->validate();
                    $schema->fill();
                })
                ->schema([self::reason()])->modalWidth('md')->action(fn (array $data) => $this->save($data['reason'])),
        ];
    }

    public function save(string $reason): void
    {
        $values = $this->form->getState();
        $pictures = [];
        foreach (array_keys(self::PICTURES) as $picture) {
            $file = $this->file($picture);
            if ($file !== null) {
                $pictures[$picture] = base64_encode((string) $this->bytes($file));
            } elseif ($values['clear'][$picture] ?? false) {
                $pictures[$picture] = null;
            }
        }
        // Without this the tool uses a PNG logo itself, and shows the name when the logo is an SVG.
        if (isset($pictures['light']) && $this->mail !== null && ! str_starts_with((string) base64_decode($pictures['light']), "\x89PNG")) {
            $pictures['mail'] = $this->mail;
        }
        $icon = array_key_exists('icon', $pictures) ? $pictures['icon'] : ($this->now['pictures']['icon'] ?? null);
        if ((isset($pictures['icon']) || $this->drawsMark($icon)) && $this->app !== null && array_key_exists('app', $this->now['pictures'])) {
            $pictures['app'] = $this->app;
        }
        $names = ['name' => $values['name'], 'name_en' => $values['name_en']] + array_intersect_key($values, array_flip(array_filter(['font', 'font_en', 'main', 'accent'], fn (string $part): bool => isset($values[$part]))))
            + array_filter(['title' => $values['title'] ?? null, 'title_en' => $values['title_en'] ?? null], $this->has(...), ARRAY_FILTER_USE_KEY);
        $this->took($this->tell('branding/save', $names + ['pictures' => (object) $pictures], $reason, $values['name_en'], 'Everybody sees it now',
            $names + ['pictures' => array_map(fn (?string $picture): string => $picture === null ? 'taken away' : 'new', $pictures)]),
            [$values['name'], $values['name_en']] !== [$this->now['name'], $this->now['name_en']]);
    }

    /** @param array<string, mixed>|null $answer null when the tool refused, so what was typed stays */
    protected function took(?array $answer, bool $renamed = true): void
    {
        if ($answer === null) {
            return;
        }
        app(ToolFace::class)->keep($this->code(), $answer);
        // The checkout, the order and the invoice take the name from the product. A new colour alone does not rename it: its sales page may have a longer name.
        if ($renamed) {
            $this->getRecord()->update(['name' => ['en' => $answer['name_en'], 'bn' => $answer['name']]]);
        }
        PageCache::flush();
        $this->show($answer);
    }

    /** @param array<string, mixed>|null $answer */
    protected function show(?array $answer): void
    {
        $this->silent = $answer === null ? $this->problem : null;
        if ($answer === null) {
            return;
        }
        $this->now = array_intersect_key($answer, array_flip(['name', 'name_en', 'title', 'title_en', 'pictures', 'colours', 'main', 'accent']));
        $this->before = $answer['before'] ?? null;
        $this->fonts = $answer['fonts'] ?? [];
        $this->fontsEn = $answer['fonts_en'] ?? [];
        $this->themes = $answer['themes'] ?? [];
        $this->markIn = $answer['mark'] ?? null;
        $this->fontFiles = $answer['font_files'] ?? [];
        $this->mail = $this->app = null;
        $this->form->fill(['title' => $answer['title'] ?? null, 'title_en' => $answer['title_en'] ?? null, 'accent' => $answer['accent'] ?? null, 'font_en' => $answer['font_en'] ?? 'store', 'name' => $answer['name'], 'name_en' => $answer['name_en'], 'font' => $answer['font'] ?? 'store', 'main' => $answer['main'] ?? null]);
    }

    private function file(string $picture): ?TemporaryUploadedFile
    {
        $file = collect((array) ($this->data[$picture] ?? []))->first();

        return $file instanceof TemporaryUploadedFile ? $file : null;
    }

    private function bytes(TemporaryUploadedFile $file): ?string
    {
        return $file->exists() && $file->getSize() <= 2 * 1024 * 1024 ? $file->get() : null;
    }
}
