<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Abandoned checkouts: saved as soon as a visitor types an e-mail or phone on the order form. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_carts', function (Blueprint $t) {
            $t->id();
            $t->string('token', 40)->unique();
            $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120)->nullable();
            $t->string('email', 190)->nullable()->index();
            $t->string('phone', 30)->nullable();
            $t->string('locale', 5)->default('en');
            $t->decimal('amount', 12, 2)->default(0);
            $t->string('coupon_code', 40)->nullable();
            $t->json('utm')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('status', 16)->default('open'); // open | converted | lost | stopped
            $t->unsignedTinyInteger('step')->default(0); // reminders sent
            $t->timestamp('last_activity_at')->nullable();
            $t->timestamp('reminded_at')->nullable();
            $t->timestamp('clicked_at')->nullable();
            $t->timestamp('converted_at')->nullable();
            $t->boolean('recovered')->default(false); // converted after a reminder
            $t->timestamps();
            $t->index(['status', 'last_activity_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_carts');
    }
};
