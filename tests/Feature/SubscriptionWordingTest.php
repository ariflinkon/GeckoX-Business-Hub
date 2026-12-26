<?php

namespace Tests\Feature;

use App\Mail\OrderCompleted;
use App\Models\Automation;
use App\Models\Contact;
use App\Models\License;
use App\Models\MarketingMessage;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\Marketing\Campaigns;
use App\Support\Wording;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Customers of a subscription never read "license"; customers of an Excel, desktop or mobile product still do. */
class SubscriptionWordingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role' => 'customer', 'name' => 'Rina']);
    }

    protected function product(string $code, ?string $kind): Product
    {
        return Product::create(['division' => 'technology', 'type' => 'saas', 'name' => ['en' => "Soft $code", 'bn' => "Soft $code"], 'slug' => strtolower("soft-$code"),
            'license_product_code' => $code, 'license_kind' => $kind, 'is_active' => true]);
    }

    protected function plan(Product $product): Plan
    {
        return Plan::create(['product_id' => $product->id, 'name' => ['en' => 'Business', 'bn' => 'Business'], 'price_bdt' => 500, 'billing_period' => 'monthly',
            'license_plan' => $product->license_kind === 'subscription' ? 'business' : null, 'requires_license' => true, 'is_active' => true]);
    }

    protected function own(string $id, string $code, string $type): License
    {
        return License::create(['user_id' => $this->user->id, 'license_id' => $id, 'product_code' => $code, 'product_name' => "Soft $code", 'type' => $type, 'status' => 'active',
            'plan_code' => $type === 'subscription' ? 'business' : null, 'plan_name' => $type === 'subscription' ? 'Business' : null,
            'activated_at' => now(), 'issued_at' => now(), 'expires_at' => now()->addDays(5), 'max_devices' => 1, 'key_hint' => '553M']);
    }

    protected function order(Plan $plan, array $over = []): Order
    {
        return Order::create($over + ['number' => 'GX-T', 'user_id' => $this->user->id, 'plan_id' => $plan->id, 'product_id' => $plan->product_id, 'item_name' => 'Soft', 'customer_name' => 'Rina', 'email' => $this->user->email,
            'phone' => '01700000001', 'amount' => 500, 'currency' => 'BDT', 'payment_method' => 'manual', 'payment_status' => 'paid', 'status' => 'completed', 'paid_at' => now(), 'locale' => 'en',
            'license_key' => 'GXT-AAAA-BBBB', 'license_ref' => 'LIC-SUB1']);
    }

    /** What a person can read on the page or in the e-mail. */
    protected function words(string $html): string
    {
        $html = preg_replace('~<(script|style|svg|head)\b.*?</\1>~is', ' ', $html);

        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html))));
    }

    protected function assertNoLicense(string $html): void
    {
        $text = preg_replace('~Trade licen[sc]e no\.|ট্রেড লাইসেন্স নং|Bank–licensed|লাইসেন্সপ্রাপ্ত~iu', '', $this->words($html));
        $this->assertDoesNotMatchRegularExpression('~.{0,60}(licen[sc]e|লাইসেন্স|LIC-).{0,60}~iu', $text);
    }

    public function test_a_subscriber_never_reads_license_in_the_portal(): void
    {
        $this->plan($this->product('CLOUDX', 'subscription'));
        $this->own('LIC-SUB1', 'CLOUDX', 'subscription');

        foreach (['en' => 'Subscriptions', 'bn' => 'সাবস্ক্রিপশন'] as $locale => $menu) {
            foreach (['account.dashboard' => [], 'portal.subscriptions' => [], 'portal.subscription' => 'LIC-SUB1', 'portal.support' => [], 'portal.support.create' => [], 'portal.profile' => []] as $route => $with) {
                $page = $this->actingAs($this->user)->get(route($route, $with).'?lang='.$locale)->assertOk()->assertSee($menu)->getContent();
                $this->assertNoLicense($page);
            }
        }
        $this->get('/account/licenses?lang=en')->assertRedirect(route('portal.subscriptions', ['lang' => 'en']));
        $this->get('/account/licenses/LIC-SUB1')->assertOk();
    }

    public function test_a_licensed_product_keeps_the_word_and_an_owner_of_both_has_both_menus(): void
    {
        $this->product('EXCELX', 'device');
        $this->own('LIC-DEV1', 'EXCELX', 'term');
        $this->actingAs($this->user)->get('/account?lang=en')->assertOk()->assertSee('Your licenses')->assertSee('LIC-DEV1')->assertDontSee('Subscriptions');
        $this->get('/account/licenses/LIC-DEV1?lang=en')->assertOk()->assertSee('License key');

        $this->product('CLOUDX', 'subscription');
        $this->own('LIC-SUB1', 'CLOUDX', 'trial');   // the trial of a subscription is not a license either
        $this->get('/account?lang=en')->assertOk()->assertSee('Your licenses')->assertSee('Your subscriptions');
        $this->get('/account/licenses?lang=en')->assertOk()->assertSee('Soft EXCELX')->assertDontSee('Soft CLOUDX');
        $this->get('/account/subscriptions?lang=en')->assertOk()->assertSee('Soft CLOUDX')->assertDontSee('Soft EXCELX');
    }

    public function test_checkout_order_page_invoice_and_mail_follow_the_product(): void
    {
        $cloud = $this->plan($this->product('CLOUDX', 'subscription'));
        $excel = $this->plan($this->product('EXCELX', 'device'));
        $this->own('LIC-SUB1', 'CLOUDX', 'subscription');

        foreach (['en', 'bn'] as $locale) {
            $this->assertNoLicense($this->actingAs($this->user)->get('/checkout/'.$cloud->id.'?renew_license=LIC-SUB1&lang='.$locale)->assertOk()->getContent());
            $this->assertNoLicense($this->get('/checkout/'.$cloud->id.'?lang='.$locale)->assertOk()->getContent());
            $order = $this->order($cloud, ['number' => 'GX-S'.$locale, 'locale' => $locale, 'renew_license_id' => 'LIC-SUB1', 'extend_months' => 1]);
            $this->assertNoLicense($this->get($order->statusUrl().(str_contains($order->statusUrl(), '?') ? '&' : '?').'lang='.$locale)->assertOk()->getContent());
            $this->assertNoLicense($this->get($order->invoiceUrl())->assertOk()->getContent());
            $mail = OrderCompleted::compose($order);
            $this->assertNoLicense($mail['subject'].' '.$mail['html']);
        }

        $order = $this->order($excel, ['number' => 'GX-L', 'license_ref' => 'LIC-DEV1']);
        $this->get($order->statusUrl())->assertOk();
        $this->assertStringContainsString('Your license key', OrderCompleted::compose($order)['html']);
    }

    public function test_the_mail_of_an_online_tool_has_a_button_and_no_key(): void
    {
        config(['tools.CLOUDX' => ['url' => 'https://tool.test', 'secret' => 'x']]);
        $html = OrderCompleted::compose($this->order($this->plan($this->product('CLOUDX', 'subscription'))))['html'];
        $this->assertStringNotContainsString('GXT-AAAA-BBBB', $html);
        $this->assertStringContainsString('/tools/CLOUDX/start', $html);
        $this->assertNoLicense($html);
    }

    public function test_reminders_follow_the_product(): void
    {
        $this->product('CLOUDX', 'subscription');
        $this->product('EXCELX', 'device');
        $contact = Contact::create(['name' => 'Rina', 'email' => 'rina@example.com', 'phone' => '01700000001', 'locale' => 'en']);
        $campaigns = app(Campaigns::class);

        foreach (['license_expiring', 'license_expiring_soon', 'license_expired'] as $template) {
            foreach ([['LIC-SUB', 'CLOUDX', 'subscription'], ['LIC-DEV', 'EXCELX', 'term']] as [$id, $code, $type]) {
                $license = License::firstWhere('license_id', $id) ?? $this->own($id, $code, $type);
                foreach (['en', 'bn'] as $locale) {
                    $contact->update(['locale' => $locale]);
                    $m = new MarketingMessage(['channel' => 'email', 'token' => 'test', 'ref' => 'license-'.$license->id.'-x']);
                    $m->setRelation('contact', $contact);
                    [$subject, $html] = $campaigns->render(new Automation(['channel' => 'email', 'template' => $template, 'subject' => ['en' => '', 'bn' => ''], 'body' => ['en' => '', 'bn' => '']]), $m);
                    $texts = [$subject.' '.$html];
                    foreach (['sms', 'whatsapp'] as $channel) {
                        $texts[] = $text = $campaigns->textFor(new Automation(['channel' => $channel, 'template' => $template]), (clone $m)->fill(['channel' => $channel]));
                        $this->assertNotSame('', $text);
                    }
                    if ($type === 'subscription') {
                        array_map(fn (string $text) => $this->assertNoLicense(preg_replace('~https?://\S+~', '', $this->words($text))), $texts);
                    } else {
                        $this->assertMatchesRegularExpression('/license|লাইসেন্স/iu', $this->words($texts[0]));
                    }
                }
            }
        }
    }

    public function test_the_word_changes_only_where_it_means_our_license(): void
    {
        $this->assertSame('Your subscription ends. Subscriptions: <a href="/license">{license}</a> https://license.test Trade license 5',
            Wording::subscription('Your license key ends. Licences: <a href="/license">{license}</a> https://license.test Trade license 5'));
        $this->assertSame('সাবস্ক্রিপশনের মেয়াদ, সাবস্ক্রিপশন, ট্রেড লাইসেন্স', Wording::subscription('লাইসেন্সের মেয়াদ, লাইসেন্স কী, ট্রেড লাইসেন্স'));
        $this->assertSame('Your license', Wording::for(false, 'Your license'));
    }
}
