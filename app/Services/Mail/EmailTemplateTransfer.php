<?php

namespace App\Services\Mail;

use App\Models\EmailTemplate;
use App\Models\MessageTemplate;
use App\Services\Templates\TemplateCatalog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Import / export of templates for every channel (ported from the Shebafile store).
 *
 * Default format: pre-inlined JSON. One template or many, each with key, theme, layout, subject, preheader and HTML
 * per language. The HTML is already inline-styled, so importing is a native json_decode plus a quick sanitise per body
 * (no CSS work): a full set imports in milliseconds. HTML that still has <style> or classes is compiled once.
 *
 * {"format":"geckox-email-templates","version":1,"templates":[
 *   {"key":"order_completed","active":true,"theme":"dark","layout":"card","subject":{"bn":"…","en":"…"},"preheader":{…},"html":{"bn":"…","en":"…"}}
 * ]}
 *
 * SMS and WhatsApp templates carry "channel" and a text "body" per language; own templates ("custom_…" keys) also a
 * "name" and "category". Items without a channel are e-mails, so older exports import as before.
 */
class EmailTemplateTransfer
{
    public const FORMAT = 'geckox-email-templates';

    public const VERSION = 2;

    /** @return array{created: int, updated: int, skipped: list<string>} */
    public function importJson(string $json): array
    {
        $data = json_decode(trim($json, "\xEF\xBB\xBF \n\r\t"), true, 64, JSON_BIGINT_AS_STRING);
        if (! is_array($data)) {
            throw new InvalidArgumentException('This is not valid JSON: '.json_last_error_msg());
        }
        $items = match (true) {
            isset($data['templates']) && is_array($data['templates']) => $data['templates'],
            isset($data['key']) => [$data],
            array_is_list($data) => $data,
            default => [],
        };

        $result = ['created' => 0, 'updated' => 0, 'skipped' => []];
        DB::transaction(function () use ($items, &$result) {
            foreach ($items as $i => $item) {
                $key = is_array($item) ? (string) ($item['key'] ?? '') : '';
                $channel = is_array($item) ? (string) ($item['channel'] ?? 'email') : '';
                $known = isset(TemplateCatalog::CHANNELS[$channel])
                    && (isset(TemplateCatalog::library($channel)[$key]) || preg_match('/^custom_[a-z0-9_]{1,53}$/', $key));
                if (! $known) {
                    $result['skipped'][] = $key !== '' ? $key : '#'.($i + 1);

                    continue;
                }
                $created = $this->save($key, $item, $channel);
                $result[$created ? 'created' : 'updated']++;
            }
        });
        Cache::forget(EmailTemplate::CACHE_KEY);
        Cache::forget(MessageTemplate::CACHE_KEY);

        return $result;
    }

    /** One HTML body (uploaded .html file or pasted) for one e-mail. $locale 'both' uses it for Bangla and English. */
    public function importHtml(string $key, string $html, string $locale = 'both', array $subject = []): EmailTemplate
    {
        if (! isset(EmailTemplateLibrary::keys()[$key]) && ! EmailTemplate::query()->where('key', $key)->exists()) {
            throw new InvalidArgumentException('Unknown e-mail: '.$key);
        }
        $html = EmailHtml::prepare($html);
        if (trim($html) === '') {
            throw new InvalidArgumentException('The HTML is empty.');
        }
        $template = EmailTemplate::query()->firstOrNew(['key' => $key]);
        $bodies = (array) $template->html;
        foreach ($locale === 'both' ? ['bn', 'en'] : [$locale] as $l) {
            $bodies[$l] = $html;
        }
        $template->fill([
            'is_active' => true,
            'html' => $bodies,
            'subject' => array_filter($subject + (array) $template->subject),
        ])->save();

        return $template;
    }

    /** Pre-inlined JSON of the given templates (all saved ones when null), ready to import here or on another site. */
    public function export(?Collection $templates = null): string
    {
        $templates ??= MessageTemplate::query()->orderBy('channel')->orderBy('key')->get();

        return json_encode([
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(),
            'templates' => $templates->map(fn (MessageTemplate $t) => $t->toExport())->values()->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Every built-in design as pre-inlined JSON, in the chosen theme and layout: a starting point to edit and import,
     * or the whole library at once.
     */
    public function library(string $theme = 'light', string $layout = 'card', ?array $keys = null): string
    {
        $keys ??= array_keys(EmailTemplateLibrary::keys());

        return json_encode([
            'format' => self::FORMAT,
            'version' => 1,
            'theme' => $theme,
            'placeholders' => EmailTemplates::GLOBALS,
            'classes' => array_keys(EmailHtml::CLASSES),
            'templates' => array_map(fn (string $key) => $this->fromLibrary($key, $theme, $layout), $keys),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** One built-in design in the export format. */
    public function fromLibrary(string $key, string $theme = 'light', string $layout = 'card'): array
    {
        $out = ['key' => $key, 'active' => true, 'theme' => $theme, 'layout' => $layout];
        foreach (['en', 'bn'] as $l) {
            $d = EmailTemplateLibrary::design($key, $l, $theme);
            $out['subject'][$l] = $d['subject'];
            $out['preheader'][$l] = $d['preheader'];
            $out['html'][$l] = EmailTemplateLibrary::document($key, $l, $theme, $layout);
        }

        return $out;
    }

    /** Returns true when the template was new. */
    public function save(string $key, array $item, string $channel = 'email'): bool
    {
        $lang = function ($value): ?array {
            if (is_string($value)) {
                return trim($value) === '' ? null : ['bn' => $value, 'en' => $value];
            }
            if (! is_array($value)) {
                return null;
            }
            $value = array_filter(array_intersect_key($value, ['bn' => 1, 'en' => 1]), fn ($v) => is_string($v) && trim($v) !== '');

            return $value ?: null;
        };

        $template = MessageTemplate::query()->firstOrNew(['channel' => $channel, 'key' => $key]);
        $isNew = ! $template->exists;
        if (str_starts_with($key, 'custom_')) {
            $template->name = mb_substr(trim((string) ($item['name'] ?? '')), 0, 120) ?: ($template->name ?: $key);
            $template->category = isset(TemplateCatalog::CATEGORIES[$item['category'] ?? '']) ? $item['category'] : ($template->category ?: TemplateCatalog::CUSTOM);
        }
        if ($channel !== 'email') {
            $template->fill(['is_active' => (bool) ($item['active'] ?? $item['is_active'] ?? true)]);
            if ($body = $lang($item['body'] ?? $item['text'] ?? null)) {
                $template->body = array_map(fn ($t) => trim(strip_tags((string) $t)), $body);
            }
            $template->save();

            return $isNew;
        }
        $fields = [
            'theme' => isset(EmailDesign::THEMES[$item['theme'] ?? '']) ? $item['theme'] : ($template->theme ?: 'light'),
            'layout' => isset(EmailDesign::LAYOUTS[$item['layout'] ?? '']) ? $item['layout'] : ($template->layout ?: 'card'),
            'is_active' => (bool) ($item['active'] ?? $item['is_active'] ?? true),
        ];
        foreach (['subject', 'preheader'] as $field) {
            if (array_key_exists($field, $item)) {
                $fields[$field] = $lang($item[$field]);
            }
        }
        if ($html = $lang($item['html'] ?? $item['body'] ?? null)) {
            // Pre-inlined HTML is only sanitised (the fast path); HTML with <style> or classes is compiled once here.
            $fields['html'] = array_map(fn ($h) => EmailHtml::prepare($h), $html);
        }
        $template->fill($fields)->save();

        return $isNew;
    }
}
