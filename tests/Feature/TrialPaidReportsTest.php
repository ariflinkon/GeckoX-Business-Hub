<?php

namespace Tests\Feature;

use App\Filament\Pages\TrialPaidReports as Page;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\TrialPaidReports;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TrialPaidReportsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function order(Plan $plan, string $email, float $amount, array $extra = []): Order
    {
        return Order::create($extra + ['number' => 'GX-T'.random_int(10000, 99999), 'product_id' => $plan->product_id, 'plan_id' => $plan->id, 'item_name' => 'Test',
            'customer_name' => 'Rafi', 'email' => $email, 'currency' => 'BDT', 'amount' => $amount, 'payment_method' => $amount > 0 ? 'eps' : 'free',
            'payment_status' => 'paid', 'paid_at' => now()]);
    }

    /** @return array{0:Plan,1:Plan} a paid plan and a trial plan of the same product */
    protected function plans(): array
    {
        $paid = Plan::with('product')->where('is_active', true)->where('price_bdt', '>', 0)->firstOrFail();
        $trial = Plan::create(['product_id' => $paid->product_id, 'name' => ['en' => 'Free trial'], 'billing_period' => 'one_time', 'duration_days' => 7,
            'price_bdt' => 0, 'is_trial' => true, 'is_active' => true]);

        return [$paid, $trial];
    }

    public function test_trials_conversions_and_paid_split(): void
    {
        [$paid, $trial] = $this->plans();
        $this->order($trial, 'a@example.com', 0, ['created_at' => now()->subDays(5), 'paid_at' => now()->subDays(5)]);   // converts
        $this->order($trial, 'b@example.com', 0, ['created_at' => now()->subDays(20), 'paid_at' => now()->subDays(20)]); // expired (7 days)
        $this->order($trial, 'c@example.com', 0);                                                                          // active
        $this->order($paid, 'a@example.com', 1500, ['paid_at' => now()->subDays(2)]);
        $this->order($paid, 'd@example.com', 2000, ['is_renewal' => true, 'currency' => 'USD', 'amount' => 20]);
        // A trial started inside an app (no website order).
        $user = User::create(['name' => 'App user', 'email' => 'e@example.com', 'password' => 'secret123', 'role' => 'customer']);
        License::create(['user_id' => $user->id, 'license_id' => 'LIC-APPTRIAL1', 'product_code' => $paid->product->license_product_code ?: 'none',
            'type' => 'trial', 'status' => 'converted', 'issued_at' => now()->subDays(3)]);

        $r = app(TrialPaidReports::class);
        [$from, $to] = [CarbonImmutable::now()->subDays(29)->startOfDay(), CarbonImmutable::now()->endOfDay()];
        $trials = $r->trials($from, $to);
        $s = $r->trialSummary($trials);
        $this->assertSame(4, $s['total']);
        $this->assertSame(1, $s['app']);
        $this->assertSame(1, $s['active']);
        $this->assertSame(1, $s['expired']);
        $this->assertSame(2, $s['converted']);
        $this->assertEquals(50.0, $s['rate']);
        $this->assertSame(3, $trials->firstWhere('email', 'a@example.com')['days_to_convert']);

        $p = $r->paidSummary($r->paidOrders($from, $to));
        $this->assertSame(2, $p['orders'], 'free trial orders are not paid sales');
        $this->assertEquals(['BDT' => 1500.0, 'USD' => 20.0], $p['revenue']);
        $this->assertSame(1, $p['new']['orders']);
        $this->assertSame(1, $p['renewals']['orders']);
        $this->assertSame(2, array_sum(array_column($p['kinds'], 'orders')));

        // Product filter.
        $other = Product::where('id', '!=', $paid->product_id)->firstOrFail();
        $this->assertSame(0, $r->trials($from, $to, $other->id)->count());
    }

    public function test_page_opens_on_both_tabs_and_exports(): void
    {
        [$paid, $trial] = $this->plans();
        $this->order($trial, 'a@example.com', 0);
        $this->order($paid, 'a@example.com', 1500);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(Page::getUrl())->assertOk()->assertSee('Trials taken');
        $this->get(Page::getUrl(['tab' => 'paid']))->assertOk()->assertSee('Renewals & extensions');

        Livewire::test(Page::class)->set('range', 'custom')->set('from', now()->subDays(3)->toDateString())->set('to', now()->toDateString())
            ->callAction('export', ['format' => 'csv'])->assertFileDownloaded();
        Livewire::test(Page::class)->set('tab', 'paid')->callAction('export', ['format' => 'csv'])->assertFileDownloaded();
    }
}
