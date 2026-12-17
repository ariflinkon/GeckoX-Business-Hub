<?php

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Resources\Templates\TemplateResource;
use App\Models\MessageTemplate;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailHtml;
use App\Services\Mail\EmailTemplateLibrary;
use App\Services\Mail\EmailTemplateTransfer;
use App\Services\Templates\TextTemplateLibrary;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** @property MessageTemplate $record */
class EditTemplate extends EditRecord
{
    protected static string $resource = TemplateResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record->channel === 'email') {
            // Inline <style> rules and classes once, here, so sending only fills placeholders.
            $data['html'] = array_filter(array_map(fn ($h) => EmailHtml::prepare((string) $h), (array) ($data['html'] ?? [])), fn ($h) => $h !== '') ?: null;
            unset($data['body']);
        } else {
            $body = array_filter(array_map(fn ($t) => trim((string) $t), (array) ($data['body'] ?? [])), fn ($t) => $t !== '');
            $data['body'] = $body ?: null;
            unset($data['html'], $data['subject'], $data['preheader']);
        }
        unset($data['preview_locale'], $data['channel']);

        return $data;
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->record->channel === 'email' ? null : TemplateResource::getUrl('index', ['tab' => $this->record->channel]);
    }

    protected function getHeaderActions(): array
    {
        $email = $this->record->channel === 'email';

        return array_values(array_filter([
            $email ? Action::make('design')->label('Load a ready-made design')->icon('heroicon-o-swatch')
                ->modalDescription('Puts a built-in design into the HTML boxes (both languages) so you can change it. Save to keep it.')
                ->schema([
                    Select::make('key')->label('Design')->options(collect(EmailTemplateLibrary::keys())->map(fn ($t) => $t['label'])->all())
                        ->default(fn () => isset(EmailTemplateLibrary::keys()[$this->record->key]) ? $this->record->key : 'promo_coupon')->required()->searchable()
                        ->visible(fn () => $this->record->isCustom()),
                    Radio::make('theme')->label('Version')->options(EmailDesign::THEMES)->default(fn () => $this->record->theme)->inline()->required(),
                    Radio::make('layout')->label('Layout')->options(EmailDesign::LAYOUTS)->default(fn () => $this->record->layout)->inline()->required(),
                ])
                ->action(function (array $data, EmailTemplateTransfer $t) {
                    $d = $t->fromLibrary($data['key'] ?? $this->record->key, $data['theme'], $data['layout']);
                    $raw = $this->form->getRawState();
                    $this->form->fill(array_merge($raw, ['theme' => $data['theme'], 'layout' => $data['layout'], 'html' => $d['html'],
                        'subject' => array_filter((array) ($raw['subject'] ?? [])) ?: $d['subject'],
                        'preheader' => array_filter((array) ($raw['preheader'] ?? [])) ?: $d['preheader']]));
                    Notification::make()->title('Design loaded. Save to keep it.')->success()->send();
                }) : null,
            ! $email && ! $this->record->isCustom() ? Action::make('builtIn')->label('Start from the built-in text')->icon('heroicon-o-swatch')->color('gray')
                ->action(function () {
                    $raw = $this->form->getRawState();
                    $this->form->fill(array_merge($raw, ['body' => [
                        'en' => TextTemplateLibrary::text($this->record->channel, $this->record->key, 'en'),
                        'bn' => TextTemplateLibrary::text($this->record->channel, $this->record->key, 'bn'),
                    ]]));
                    Notification::make()->title('Built-in text loaded. Save to keep it.')->success()->send();
                }) : null,
            TemplateResource::testAction()->record($this->record),
            ActionGroup::make(array_values(array_filter([
                $email ? Action::make('importHtml')->label('Import HTML')->icon('heroicon-o-code-bracket')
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
                            $t->importHtml($this->record->key, $html, $data['locale']);
                            $this->record->refresh();
                            $this->fillForm();
                            Notification::make()->title('HTML imported and saved')->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Import failed')->body(mb_substr($e->getMessage(), 0, 300))->danger()->send();
                        }
                    }) : null,
                Action::make('export')->label('Export this one (JSON)')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (EmailTemplateTransfer $t) => response()->streamDownload(fn () => print ($t->export(collect([$this->record]))), $this->record->key.'.json', ['Content-Type' => 'application/json'])),
                ! $this->record->isCustom() ? Action::make('reset')->label($email ? 'Back to the built-in design' : 'Back to the built-in text')->icon('heroicon-o-arrow-uturn-left')->color('danger')
                    ->requiresConfirmation()->modalDescription('Removes your own wording for this template. The built-in one is sent again.')
                    ->action(function () {
                        $this->record->update(['html' => null, 'subject' => null, 'preheader' => null, 'body' => null]);
                        $this->fillForm();
                        Notification::make()->title('Back to the built-in wording')->success()->send();
                    }) : null,
                $this->record->isCustom() ? DeleteAction::make() : null,
            ])))->label('More')->icon('heroicon-m-ellipsis-vertical')->button()->color('gray'),
        ]));
    }
}
