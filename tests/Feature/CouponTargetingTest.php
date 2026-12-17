<?php

namespace Tests\Feature;

use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\PopupCampaigns\PopupCampaignResource;
use App\Models\Contact;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PopupCampaign;
use App\Models\Product;
use App\Models\Segment;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponTargetingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function plan(): Plan
    {
        return Plan::with('product')->where('is_active', true)->where('price_bdt', '>', 0)->whereHas('product', fn ($q) => $q->where('is_active', true))->firstOrFail();
    }

    protected function coupon(array $attrs = []): Coupon
    {
        return Coupon::create($attrs + ['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
    }

    protected function paidOrder(User $user, Plan $plan): Order
    {
        return Order::create(['number' => Order::generateNumber(), 'user_id' => $user->id, 'product_id' => $plan->product_id, 'plan_id' => $plan->id,
            'item_name' => 'x', 'customer_name' => $user->name, 'email' => $user->email, 'amount' => 1000, 'payment_status' => 'paid', 'paid_at' => now()]);
    }

    public function test_product_category_plan_and_billing_cycle_targeting(): void
    {
        $plan = $this->plan();
        $other = Product::where('id', '!=', $plan->product_id)->firstOrFail();

        $this->assertNull($this->coupon(['code' => 'A', 'product_ids' => [$plan->product_id]])->problemFor($plan));
        $this->assertSame('not_for_plan', $this->coupon(['code' => 'B', 'product_ids' => [$other->id]])->problemFor($plan));
        $this->assertNull($this->coupon(['code' => 'C', 'category_ids' => [$plan->product->product_category_id]])->problemFor($plan));
        $this->assertSame('not_for_plan', $this->coupon(['code' => 'D', 'category_ids' => [999999]])->problemFor($plan));
        $this->assertNull($this->coupon(['code' => 'E', 'billing_periods' => [$plan->billing_period]])->problemFor($plan));
        $this->assertSame('not_for_plan', $this->coupon(['code' => 'F', 'billing_periods' => [$plan->billing_period === 'monthly' ? 'yearly' : 'monthly']])->problemFor($plan));
    }

    public function test_new_purchase_or_renewal_only(): void
    {
        $plan = $this->plan();
        $renewOnly = $this->coupon(['code' => 'RENEW', 'applies_to' => 'renewal']);
        $newOnly = $this->coupon(['code' => 'NEWBIE', 'applies_to' => 'new']);

        $this->assertSame('not_for_renewal', $renewOnly->problemFor($plan, ['renewal' => false]));
        $this->assertNull($renewOnly->problemFor($plan, ['renewal' => true]));
        $this->assertSame('not_for_new', $newOnly->problemFor($plan, ['renewal' => true]));
        $this->assertNull($newOnly->problemFor($plan));
    }

    public function test_customer_segments_and_per_customer_limit(): void
    {
        $plan = $this->plan();
        $buyer = User::create(['name' => 'Old Buyer', 'email' => 'old@example.com', 'password' => 'secret123', 'role' => 'customer']);
        $fresh = User::create(['name' => 'New Buyer', 'email' => 'new@example.com', 'password' => 'secret123', 'role' => 'customer']);
        $this->paidOrder($buyer, $plan);

        $firstTime = $this->coupon(['code' => 'FIRST', 'customers' => 'new']);
        $this->assertSame('not_for_you', $firstTime->problemFor($plan, ['user' => $buyer]));
        $this->assertNull($firstTime->problemFor($plan, ['user' => $fresh]));
        $this->assertNull($firstTime->problemFor($plan), 'unknown buyer is checked again at order time');

        $loyal = $this->coupon(['code' => 'LOYAL', 'customers' => 'returning']);
        $this->assertNull($loyal->problemFor($plan, ['user' => $buyer]));
        $this->assertSame('not_for_you', $loyal->problemFor($plan, ['user' => $fresh]));

        $vip = $this->coupon(['code' => 'VIP', 'customers' => 'listed', 'user_ids' => [$fresh->id]]);
        $this->assertNull($vip->problemFor($plan, ['user' => $fresh]));
        $this->assertSame('not_for_you', $vip->problemFor($plan, ['user' => $buyer]));

        $once = $this->coupon(['code' => 'ONCE', 'per_customer_limit' => 1]);
        $this->assertNull($once->problemFor($plan, ['user' => $buyer]));
        $once->redeem($this->paidOrder($buyer, $plan), 100);
        $this->assertSame('already_used', $once->problemFor($plan, ['user' => $buyer]));
        $this->assertSame('already_used', $once->problemFor($plan, ['email' => 'OLD@example.com']));
        $this->assertNull($once->problemFor($plan, ['user' => $fresh]));
        $this->assertSame(1, $once->fresh()->used_count);

        // A cancelled order gives the use back.
        $once->redemptions()->first()->order->update(['payment_status' => 'cancelled']);
        $this->assertNull($once->problemFor($plan, ['user' => $buyer]));
    }

    public function test_listed_segment_matches_by_email(): void
    {
        $plan = $this->plan();
        $segment = Segment::create(['name' => 'Everyone opted in', 'rules' => ['consent' => 'customers']]);
        Contact::create(['email' => 'seg@example.com', 'name' => 'Seg', 'email_opt_in' => true]);
        $c = $this->coupon(['code' => 'SEG', 'customers' => 'listed', 'segment_ids' => [$segment->id]]);

        $this->assertNull($c->problemFor($plan, ['email' => 'seg@example.com']));
        $this->assertSame('not_for_you', $c->problemFor($plan, ['email' => 'nobody@example.com']));
    }

    public function test_multi_currency_amounts_and_minimums(): void
    {
        $plan = $this->plan();
        $fixed = $this->coupon(['code' => 'FIX', 'type' => 'fixed', 'value' => 500, 'fixed_amounts' => ['USD' => 5]]);
        $this->assertSame(500.0, $fixed->discountOn(3000));
        $this->assertSame(5.0, $fixed->discountOn(30, 'USD'));
        // No rupee amount set: the Taka amount follows the package's own price ratio.
        $this->assertSame(350.0, $fixed->discountOn(2100, 'INR', 3000));
        $this->assertSame(10.0, $fixed->discountOn(10), 'never more than the amount');

        $pct = $this->coupon(['code' => 'PCT', 'value' => 20]);
        $this->assertSame(6.0, $pct->discountOn(30, 'USD'));

        $min = $this->coupon(['code' => 'MIN', 'min_amount' => 999999, 'min_amounts' => ['USD' => 10]]);
        $this->assertSame('min_amount', $min->problemFor($plan));
        $this->assertNull($min->problemFor($plan, ['currency' => 'USD', 'amount' => 25]));
        $this->assertSame('min_amount', $min->problemFor($plan, ['currency' => 'USD', 'amount' => 5]));
    }

    public function test_checkout_records_the_redemption_and_enforces_customer_rules(): void
    {
        $s = app(Settings::class);
        $s->setGroup('payment', ['manual_enabled' => true, 'manual_methods' => [['name' => 'bKash', 'number' => '01700000000']]] + $s->group('payment'));
        $plan = $this->plan();
        $user = User::create(['name' => 'Rahim', 'email' => 'rahim@example.com', 'phone' => '01711000000', 'password' => 'secret123', 'role' => 'customer']);
        $coupon = $this->coupon(['code' => 'ONCE', 'per_customer_limit' => 1]);
        $form = ['customer_name' => 'Rahim', 'phone' => '01711000000', 'payment_method' => 'manual', 'manual_method' => 'bKash',
            'manual_sender' => '01711000000', 'manual_trx' => 'TRX1', 'coupon' => 'once', 'agree' => 1];

        $this->actingAs($user)->post(route('checkout.store', $plan), $form)->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('ONCE', $order->coupon_code);
        $this->assertSame(1, $coupon->redemptions()->count());
        $this->assertSame(1, $coupon->fresh()->used_count);

        $this->actingAs($user)->post(route('checkout.store', $plan), ['manual_trx' => 'TRX2'] + $form)->assertSessionHasErrors('coupon');
        $this->assertSame(1, Order::count());
    }

    public function test_popup_shows_on_matching_pages_and_applies_its_coupon(): void
    {
        $coupon = $this->coupon(['code' => 'POP20', 'value' => 20]);
        PopupCampaign::create(['name' => 'Test', 'style' => 'modal', 'coupon_id' => $coupon->id, 'coupon_action' => 'apply',
            'heading' => ['en' => 'Twenty off', 'bn' => 'বিশ শতাংশ ছাড়'], 'pages' => ['/'], 'trigger' => 'load']);

        $this->get('/?lang=en')->assertOk()->assertSee('data-popup=', false)->assertSee('Twenty off')->assertSee('POP20');
        $this->get('/contact?lang=en')->assertDontSee('data-popup=', false);

        $this->get(route('coupon.apply', 'pop20').'?next=/products')->assertRedirect('/products');
        $this->assertSame('POP20', session('coupon'));
        $this->get(route('checkout.show', $this->plan()).'?lang=en')->assertOk()->assertSee('value="POP20"', false);

        $popup = PopupCampaign::first();
        $this->post(route('promo.hit', $popup->id), ['type' => 'click'])->assertNoContent();
        $this->assertSame(1, $popup->fresh()->clicks);
    }

    public function test_popup_path_rules(): void
    {
        $p = new PopupCampaign(['pages' => ['/products*', '/'], 'exclude_pages' => ['/products/secret']]);
        $this->assertTrue($p->matchesPath('/'));
        $this->assertTrue($p->matchesPath('products/accounting'));
        $this->assertFalse($p->matchesPath('/products/secret'));
        $this->assertFalse($p->matchesPath('/contact'));
        $this->assertTrue((new PopupCampaign(['pages' => []]))->matchesPath('/anything'));
    }

    public function test_admin_pages_open(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coupon = $this->coupon();
        $this->actingAs($admin);
        $this->get(CouponResource::getUrl('index'))->assertOk();
        $this->get(CouponResource::getUrl('create'))->assertOk();
        $this->get(CouponResource::getUrl('edit', ['record' => $coupon]))->assertOk();
        $this->get(PopupCampaignResource::getUrl('index'))->assertOk();
        $this->get(PopupCampaignResource::getUrl('create'))->assertOk();
    }
}
