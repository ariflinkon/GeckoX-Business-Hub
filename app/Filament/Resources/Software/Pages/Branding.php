<?php

namespace App\Filament\Resources\Software\Pages;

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
        'icon' => ['Small icon', 'The side menu when it is folded. Square.'],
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

    /** @var array<string, string> the fonts that come with the tool */
    public array $fonts = [];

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
            ]),
            // Only for a tool that lets it be chosen: it then tells its `main` colour by itself.
            Section::make('Colour')->visible(fn (): bool => isset($this->now['main']))->schema([
                ColorPicker::make('main')->label('Main colour')->required()->regex('/^#[0-9a-fA-F]{6}$/')->live(onBlur: true)
                    ->helperText('Menus and main buttons, with white letters on it. The tool refuses a colour that is too light for that.'),
            ]),
            Section::make('Font')->visible(fn (): bool => $this->fonts !== [])->schema([
                Select::make('font')->label('Font inside the software')->options(fn (): array => ['store' => 'Font of the store'] + $this->fonts)->required()->selectablePlaceholder(false)->native(false)
                    ->helperText('The font of the store is the one in Theme & colours, and changes with it. An agency can choose another one in its own settings. PDFs keep their font.'),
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

        return ['shown' => $shown, 'name' => $this->data['name'] ?? '', 'draws' => str_starts_with((string) $shown['light'], 'data:image/svg'), 'mark' => asset("images/tools/{$this->code()}.svg"), 'colours' => (isset($this->now['main']) && preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($this->data['main'] ?? '')) ? ['main' => $this->data['main']] : []) + ($this->now['colours'] ?? [])];
    }

    protected function getHeaderActions(): array
    {
        return [
            self::withReason(Action::make('back')->label('Back to the one before')->icon('heroicon-o-arrow-uturn-left')->color('gray')->visible(fn (): bool => $this->before !== null)
                ->modalDescription(fn (): string => 'Name, font and pictures change places with the ones before'.($this->before ? ' ("'.$this->before['name'].'")' : '').'. Customers see it at once.'),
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
        $names = ['name' => $values['name'], 'name_en' => $values['name_en']] + (isset($values['font']) ? ['font' => $values['font']] : []) + (isset($values['main']) ? ['main' => $values['main']] : []);
        $this->took($this->tell('branding/save', $names + ['pictures' => (object) $pictures], $reason, $values['name_en'], 'Everybody sees it now',
            $names + ['pictures' => array_map(fn (?string $picture): string => $picture === null ? 'taken away' : 'new', $pictures)]));
    }

    /** @param array<string, mixed>|null $answer null when the tool refused, so what was typed stays */
    protected function took(?array $answer): void
    {
        if ($answer === null) {
            return;
        }
        app(ToolFace::class)->keep($this->code(), $answer);
        // The checkout, the order and the invoice take the name from the product.
        $this->getRecord()->update(['name' => ['en' => $answer['name_en'], 'bn' => $answer['name']]]);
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
        $this->now = array_intersect_key($answer, array_flip(['name', 'name_en', 'pictures', 'colours', 'main']));
        $this->before = $answer['before'] ?? null;
        $this->fonts = $answer['fonts'] ?? [];
        $this->mail = null;
        $this->form->fill(['name' => $answer['name'], 'name_en' => $answer['name_en'], 'font' => $answer['font'] ?? 'store', 'main' => $answer['main'] ?? null]);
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
