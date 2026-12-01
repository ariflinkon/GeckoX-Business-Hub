<?php

namespace Tests\Feature;

use App\Mail\OrderCompleted;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderFulfillment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DownloadDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function order(string $delivery = 'download', ?string $url = 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOp/view?usp=sharing'): Order
    {
        $product = Product::create(['type' => 'saas', 'slug' => 'stock-book-'.$delivery, 'name' => ['en' => 'Stock Book', 'bn' => 'স্টক বুক'],
            'delivery' => $delivery, 'download_url' => $url, 'download_note' => ['en' => 'Open the file and enable macros.', 'bn' => 'ফাইল খুলে ম্যাক্রো চালু করুন।'], 'is_active' => true]);
        $plan = Plan::create(['product_id' => $product->id, 'name' => ['en' => 'Lifetime'], 'billing_period' => 'lifetime', 'price_bdt' => 1500, 'requires_license' => true, 'is_active' => true]);
        $user = User::factory()->create(['role' => 'customer']);

        return Order::create(['number' => Order::generateNumber(), 'user_id' => $user->id, 'product_id' => $product->id, 'plan_id' => $plan->id,
            'item_name' => 'Stock Book · Lifetime', 'customer_name' => 'Rahim', 'email' => $user->email, 'phone' => '01711000000',
            'amount' => 1500, 'currency' => 'BDT', 'payment_method' => 'manual', 'payment_status' => 'pending', 'status' => 'pending', 'locale' => 'en']);
    }

    public function test_download_only_product_is_delivered_without_a_license(): void
    {
        Mail::fake();
        $order = app(OrderFulfillment::class)->markPaid($this->order());

        $this->assertSame('completed', $order->status);
        $this->assertNull($order->license_error);
        $this->assertSame('https://drive.google.com/uc?export=download&id=1AbCdEfGhIjKlMnOp', $order->downloadUrl());

        Mail::assertSent(OrderCompleted::class, function (OrderCompleted $mail) {
            $html = $mail->render();

            return str_contains($html, 'uc?export=download&amp;id=1AbCdEfGhIjKlMnOp')
                && str_contains($html, 'enable macros')
                && str_contains($html, '/account/sign-in/')
                && ! str_contains($html, __('site.order.license_pending', [], 'en'));
        });
    }

    public function test_unsafe_download_links_are_dropped(): void
    {
        $this->assertNull($this->order('download', 'javascript:alert(1)')->downloadUrl());
    }

    public function test_magic_link_signs_the_customer_in_once_valid(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->get($user->magicLoginUrl('portal.orders'))->assertRedirect(route('portal.orders'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_magic_link_is_refused_when_expired_tampered_or_for_staff(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $expired = URL::temporarySignedRoute('account.magic', now()->subMinute(), ['user' => $user->id, 'to' => 'portal.orders', 'h' => $user->magicHash()]);
        $this->get($expired)->assertRedirect(route('login'));
        $this->get($user->magicLoginUrl().'x')->assertRedirect(route('login'));

        $url = $user->magicLoginUrl();
        $user->update(['password' => 'changed-password-123']);
        $this->get($url)->assertRedirect(route('login'));
        $this->assertGuest();

        $this->assertNull(User::factory()->create(['role' => 'admin'])->magicLoginUrl());
    }
}
