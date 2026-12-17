<?php

namespace Tests\Feature;

use App\Models\Automation;
use App\Models\MessageTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The fixed "After payment" and "Before license ends" messages of the old settings screens become automations with templates. */
class TemplateMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_fixed_messages_become_automations_using_templates(): void
    {
        Automation::query()->delete();
        $put = fn (string $key, array $value) => DB::table('settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        $put('sms', [
            'enabled' => true, 'reminder_days' => '5',
            'marketing_footer' => ['en' => 'Reply STOP to opt out', 'bn' => 'বন্ধ করতে STOP লিখে পাঠান'],
            'templates' => [
                'order_paid' => ['enabled' => true, 'sms' => true, 'whatsapp' => true, 'text' => ['en' => 'Paid {order}: {portal}', 'bn' => 'পেমেন্ট {order}'],
                    'whatsapp_text' => ['en' => 'WA paid {order}']],
                'license_expiring' => ['enabled' => false],
            ],
        ]);
        $put('license', ['renew_email' => true, 'renew_days' => '10', 'renew_subject' => ['en' => 'Ends {date}', 'bn' => 'শেষ {date}'], 'server_url' => 'https://x.test']);

        $migration = require database_path('migrations/2026_12_17_100100_unified_templates.php');
        (fn () => $this->moveFixedMessagesToAutomations())->call($migration);

        $sms = Automation::where('channel', 'sms')->where('trigger', 'after_purchase')->where('delay_days', 0)->firstOrFail();
        $this->assertTrue($sms->is_active);
        $this->assertTrue($sms->isService());
        $this->assertSame('Paid {order_number}: {link}', MessageTemplate::textFor('sms', $sms->template, 'en'));
        $wa = Automation::where('channel', 'whatsapp')->where('trigger', 'after_purchase')->firstOrFail();
        $this->assertSame('WA paid {order_number}', MessageTemplate::textFor('whatsapp', $wa->template, 'en'));
        $this->assertFalse(Automation::where('channel', 'sms')->where('trigger', 'license_expiring')->exists(), 'switched-off messages stay off');

        $mail = Automation::where('channel', 'email')->where('trigger', 'license_expiring')->sole();
        $this->assertSame([10, 'license_expiring', 'Ends {date}'], [$mail->delay_days, $mail->template, $mail->subject['en']]);

        $settings = fn (string $key) => json_decode((string) DB::table('settings')->where('key', $key)->value('value'), true);
        $this->assertArrayNotHasKey('templates', $settings('sms'));
        $this->assertSame(['en' => '', 'bn' => ''], $settings('sms')['marketing_footer']);
        $this->assertSame(['server_url' => 'https://x.test'], $settings('license'));

        // Running it again adds nothing.
        $count = Automation::count();
        (require database_path('migrations/2026_12_17_100100_unified_templates.php'))->up();
        $this->assertSame($count, Automation::count());
    }
}
