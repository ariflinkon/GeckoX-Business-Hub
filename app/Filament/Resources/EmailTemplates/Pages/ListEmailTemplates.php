<?php

namespace App\Filament\Resources\EmailTemplates\Pages;

use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailTemplateTransfer;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ListEmailTemplates extends ListRecords
{
    protected static string $resource = EmailTemplateResource::class;

    public function mount(): void
    {
        EmailTemplateResource::ensureRows();
        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('exportAll')->label('Export all (JSON)')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (EmailTemplateTransfer $t) => response()->streamDownload(fn () => print ($t->export()), 'geckox-email-templates.json', ['Content-Type' => 'application/json'])),
                Action::make('library')->label('Download ready-made designs (JSON)')->icon('heroicon-o-swatch')
                    ->schema([
                        Radio::make('theme')->label('Version')->options(EmailDesign::THEMES)->default('light')->inline()->required(),
                        Radio::make('layout')->label('Layout')->options(EmailDesign::LAYOUTS)->default('card')->inline()->required(),
                    ])
                    ->action(fn (array $data, EmailTemplateTransfer $t) => response()->streamDownload(fn () => print ($t->library($data['theme'], $data['layout'])), 'geckox-email-designs-'.$data['theme'].'.json', ['Content-Type' => 'application/json'])),
            ])->label('Export')->icon('heroicon-m-arrow-down-tray')->button()->color('gray'),
            Action::make('import')->label('Import JSON')->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('Pre-inlined JSON exported from here (or the ready-made designs file): one template or many. Matching e-mails are replaced; unknown keys are skipped.')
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
                            ->body($r['skipped'] ? 'Skipped (unknown e-mail): '.implode(', ', $r['skipped']) : null)->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Import failed, nothing was changed')->body(mb_substr($e->getMessage(), 0, 300))->danger()->persistent()->send();
                    }
                }),
        ];
    }
}
