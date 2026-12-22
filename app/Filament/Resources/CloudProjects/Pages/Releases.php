<?php

namespace App\Filament\Resources\CloudProjects\Pages;

use App\Models\AppRelease;
use App\Services\ToolAdmin;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Validation\Rules\Unique;

/** Phone and desktop apps of the tool. They live on this website; the tool and its apps ask for the newest published one. */
class Releases extends ProjectPage implements HasTable
{
    use InteractsWithTable;

    /** Only for a tool with phone or desktop apps. */
    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters) && (bool) config('tools.'.($parameters['record'] ?? null)?->license_product_code.'.apps');
    }

    /** What may be uploaded per platform. iPhone apps come from the App Store only. */
    private const FILES = ['android' => ['apk'], 'windows' => ['exe', 'msix'], 'macos' => ['dmg', 'pkg'], 'ios' => []];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?string $navigationLabel = 'App releases';

    protected string $view = 'filament.pages.cloud-project.table';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => AppRelease::query()->where('product_code', $this->code())->with('publisher'))
            ->columns([
                TextColumn::make('platform')->formatStateUsing(fn (string $state) => AppRelease::PLATFORMS[$state] ?? $state)->weight('medium'),
                TextColumn::make('version')->description(fn (AppRelease $r) => "build {$r->build}"),
                TextColumn::make('min_build')->label('Oldest build allowed')->formatStateUsing(fn (int $state) => $state === 0 ? 'any' : $state),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'published' => 'success', 'withdrawn' => 'danger', default => 'gray'
                })->description(fn (AppRelease $r) => $r->published_at?->timezone('Asia/Dhaka')->format('d M Y').($r->publisher ? ' by '.$r->publisher->name : '')),
                TextColumn::make('notes')->label('Notes')->state(fn (AppRelease $r) => $r->notes['en'] ?? null)->description(fn (AppRelease $r) => $r->notes['bn'] ?? null)->wrap()->limit(120)->placeholder('—'),
                TextColumn::make('source')->label('File')->state(fn (AppRelease $r) => $r->url ?? ($r->size ? Number::fileSize($r->size, 1) : null))->limit(40)->placeholder('Missing')
                    ->description(fn (AppRelease $r) => $r->sha256 ? 'SHA-256 '.substr($r->sha256, 0, 12).'…' : null)->tooltip(fn (AppRelease $r) => $r->sha256),
                TextColumn::make('downloads')->numeric(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([SelectFilter::make('platform')->options(AppRelease::PLATFORMS), SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published', 'withdrawn' => 'Withdrawn'])])
            ->recordActions([
                self::withReason(Action::make('publish')->icon('heroicon-o-rocket-launch')->color('success')->visible(fn (AppRelease $r) => $r->status !== 'published')
                    ->modalDescription('Apps of an older build are told about it at once, and the download address gives this one.'),
                    fn (AppRelease $r, array $data) => $this->publish($r, $data['reason'])),
                ActionGroup::make([
                    self::withReason(Action::make('require')->label('Require this update')->icon('heroicon-o-exclamation-triangle')->color('warning')->visible(fn (AppRelease $r) => $r->status === 'published' && $r->min_build < $r->build)
                        ->modalDescription('Every older build stops working until it is updated.'),
                        fn (AppRelease $r, array $data) => $this->record($r, 'release.required', $data['reason'], ['min_build' => $r->build], 'The update is required now')),
                    self::withReason(Action::make('withdraw')->icon('heroicon-o-arrow-uturn-left')->color('danger')->visible(fn (AppRelease $r) => $r->status === 'published')
                        ->modalDescription('It can no longer be downloaded. The newest earlier published build takes its place.'),
                        fn (AppRelease $r, array $data) => $this->record($r, 'release.withdrawn', $data['reason'], ['status' => 'withdrawn'], 'Withdrawn')),
                    Action::make('download')->icon('heroicon-o-arrow-down-tray')->visible(fn (AppRelease $r) => $r->file !== null)->action(fn (AppRelease $r) => Storage::disk('local')->download($r->file, $r->fileName())),
                ]),
            ])
            ->emptyStateHeading('No app yet')
            ->emptyStateDescription('The phone and desktop apps are published here when they are ready.');
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('add')->label('Add a release')->icon('heroicon-o-plus')->modalWidth('2xl')->modalDescription('It is saved as a draft. Nobody sees it until you publish it.')->schema([
            Grid::make(3)->schema([
                Select::make('platform')->options(AppRelease::PLATFORMS)->required()->live()->selectablePlaceholder(false)->default('android'),
                TextInput::make('version')->required()->maxLength(20)->regex('/^\d+\.\d+\.\d+$/')->validationMessages(['regex' => 'Three numbers with dots, such as 1.2.0.'])->placeholder('1.0.0'),
                TextInput::make('build')->integer()->required()->minValue(1)->maxValue(2000000000)
                    ->unique(AppRelease::class, 'build', ignoreRecord: false, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('product_code', $this->code())->where('platform', $get('platform'))->where('channel', 'stable'))
                    ->validationMessages(['unique' => 'This platform already has a release with this build number.']),
            ]),
            FileUpload::make('file')->label('App file')->disk('local')->directory('app-releases')->visibility('private')->maxSize(512 * 1024)->visible(fn (Get $get) => self::files($get) !== [])
                ->helperText(fn (Get $get) => 'A .'.implode(' or .', self::files($get)).' file. If it is larger than this server accepts, give a link instead.')
                ->rule(fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                    if (! in_array(strtolower($value->getClientOriginalExtension()), self::files($get), true)) {
                        $fail('This is not an app file for this platform.');
                    }
                })
                ->getUploadedFileNameForStorageUsing(fn ($file) => bin2hex(random_bytes(16)).'.'.strtolower($file->getClientOriginalExtension())),
            TextInput::make('url')->label('Or a link')->url()->startsWith('https://')->maxLength(500)->placeholder('https://')->requiredWithout('file')->helperText('App Store, Play Store or a file somewhere else.'),
            TextInput::make('sha256')->label('SHA-256 of the linked file')->regex('/^[0-9a-fA-F]{64}$/')->helperText('For a link to a file. An uploaded file is measured here.'),
            TextInput::make('min_build')->label('Oldest build that may still be used')->integer()->minValue(0)->lte('build')->default(0)->helperText('0 lets every build go on.'),
            Textarea::make('notes_bn')->label('What is new, in Bangla')->maxLength(1000)->rows(3),
            Textarea::make('notes_en')->label('What is new, in English')->maxLength(1000)->rows(3),
            self::reason(),
        ])->action(function (array $data): void {
            $file = $data['file'] ?? null;
            $release = AppRelease::create([
                'product_code' => $this->code(), 'platform' => $data['platform'], 'version' => $data['version'], 'build' => $data['build'], 'min_build' => $data['min_build'] ?? 0,
                'file' => $file, 'url' => $file === null ? $data['url'] : null, 'size' => $file === null ? null : Storage::disk('local')->size($file),
                'sha256' => $file === null ? (filled($data['sha256'] ?? null) ? strtolower($data['sha256']) : null) : hash_file('sha256', Storage::disk('local')->path($file)),
                'notes' => ['bn' => $data['notes_bn'] ?? null, 'en' => $data['notes_en'] ?? null], 'status' => 'draft',
            ]);
            $this->record($release, 'release.added', $data['reason'], [], 'Saved as a draft');
        })];
    }

    /** @return list<string> */
    private static function files(Get $get): array
    {
        return self::FILES[$get('platform') ?? 'android'] ?? [];
    }

    protected function publish(AppRelease $release, string $reason): void
    {
        if ($release->url === null && ! ($release->file !== null && Storage::disk('local')->exists($release->file) && hash_file('sha256', Storage::disk('local')->path($release->file)) === $release->sha256)) {
            Notification::make()->title('Not published')->body('The app file is missing or is not the one that was uploaded.')->danger()->send();

            return;
        }
        $this->record($release, 'release.published', $reason, ['status' => 'published', 'published_at' => now(), 'published_by' => auth()->id()], 'Published');
    }

    /** @param array<string, mixed> $change */
    protected function record(AppRelease $release, string $action, string $reason, array $change, string $done): void
    {
        $release->update($change);
        ToolAdmin::note(auth()->user(), $this->code(), $action, $reason, AppRelease::PLATFORMS[$release->platform]." {$release->version} ({$release->build})");
        Notification::make()->title($done)->success()->send();
    }
}
