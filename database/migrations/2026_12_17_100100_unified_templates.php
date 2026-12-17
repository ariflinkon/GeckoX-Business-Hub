<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * One template library for every channel (Outreach → Templates: WhatsApp, SMS, Email).
 *
 *  - email_templates becomes message_templates, with a channel, an optional name and category (own templates) and a
 *    text body per language for SMS and WhatsApp. Every e-mail template and its HTML stays as it was.
 *  - Campaigns and automations keep one "template" key for their channel (was email_template).
 *  - The old fixed "After payment" and "Before a license ends" messages (Outreach → Templates, settings sms.templates.*,
 *    sms.reminder_days, license.renew_*) become ordinary automations that use the template library, so they can be
 *    edited, switched off or copied like any other. Whatever was switched on stays on, with the same texts and days.
 */
return new class extends Migration
{
    /** The defaults the old settings screens shipped with (config/geckox.php before this change). */
    protected const LEGACY = [
        'sms' => [
            'reminder_days' => '7,1',
            'marketing_footer' => ['en' => 'Reply STOP to opt out', 'bn' => 'বন্ধ করতে STOP লিখে পাঠান'],
            'templates' => [
                'order_paid' => ['enabled' => false, 'sms' => true, 'whatsapp' => false, 'text' => [
                    'en' => 'Hi {name}, payment for {product} (order {order}) is received. Your license: {portal}',
                    'bn' => '{name}, {product}-এর পেমেন্ট পেয়েছি (অর্ডার {order})। লাইসেন্স দেখুন: {portal}',
                ]],
                'license_expiring' => ['enabled' => false, 'sms' => true, 'whatsapp' => false, 'text' => [
                    'en' => '{product} license ends on {date}. Renew: {link}',
                    'bn' => '{product}-এর লাইসেন্সের মেয়াদ শেষ {date}। নবায়ন করুন: {link}',
                ]],
            ],
        ],
        'license' => [
            'renew_email' => true,
            'renew_days' => '14,3',
            'renew_subject' => ['en' => 'Your {product} license ends on {date}', 'bn' => 'আপনার {product} লাইসেন্সের মেয়াদ {date} তারিখে শেষ হবে'],
            'renew_text' => [
                'en' => 'Your {product} license ({license}) ends on {date}. Renew before then so the software keeps working without a break. The new period is added to the current end date, so you lose no days by renewing early.',
                'bn' => 'আপনার {product} লাইসেন্সের ({license}) মেয়াদ {date} তারিখে শেষ হবে। সফটওয়্যার যাতে বিরতি ছাড়াই চলে, তার আগেই রিনিউ করুন। নতুন মেয়াদ বর্তমান শেষ তারিখের পর থেকে যোগ হয়, তাই আগে রিনিউ করলেও কোনো দিন নষ্ট হয় না।',
            ],
        ],
    ];

    public function up(): void
    {
        // The old settings are moved once, on the run that creates the unified table (a second run must not see them again).
        $firstRun = ! Schema::hasColumn(Schema::hasTable('message_templates') ? 'message_templates' : 'email_templates', 'channel');
        if (Schema::hasTable('email_templates') && ! Schema::hasTable('message_templates')) {
            Schema::rename('email_templates', 'message_templates');
        }
        if (! Schema::hasColumn('message_templates', 'channel')) {
            Schema::table('message_templates', function (Blueprint $table) {
                $table->string('channel', 12)->default('email')->after('id');
                $table->string('name', 120)->nullable()->after('key');      // own templates; built-in ones use the library label
                $table->string('category', 30)->nullable()->after('name');  // own templates; built-in ones use the library category
                $table->json('body')->nullable()->after('html');            // SMS / WhatsApp text per language
            });
            Schema::table('message_templates', function (Blueprint $table) {
                $table->dropUnique('email_templates_key_unique');
                $table->unique(['channel', 'key']);
            });
        }
        foreach (['automations', 'broadcasts'] as $t) {
            if (Schema::hasColumn($t, 'email_template') && ! Schema::hasColumn($t, 'template')) {
                Schema::table($t, fn (Blueprint $table) => $table->renameColumn('email_template', 'template'));
            }
        }

        if ($firstRun) {
            $this->moveFixedMessagesToAutomations();
        }
    }

    protected function stored(string $group): array
    {
        $raw = Schema::hasTable('settings') ? DB::table('settings')->where('key', $group)->value('value') : null;

        return array_replace_recursive(self::LEGACY[$group], json_decode((string) $raw, true) ?: []);
    }

    protected function save(string $group, array $values): void
    {
        if (! Schema::hasTable('settings') || ! DB::table('settings')->where('key', $group)->exists()) {
            return; // nothing stored: the new defaults apply
        }
        DB::table('settings')->where('key', $group)->update(['value' => json_encode($values, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }

    protected function days(mixed $list): array
    {
        return array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $list)), fn ($d) => $d > 0 && $d <= 90)));
    }

    protected function moveFixedMessagesToAutomations(): void
    {
        // A fresh install has nothing to move (its ready-made automations are added from Outreach → Campaigns → Automations).
        if (! Schema::hasTable('automations') || ! Schema::hasTable('settings') || ! DB::table('settings')->exists()) {
            return;
        }
        $sms = $this->stored('sms');
        $license = $this->stored('license');
        $now = now();

        // After payment: SMS and / or WhatsApp, right away.
        $paid = (array) ($sms['templates']['order_paid'] ?? []);
        if (! empty($paid['enabled'])) {
            foreach ($this->channels($paid) as $channel => $text) {
                $key = $this->template($channel, 'After payment', 'transactional', array_map(fn ($t) => strtr((string) $t, ['{order}' => '{order_number}', '{portal}' => '{link}']), $text));
                $this->automation("After payment ({$this->label($channel)})", 'after_purchase', 0, $channel, $key);
            }
        }

        // Before a license ends: SMS and / or WhatsApp, on the reminder days.
        $ending = (array) ($sms['templates']['license_expiring'] ?? []);
        if (! empty($ending['enabled'])) {
            foreach ($this->channels($ending) as $channel => $text) {
                $key = $this->template($channel, 'Before a license ends', 'transactional', $text);
                foreach ($this->days($sms['reminder_days'] ?? '') as $d) {
                    $id = $this->automation("License ends in {$d} days ({$this->label($channel)})", 'license_expiring', $d, $channel, $key);
                    $this->alreadyReminded($id, $d, $channel);
                }
            }
        }

        // Before a license ends: e-mail with the renewal prices and one-click renewal.
        if (! empty($license['renew_email'])) {
            $body = collect((array) ($license['renew_text'] ?? []))->map(fn ($t) => '<p>'.nl2br(e((string) $t)).'</p>')->all();
            foreach ($this->days($license['renew_days'] ?? '') as $d) {
                $id = $this->automation("Renewal reminder: {$d} days before (e-mail)", 'license_expiring', $d, 'email', 'license_expiring', (array) ($license['renew_subject'] ?? []), $body);
                $this->alreadyReminded($id, $d, 'email');
            }
        }

        // The old keys are no longer read anywhere.
        $stored = json_decode((string) DB::table('settings')->where('key', 'sms')->value('value'), true) ?: [];
        if ($stored) {
            unset($stored['templates'], $stored['reminder_days']);
            // SMS carry only the message now: the shipped "Reply STOP" line is dropped (an own footer is kept).
            if (isset($stored['marketing_footer']) && $stored['marketing_footer'] == self::LEGACY['sms']['marketing_footer']) {
                $stored['marketing_footer'] = ['en' => '', 'bn' => ''];
            }
            $this->save('sms', $stored);
        }
        $stored = json_decode((string) DB::table('settings')->where('key', 'license')->value('value'), true) ?: [];
        if ($stored) {
            unset($stored['renew_email'], $stored['renew_days'], $stored['renew_subject'], $stored['renew_text']);
            $this->save('license', $stored);
        }
        Cache::forget('geckox.settings');
        Cache::forget('geckox.email-templates');
    }

    /** @return array<string, array{en: string, bn: string}> channel => text, for the channels that were switched on */
    protected function channels(array $t): array
    {
        $out = [];
        if ($t['sms'] ?? true) {
            $out['sms'] = (array) ($t['text'] ?? []);
        }
        if (! empty($t['whatsapp'])) {
            $wa = array_filter((array) ($t['whatsapp_text'] ?? []));
            $out['whatsapp'] = $wa ? $wa + (array) ($t['text'] ?? []) : (array) ($t['text'] ?? []);
        }

        return $out;
    }

    protected function label(string $channel): string
    {
        return $channel === 'whatsapp' ? 'WhatsApp' : ($channel === 'sms' ? 'SMS' : 'e-mail');
    }

    /** An own text template with the old wording. Returns its key. */
    protected function template(string $channel, string $name, string $category, array|string $text): string
    {
        $text = is_array($text) ? $text : ['en' => $text, 'bn' => $text];
        $key = 'custom_'.Str::slug($name, '_');
        if (! DB::table('message_templates')->where('channel', $channel)->where('key', $key)->exists()) {
            DB::table('message_templates')->insert([
                'channel' => $channel, 'key' => $key, 'name' => $name, 'category' => $category, 'theme' => 'light', 'layout' => 'card',
                'body' => json_encode(['en' => (string) ($text['en'] ?? ''), 'bn' => (string) ($text['bn'] ?? '')], JSON_UNESCAPED_UNICODE),
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $key;
    }

    protected function automation(string $name, string $trigger, int $days, string $channel, string $template, array $subject = [], array $body = []): int
    {
        $existing = DB::table('automations')->where('trigger', $trigger)->where('delay_days', $days)->where('channel', $channel)->where('template', $template)->value('id');

        return $existing ?: DB::table('automations')->insertGetId([
            'name' => $name, 'trigger' => $trigger, 'delay_days' => $days, 'channel' => $channel, 'template' => $template,
            'subject' => $subject ? json_encode($subject, JSON_UNESCAPED_UNICODE) : null,
            'body' => $body ? json_encode($body, JSON_UNESCAPED_UNICODE) : null,
            'is_active' => true, 'active_since' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * Licenses already inside a reminder's window were reminded by the old daily run: note them as done for the new
     * automation, so nobody gets the same reminder twice on the day this goes live.
     */
    protected function alreadyReminded(int $automationId, int $days, string $channel): void
    {
        if (! Schema::hasTable('licenses')) {
            return;
        }
        $rows = DB::table('licenses')->whereNotNull('user_id')->where('status', 'active')->whereIn('type', ['term', 'subscription'])
            ->where('expires_at', '>', now())->where('expires_at', '<=', now()->addDays($days))->get(['id', 'expires_at']);
        foreach ($rows as $l) {
            $ref = 'license-'.$l->id.'-'.Carbon::parse($l->expires_at)->format('ymd');
            if (DB::table('marketing_messages')->where('automation_id', $automationId)->where('ref', $ref)->exists()) {
                continue;
            }
            DB::table('marketing_messages')->insert([
                'automation_id' => $automationId, 'ref' => $ref, 'channel' => $channel, 'status' => 'skipped', 'token' => Str::random(32),
                'error' => 'Reminded before reminders became automations', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach (['automations', 'broadcasts'] as $t) {
            if (Schema::hasColumn($t, 'template') && ! Schema::hasColumn($t, 'email_template')) {
                Schema::table($t, fn (Blueprint $table) => $table->renameColumn('template', 'email_template'));
            }
        }
        if (Schema::hasTable('message_templates')) {
            DB::table('message_templates')->where('channel', '!=', 'email')->delete();
            Schema::table('message_templates', function (Blueprint $table) {
                $table->dropUnique(['channel', 'key']);
                $table->dropColumn(['channel', 'name', 'category', 'body']);
            });
            Schema::table('message_templates', fn (Blueprint $table) => $table->unique('key', 'email_templates_key_unique'));
            Schema::rename('message_templates', 'email_templates');
        }
    }
};
