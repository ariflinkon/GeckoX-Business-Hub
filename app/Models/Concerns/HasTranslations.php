<?php

namespace App\Models\Concerns;

/**
 * Stores translatable fields as JSON objects: {"en": "...", "bn": "..."}.
 * Read a field in the active locale with $model->tr('title').
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        foreach ($this->translatable ?? [] as $field) {
            $this->mergeCasts([$field => 'array']);
        }
    }

    public function tr(string $field, ?string $locale = null): string
    {
        return t($this->getAttribute($field), $locale);
    }
}
