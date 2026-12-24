<?php

namespace App\Filament\Support;

use App\Support\ImageOptimizer;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Shared admin form pieces. Every translatable field is stored as {"en": "...", "bn": "..."}
 * and edited side by side, so editors always see both languages.
 */
class Fields
{
    public static function text(string $name, string $label, bool $required = false, ?string $help = null): Grid
    {
        return Grid::make(2)->schema([
            TextInput::make("$name.en")->label("$label · English")->required($required)->maxLength(500)->helperText($help),
            TextInput::make("$name.bn")->label("$label · বাংলা")->maxLength(500),
        ])->columnSpanFull();
    }

    public static function textarea(string $name, string $label, bool $required = false, int $rows = 3): Grid
    {
        return Grid::make(2)->schema([
            Textarea::make("$name.en")->label("$label · English")->rows($rows)->required($required),
            Textarea::make("$name.bn")->label("$label · বাংলা")->rows($rows),
        ])->columnSpanFull();
    }

    public static function rich(string $name, string $label): Tabs
    {
        $toolbar = [['bold', 'italic', 'underline', 'strike', 'link'], ['h2', 'h3'], ['blockquote', 'bulletList', 'orderedList'], ['table', 'attachFiles'], ['undo', 'redo']];

        return Tabs::make($label)->tabs([
            Tab::make('English')->schema([
                RichEditor::make("$name.en")->hiddenLabel()->toolbarButtons($toolbar)->fileAttachmentsDisk('public_uploads')->fileAttachmentsDirectory('editor'),
            ]),
            Tab::make('বাংলা')->schema([
                RichEditor::make("$name.bn")->hiddenLabel()->toolbarButtons($toolbar)->fileAttachmentsDisk('public_uploads')->fileAttachmentsDirectory('editor'),
            ]),
        ])->columnSpanFull();
    }

    public static function image(string $name, string $label = 'Image', string $dir = 'images'): FileUpload
    {
        return FileUpload::make($name)->label($label)->image()->disk('public_uploads')->directory($dir)
            ->imageEditor()->maxSize(8192)->visibility('public')
            ->helperText('JPG and PNG are resized and saved as WebP automatically, so pages stay fast.')
            // A picture that came with the website starts with "/" and is not on the upload disk. Without this the form
            // drops it, and the page cannot be saved until somebody uploads every picture again.
            ->afterStateHydrated(function (FileUpload $component): void {
                $builtIn = array_filter(Arr::wrap($component->getRawState()), self::isBuiltIn(...));
                $builtIn === [] ? $component->hydrateFiles() : $component->rawState($builtIn);
            })
            ->getUploadedFileUsing(fn (FileUpload $component, string $file, string|array|null $storedFileNames): ?array => self::isBuiltIn($file)
                ? ['name' => basename($file), 'size' => 0, 'type' => null, 'url' => asset($file)]
                : $component->getUploadedFile($file, $storedFileNames))
            ->saveUploadedFileUsing(fn (FileUpload $component, $file) => ($path = $component->saveUploadedFile($file))
                ? ImageOptimizer::optimize($component->getDisk(), $path) : null);
    }

    private static function isBuiltIn(mixed $file): bool
    {
        return is_string($file) && str_starts_with($file, '/images/') && ! str_contains($file, '..');
    }

    /** A repeater of short bilingual lines ("points", "bullets"). */
    public static function lines(string $name, string $label, string $key = 'text'): Repeater
    {
        return Repeater::make($name)->label($label)->schema([
            Grid::make(2)->schema([
                TextInput::make("$key.en")->label('English')->required(),
                TextInput::make("$key.bn")->label('বাংলা'),
            ]),
        ])->defaultItems(0)->reorderable()->collapsible()->itemLabel(fn (array $state) => $state[$key]['en'] ?? null)->columnSpanFull();
    }

    /** Bilingual FAQ list (question + answer). */
    public static function faqs(string $name = 'faqs', string $label = 'FAQs'): Repeater
    {
        return Repeater::make($name)->label($label)->schema([
            self::text('question', 'Question', true),
            self::textarea('answer', 'Answer', true),
        ])->defaultItems(0)->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['question']['en'] ?? null)->columnSpanFull();
    }

    public static function slug(string $from = 'title.en'): TextInput
    {
        return TextInput::make('slug')->required()->maxLength(190)
            ->unique(ignoreRecord: true)
            ->rules(['regex:/^[a-z0-9]+(?:[-\/][a-z0-9]+)*$/'])
            ->helperText('URL part, e.g. "facebook-ads". Lowercase letters, numbers and dashes.');
    }

    public static function division(bool $required = true): Select
    {
        return Select::make('division')->options(['studio' => 'GeckoX Studio (marketing)', 'technology' => 'GeckoX Technology (development)'])->required($required)->native(false);
    }

    public static function seo(): Section
    {
        return Section::make('SEO & sharing')->description('Leave empty to use the title and summary automatically.')->collapsed()->schema([
            self::text('seo.title', 'Meta title'),
            self::textarea('seo.description', 'Meta description', false, 2),
            self::keywords(),
            self::image('seo.og_image', 'Share image (1200×630)', 'og'),
        ])->columnSpanFull();
    }

    /**
     * Focus keywords: printed as <meta name="keywords"> and, more usefully, checked against the places search engines
     * actually read (title, description, address, main heading), so the editor sees what to fix.
     */
    public static function keywords(string $titleField = 'title.en'): Grid
    {
        return Grid::make(1)->schema([
            TagsInput::make('seo.keywords')->label('Focus keywords')->placeholder('Type a keyword and press Enter')
                ->splitKeys([',', 'Tab'])->reorderable()
                ->helperText('The words a buyer types into Google, e.g. "pharmacy software Bangladesh". Use 1–3, in English or Bangla.'),
            Placeholder::make('seo_check')->label('Keyword check')->live()
                ->content(function (Get $get) use ($titleField) {
                    $words = array_filter((array) $get('seo.keywords'));
                    if (! $words) {
                        return 'Add a keyword to see where it appears.';
                    }
                    $places = [
                        'Meta title' => trim(($get('seo.title.en') ?? '').' '.($get('seo.title.bn') ?? '')) ?: (($get($titleField) ?? '').' '.($get(str_replace('.en', '.bn', $titleField)) ?? '')),
                        'Meta description' => ($get('seo.description.en') ?? '').' '.($get('seo.description.bn') ?? ''),
                        'Page address' => str_replace('-', ' ', (string) $get('slug')),
                        'Main heading' => ($get($titleField) ?? '').' '.($get(str_replace('.en', '.bn', $titleField)) ?? ''),
                    ];
                    $rows = [];
                    foreach ($words as $w) {
                        $cells = [];
                        foreach ($places as $label => $text) {
                            $hit = mb_stripos((string) $text, (string) $w) !== false;
                            $cells[] = '<span style="margin-right:14px;white-space:nowrap;color:'.($hit ? '#15803d' : '#b45309').'">'.($hit ? '✓ ' : '✗ ').e($label).'</span>';
                        }
                        $rows[] = '<div style="margin:2px 0"><strong>'.e($w).'</strong> &nbsp; '.implode('', $cells).'</div>';
                    }

                    return new HtmlString(implode('', $rows));
                }),
        ])->columnSpanFull();
    }

    public static function slugify(?string $value): string
    {
        return Str::slug((string) $value);
    }

    public static function heroicons(): array
    {
        $names = ['megaphone', 'chart-bar', 'chart-pie', 'presentation-chart-line', 'cursor-arrow-rays', 'magnifying-glass', 'video-camera', 'camera', 'photo',
            'pencil-square', 'paint-brush', 'swatch', 'sparkles', 'light-bulb', 'rocket-launch', 'bolt', 'fire', 'trophy', 'star', 'heart',
            'code-bracket', 'code-bracket-square', 'command-line', 'cpu-chip', 'server', 'server-stack', 'cloud', 'cube', 'cube-transparent', 'puzzle-piece',
            'device-phone-mobile', 'computer-desktop', 'window', 'globe-alt', 'globe-asia-australia', 'link', 'shopping-cart', 'shopping-bag', 'credit-card', 'banknotes',
            'currency-bangladeshi', 'receipt-percent', 'building-storefront', 'building-office', 'briefcase', 'users', 'user-group', 'chat-bubble-left-right', 'envelope', 'phone',
            'shield-check', 'lock-closed', 'key', 'finger-print', 'check-badge', 'check-circle', 'clock', 'calendar-days', 'arrow-trending-up', 'adjustments-horizontal',
            'cog-6-tooth', 'wrench-screwdriver', 'document-text', 'clipboard-document-check', 'academic-cap', 'book-open', 'lifebuoy', 'map', 'truck', 'beaker', 'language', 'squares-2x2', 'arrow-path', 'inbox-stack', 'qr-code', 'tag', 'ticket', 'bell-alert', 'home-modern', 'film', 'musical-note', 'newspaper', 'eye', 'hand-thumb-up', 'scale',
            'arrows-right-left', 'building-office-2', 'calculator', 'document-check', 'document-magnifying-glass', 'funnel', 'gift', 'identification', 'microphone', 'queue-list', 'share', 'shield-exclamation', 'signal-slash', 'table-cells'];

        return array_combine($names, $names);
    }
}
