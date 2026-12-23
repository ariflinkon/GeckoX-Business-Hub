<?php

namespace App\Filament\Pages\Settings;

use App\Services\FontKit;
use App\Services\ToolFonts;
use App\Support\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

class AppearanceSettings extends SettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Website & Content';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static ?string $navigationLabel = 'Theme & colours';

    protected static ?string $title = 'Theme & colours';

    protected static ?int $navigationSort = 20;

    public static function group(): string
    {
        return 'theme';
    }

    public const PRESETS = [
        'pine' => ['label' => 'Pine & spark on white (default)', 'primary' => '#2A4E45', 'primary_ink' => '#FFFFFF', 'accent' => '#D8FF85', 'ink' => '#0B0D0C', 'paper' => '#FFFFFF', 'surface' => '#F7F9F2', 'muted' => '#5A625F', 'line' => '#E5E8E3', 'dark' => '#0A211F', 'deep' => '#2A4E45', 'night' => '#0A0B0B', 'night_ink' => '#F4F6F2', 'live' => '#22C55E'],
        'gecko' => ['label' => 'Gecko green', 'primary' => '#0F7A4A', 'primary_ink' => '#FFFFFF', 'accent' => '#C8F031', 'ink' => '#10140F', 'paper' => '#F6F5F0', 'surface' => '#FFFFFF', 'muted' => '#5E6660', 'line' => '#DEDDD4', 'dark' => '#0C110D'],
        'ocean' => ['label' => 'Deep ocean', 'primary' => '#1D4ED8', 'primary_ink' => '#FFFFFF', 'accent' => '#7DD3FC', 'ink' => '#0B1220', 'paper' => '#F4F6FA', 'surface' => '#FFFFFF', 'muted' => '#5B6478', 'line' => '#DCE1EA', 'dark' => '#0A0F1C'],
        'ember' => ['label' => 'Ember orange', 'primary' => '#E4572E', 'primary_ink' => '#FFFFFF', 'accent' => '#FFD166', 'ink' => '#1A1410', 'paper' => '#FAF6F1', 'surface' => '#FFFFFF', 'muted' => '#6E625A', 'line' => '#E8DFD5', 'dark' => '#17110D'],
        'graphite' => ['label' => 'Graphite & lime', 'primary' => '#111111', 'primary_ink' => '#FFFFFF', 'accent' => '#D4FF3A', 'ink' => '#111111', 'paper' => '#F3F3F1', 'surface' => '#FFFFFF', 'muted' => '#5F5F5B', 'line' => '#DDDDD8', 'dark' => '#0B0B0B'],
        'plum' => ['label' => 'Plum', 'primary' => '#6D28D9', 'primary_ink' => '#FFFFFF', 'accent' => '#FDE047', 'ink' => '#140F1F', 'paper' => '#F7F5FB', 'surface' => '#FFFFFF', 'muted' => '#635C72', 'line' => '#E2DDEC', 'dark' => '#100B1A'],
    ];

    protected function fields(): array
    {
        $fonts = config('geckox.fonts');
        $opts = fn (string $k) => array_combine($fonts[$k], $fonts[$k]);
        $hex = ['regex:/^#[0-9A-Fa-f]{6}$/'];

        return [
            Section::make('Brand colours')->description('Changes apply to the whole website instantly. Use "Load a preset" above to start from a ready palette.')->schema([
                Grid::make(3)->schema([
                    ColorPicker::make('primary')->label('Primary (buttons, links)')->required()->rules($hex),
                    ColorPicker::make('primary_ink')->label('Text on primary')->required()->rules($hex),
                    ColorPicker::make('accent')->label('Accent (highlights)')->required()->rules($hex),
                ]),
                Grid::make(3)->schema([
                    ColorPicker::make('ink')->label('Main text')->required()->rules($hex),
                    ColorPicker::make('paper')->label('Page background')->required()->rules($hex),
                    ColorPicker::make('surface')->label('Cards background')->required()->rules($hex),
                ]),
                Grid::make(3)->schema([
                    ColorPicker::make('muted')->label('Secondary text')->required()->rules($hex),
                    ColorPicker::make('line')->label('Borders')->required()->rules($hex),
                    ColorPicker::make('dark')->label('Deep green: dark sections & footer')->required()->rules($hex),
                ]),
                Grid::make(3)->schema([
                    ColorPicker::make('deep')->label('Second deep green (blocks, testimonials)')->required()->rules($hex),
                    ColorPicker::make('night')->label('Dark mode page background')->required()->rules($hex),
                    ColorPicker::make('night_ink')->label('Dark mode text')->required()->rules($hex),
                ]),
                Grid::make(3)->schema([
                    ColorPicker::make('live')->label('"Live" dot (online status)')->required()->rules($hex),
                    ColorPicker::make('hero_bg')->label('Brand colour blocks')->helperText('The solid colour behind the title on every product and service page, and the bar under the Products menu.')->required()->rules($hex),
                ]),
            ]),
            Section::make('Division colours')->schema([
                Grid::make(2)->schema([
                    ColorPicker::make('studio')->label('GeckoX Studio colour')->required()->rules($hex),
                    ColorPicker::make('technology')->label('GeckoX Technology colour')->required()->rules($hex),
                ]),
            ]),
            Section::make('Typography & shape')->description('Pick English and Bangla fonts separately. When you save, the fonts are copied to this website, so pages never wait on Google. Travel & Umrah uses them too, unless another font is chosen on its Branding page.')->schema([
                Grid::make(2)->schema([
                    Select::make('font_display_en')->label('Headings · English')->options($opts('display_en'))->required()->native(false),
                    Select::make('font_body_en')->label('Body text · English')->options($opts('body_en'))->required()->native(false),
                    Select::make('font_display_bn')->label('Headings · বাংলা')->options($opts('display_bn'))->required()->native(false),
                    Select::make('font_body_bn')->label('Body text · বাংলা')->options($opts('body_bn'))->required()->native(false),
                ]),
                Select::make('radius')->label('Corner style')->options(['sharp' => 'Sharp', 'soft' => 'Soft (default)', 'round' => 'Round'])->native(false),
                Select::make('width')->label('Page width')->native(false)
                    ->options(['narrow' => 'Narrow: more space at the sides', 'wide' => 'Wide (default): less space at the sides', 'wider' => 'Extra wide: for big screens'])
                    ->helperText('How much room the content takes on laptops and desktops. Phones and tablets keep their current edges.'),
            ]),
            Section::make('Custom CSS')->collapsed()->schema([
                Textarea::make('custom_css')->rows(8)->helperText('Advanced: extra CSS loaded on every page.'),
            ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preset')->label('Load a preset')->icon('heroicon-o-sparkles')->color('gray')
                ->schema([Select::make('preset')->options(collect(self::PRESETS)->map(fn ($p) => $p['label']))->required()])
                ->action(function (array $data) {
                    $preset = self::PRESETS[$data['preset']];
                    unset($preset['label']);
                    $this->form->fill(array_merge($this->form->getRawState(), $preset));
                }),
            Action::make('preview')->label('View website')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')->url(url('/'), true),
        ];
    }

    /** After saving, self-host the picked fonts (only when the choice changed or was never built). */
    public function save(): void
    {
        parent::save();
        $theme = app(Settings::class)->group('theme');
        if (empty($theme['font_faces']) || ($theme['font_families'] ?? []) !== FontKit::families($theme)) {
            if ($error = app(FontKit::class)->rebuild($theme)) {
                Notification::make()->title('Fonts are loading from Google for now')
                    ->body('They could not be copied to this site: '.$error.' Save again to retry.')->warning()->send();

                return;
            }
        }
        if (app(ToolFonts::class)->send() !== []) {
            Notification::make()->title('A tool did not answer')->body('It gets the fonts within the hour.')->warning()->send();
        }
    }
}
