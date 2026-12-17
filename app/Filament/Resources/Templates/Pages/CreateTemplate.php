<?php

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Resources\Templates\TemplateResource;
use App\Services\Mail\EmailHtml;
use App\Services\Templates\TemplateCatalog;
use Filament\Resources\Pages\CreateRecord;

/** A template of your own, on any channel (the key is made from the name). */
class CreateTemplate extends CreateRecord
{
    protected static string $resource = TemplateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['channel'] = isset(TemplateCatalog::CHANNELS[$data['channel'] ?? '']) ? $data['channel'] : 'whatsapp';
        $data['category'] = isset(TemplateCatalog::CATEGORIES[$data['category'] ?? '']) ? $data['category'] : TemplateCatalog::CUSTOM;
        if ($data['channel'] === 'email') {
            $data['html'] = array_filter(array_map(fn ($h) => EmailHtml::prepare((string) $h), (array) ($data['html'] ?? [])), fn ($h) => $h !== '') ?: null;
            unset($data['body']);
        } else {
            $data['body'] = array_map(fn ($t) => trim((string) $t), (array) ($data['body'] ?? []));
            unset($data['html'], $data['subject'], $data['preheader'], $data['theme'], $data['layout']);
        }
        unset($data['preview_locale']);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->record->channel === 'email' ? TemplateResource::getUrl('edit', ['record' => $this->record]) : TemplateResource::getUrl('index', ['tab' => $this->record->channel]);
    }
}
