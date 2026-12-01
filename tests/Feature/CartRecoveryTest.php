<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\RecoverySettings;
use App\Mail\CartRecoveryMail;
use App\Models\CheckoutCart;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\CartRecovery;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CartRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function plan(): Plan
    {
        return Product::where('type', 'package')->whereHas('activePlans')->with('activePlans')->firstOrFail()->activePlans->first();
    }

    protected function capture(Plan $plan, array $data): CheckoutCart
    {
        $this->postJson(route('checkout.capture', $plan), $data)->assertOk()->assertJsonStructure(['token']);

        return CheckoutCart::latest('id')->firstOrFail();
    }

    public function test_order_form_saves_a_cart_once_it_has_a_contact(): void
    {
        $plan = $this->plan();
        $this->postJson(route('checkout.capture', $plan), ['name' => 'Rahim'])->assertOk()->assertJson(['token' => null]);
        $this->assertSame(0, CheckoutCart::count());

        $cart = $this->capture($plan, ['email' => 'Rahim@Example.com', 'name' => 'Rahim Uddin']);
        $this->assertSame('rahim@example.com', $cart->email);
        $this->assertSame('open', $cart->status);
        $this->assertSame($plan->product_id, $cart->product_id);

        // Typing the phone later updates the same cart.
        $this->postJson(route('checkout.capture', $plan), ['email' => 'rahim@example.com', 'phone' => '01711-000000'])->assertOk();
        $this->assertSame(1, CheckoutCart::count());
        $this->assertSame('01711000000', $cart->fresh()->phone);
    }

    public function test_reminders_go_out_step_by_step_and_stop_after_purchase(): void
    {
        Mail::fake();
        $plan = $this->plan();
        $cart = $this->capture($plan, ['email' => 'karim@example.com', 'name' => 'Karim']);

        $recovery = app(CartRecovery::class);
        $this->assertSame(0, $recovery->run()['emails'], 'switched off by default');

        app(Settings::class)->setGroup('recovery', ['enabled' => true, 'steps' => [
            ['after_minutes' => 60, 'email' => true, 'sms' => false, 'subject' => ['en' => 'Still want {product}?'], 'text' => ['en' => 'Hi {name}'], 'coupon' => ''],
            ['after_minutes' => 1440, 'email' => true, 'sms' => false, 'subject' => ['en' => 'Last call'], 'text' => ['en' => 'Use {coupon}'], 'coupon' => 'BACK10'],
        ]]);

        $this->assertSame(0, $recovery->run()['emails'], 'too early');

        $cart->forceFill(['last_activity_at' => now()->subMinutes(61)])->save();
        $this->assertSame(1, $recovery->run()['emails']);
        Mail::assertSent(CartRecoveryMail::class, fn ($m) => $m->hasTo('karim@example.com'));
        $this->assertSame(1, $cart->fresh()->step);
        $this->assertSame(0, $recovery->run()['emails'], 'next step waits its own delay');

        $cart->forceFill(['last_activity_at' => now()->subDays(2)])->save();
        $this->assertStringContainsString('?c=BACK10', $recovery->vars($cart->fresh(), ['coupon' => 'BACK10'])['{link}']);
        $this->assertSame(1, $recovery->run()['emails']);
        $this->assertSame(2, $cart->fresh()->step);

        $order = Order::create(['number' => 'GX-R1', 'product_id' => $plan->product_id, 'plan_id' => $plan->id, 'item_name' => 'Test', 'customer_name' => 'Karim',
            'email' => 'karim@example.com', 'phone' => '01700000000', 'currency' => 'BDT', 'subtotal' => 100, 'amount' => 100, 'payment_method' => 'manual']);
        $recovery->converted($order);
        $cart->refresh();
        $this->assertSame('converted', $cart->status);
        $this->assertTrue($cart->recovered);
        $this->assertSame($order->id, $cart->order_id);
    }

    public function test_reminder_link_reopens_the_filled_form_and_stop_link_ends_reminders(): void
    {
        $plan = $this->plan();
        $cart = $this->capture($plan, ['email' => 'nila@example.com', 'name' => 'Nila']);

        $this->get($cart->recoverUrl().'?c=BACK10')
            ->assertRedirect(route('checkout.show', $plan).'?coupon=BACK10')
            ->assertSessionHasInput('email', 'nila@example.com');
        $this->assertNotNull($cart->fresh()->clicked_at);

        $this->get($cart->stopUrl())->assertOk();
        $this->assertSame('stopped', $cart->fresh()->status);
    }

    public function test_old_carts_are_marked_lost(): void
    {
        $cart = $this->capture($this->plan(), ['email' => 'old@example.com']);
        $cart->forceFill(['created_at' => now()->subDays(8)])->save();
        $this->assertSame(1, app(CartRecovery::class)->run()['lost']);
        $this->assertSame('lost', $cart->fresh()->status);
    }

    public function test_admin_pages_open(): void
    {
        $this->capture($this->plan(), ['email' => 'list@example.com']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/panel/checkout-carts')->assertOk()->assertSee('list@example.com');
        $this->get(RecoverySettings::getUrl())->assertOk()->assertSee('Reminder');
    }
}
