<?php

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Resources\Templates\TemplateResource;
use App\Models\MessageTemplate;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailTemplateTransfer;
use App\Services\Templates\TemplateCatalog;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** WhatsApp, SMS and Email tabs over one template library; every built-in template is listed (an empty row = built-in wording). */
class ListTemplates extends ListRecords
{
    protected static string $resource = TemplateResource::class;

    public function mount(): void
    {
        MessageTemplate::ensureRows();
        parent::mount();
    }

    public function getTabs(): array
    {
        $tabs = [];
        foreach (TemplateCatalog::CHANNELS as $channel => $label) {
            $tabs[$channel] = Tab::make($label)->icon(TemplateCatalog::CHANNEL_ICONS[$channel])
                ->modifyQueryUsing(fn (Builder $query) => $query->where('channel', $channel));
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'whatsapp';
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('exportAll')->label('Export all (JSON)')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (EmailTemplateTransfer $t) => response()->streamDownload(fn () => print ($t->export()), 'geckox-templates.json', ['Content-Type' => 'application/json'])),
                Action::make('library')->label('Download ready-made e-mail designs (JSON)')->icon('heroicon-o-swatch')
                    ->schema([
                        Radio::make('theme')->label('Version')->options(EmailDesign::THEMES)->default('light')->inline()->required(),
                        Radio::make('layout')->label('Layout')->options(EmailDesign::LAYOUTS)->default('card')->inline()->required(),
                    ])
                    ->action(fn (array $data, EmailTemplateTransfer $t) => response()->streamDownload(fn () => print ($t->library($data['theme'], $data['layout'])), 'geckox-email-designs-'.$data['theme'].'.json', ['Content-Type' => 'application/json'])),
            ])->label('Export')->icon('heroicon-m-arrow-down-tray')->button()->color('gray'),
            Action::make('import')->label('Import JSON')->icon('heroicon-o-arrow-up-tray')->color('gray')
                ->modalDescription('JSON exported from here (or the ready-made designs file): one template or many, any channel. Matching templates are replaced; unknown keys are skipped.')
                ->schema([
                    FileUpload::make('file')->label('JSON file')->disk('local')->directory('imports')->visibility('private')
                        ->acceptedFileTypes(['application/json', 'text/plain', 'text/json'])->maxSize(4096),
                    Textarea::make('json')->label('Or paste the JSON')->rows(6),
                ])
                ->action(function (array $data, EmailTemplateTransfer $t) {
                    $json = (string) ($data['json'] ?? '');
                    if (filled($data['file'] ?? null)) {
                        $json = (string) Storage::disk('local')->get($data['file']);
                        Storage::disk('local')->delete($data['file']);
                    }
                    try {
                        $r = $t->importJson($json);
                        Notification::make()->title("Imported: {$r['created']} new, {$r['updated']} updated")
                            ->body($r['skipped'] ? 'Skipped (unknown template): '.implode(', ', $r['skipped']) : null)->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Import failed, nothing was changed')->body(mb_substr($e->getMessage(), 0, 300))->danger()->persistent()->send();
                    }
                }),
            Action::make('create')->label(fn () => 'New '.(TemplateCatalog::CHANNELS[$this->activeTab] ?? '').' template')->icon('heroicon-m-plus')
                ->url(fn () => TemplateResource::getUrl('create', ['channel' => $this->activeTab ?: 'whatsapp'])),
        ];
    }
}
