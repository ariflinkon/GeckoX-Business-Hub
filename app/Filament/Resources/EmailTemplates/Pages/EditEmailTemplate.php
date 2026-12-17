<?php

namespace App\Filament\Resources\EmailTemplates\Pages;

use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Models\EmailTemplate;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailHtml;
use App\Services\Mail\EmailTemplateTransfer;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** @property EmailTemplate $record */
class EditEmailTemplate extends EditRecord
{
    protected static string $resource = EmailTemplateResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Inline <style> rules and classes once, here, so sending only fills placeholders.
        $data['html'] = array_filter(array_map(fn ($h) => EmailHtml::prepare((string) $h), (array) ($data['html'] ?? [])), fn ($h) => $h !== '') ?: null;
        unset($data['preview_locale']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('design')->label('Load a ready-made design')->icon('heroicon-o-swatch')
                ->modalDescription('Puts the built-in design into the HTML boxes (both languages) so you can change it. Save to keep it.')
                ->schema([
                    Radio::make('theme')->label('Version')->options(EmailDesign::THEMES)->default(fn () => $this->record->theme)->inline()->required(),
                    Radio::make('layout')->label('Layout')->options(EmailDesign::LAYOUTS)->default(fn () => $this->record->layout)->inline()->required(),
                ])
                ->action(function (array $data, EmailTemplateTransfer $t) {
                    $d = $t->fromLibrary($this->record->key, $data['theme'], $data['layout']);
                    $raw = $this->form->getRawState();
                    $this->form->fill(array_merge($raw, ['theme' => $data['theme'], 'layout' => $data['layout'], 'html' => $d['html'],
                        'subject' => array_filter((array) ($raw['subject'] ?? [])) ?: $d['subject'],
                        'preheader' => array_filter((array) ($raw['preheader'] ?? [])) ?: $d['preheader']]));
                    Notification::make()->title('Design loaded. Save to keep it.')->success()->send();
                }),
            EmailTemplateResource::testAction()->record($this->record),
            ActionGroup::make([
                Action::make('importHtml')->label('Import HTML')->icon('heroicon-o-code-bracket')
                    ->schema([
                        FileUpload::make('file')->label('.html file')->disk('local')->directory('imports')->visibility('private')
                            ->acceptedFileTypes(['text/html', 'text/plain', 'application/octet-stream'])->maxSize(1024),
                        Textarea::make('html')->label('Or paste the HTML')->rows(8),
                        Radio::make('locale')->label('Use it for')->options(['both' => 'Both languages', 'bn' => 'বাংলা', 'en' => 'English'])->default('both')->inline(),
                    ])
                    ->action(function (array $data, EmailTemplateTransfer $t) {
                        $html = (string) ($data['html'] ?? '');
                        if (filled($data['file'] ?? null)) {
                            $html = (string) Storage::disk('local')->get($data['file']);
                            Storage::disk('local')->delete($data['file']);
                        }
                        try {
                            $this->record = $t->importHtml($this->record->key, $html, $data['locale']);
                            $this->fillForm();
                            Notification::make()->title('HTML imported and saved')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Import failed')->body(mb_substr($e->getMessage(), 0, 300))->danger()->send();
                        }
                    }),
                Action::make('export')->label('Export this one (JSON)')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (EmailTemplateTransfer $t) => response()->streamDownload(fn () => print ($t->export(collect([$this->record]))), $this->record->key.'.json', ['Content-Type' => 'application/json'])),
                Action::make('reset')->label('Back to the built-in design')->icon('heroicon-o-arrow-uturn-left')->color('danger')
                    ->requiresConfirmation()->modalDescription('Removes your HTML, subject and preview text for this e-mail. The built-in design is sent again.')
                    ->action(function () {
                        $this->record->update(['html' => null, 'subject' => null, 'preheader' => null]);
                        $this->fillForm();
                        Notification::make()->title('Back to the built-in design')->success()->send();
                    }),
            ])->label('More')->icon('heroicon-m-ellipsis-vertical')->button()->color('gray'),
        ];
    }
}
