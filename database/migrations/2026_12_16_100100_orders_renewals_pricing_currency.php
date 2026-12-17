<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Order lifecycle, renewals and extensions, customer-specific prices and the third currency (INR):
 *  - plans: own Rupee prices (empty = converted from Taka with the admin's rate)
 *  - orders: the currency the customer saw (amount stays in Taka, which is what EPS and bKash charge),
 *    the custom price used, how many months an extension added, the trial it upgrades, and why it was cancelled
 *  - contacts: the business name, kept apart from the person's name
 *  - customer_custom_prices: a customer's own (e.g. grandfathered) price for a plan
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $t) {
            $t->decimal('price_inr', 12, 2)->nullable()->after('price_usd');
            $t->decimal('compare_price_inr', 12, 2)->nullable()->after('price_inr');
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->string('display_currency', 3)->nullable()->after('currency');
            $t->decimal('display_subtotal', 12, 2)->nullable()->after('display_currency');
            $t->decimal('display_discount', 12, 2)->nullable()->after('display_subtotal');
            $t->decimal('display_amount', 12, 2)->nullable()->after('display_discount');
            $t->decimal('fx_rate', 14, 6)->nullable()->after('display_amount');          // Taka per 1 unit of display_currency
            $t->unsignedBigInteger('custom_price_id')->nullable()->after('coupon_code');
            $t->unsignedSmallInteger('extend_months')->nullable()->after('renew_license_id');
            $t->string('upgrade_license_id', 40)->nullable()->after('extend_months');
            $t->string('cancel_reason', 60)->nullable()->after('status');
            $t->timestamp('cancelled_at')->nullable()->after('cancel_reason');
            $t->index(['payment_status', 'payment_method', 'created_at'], 'orders_unpaid_idx');
        });

        Schema::table('contacts', function (Blueprint $t) {
            $t->string('company', 190)->nullable()->after('name');
        });

        Schema::create('customer_custom_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->nullable()->constrained()->cascadeOnDelete();   // empty = every plan of the product
            $t->decimal('price_bdt', 12, 2);
            $t->decimal('price_inr', 12, 2)->nullable();
            $t->decimal('price_usd', 12, 2)->nullable();
            $t->string('applies_to', 10)->default('renewal');                       // renewal | all
            $t->boolean('is_active')->default(true);
            $t->string('source', 20)->default('admin');                             // admin | grandfathered
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();   // the purchase it was taken from
            $t->string('notes', 500)->nullable();
            $t->timestamps();
            $t->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_custom_prices');
        Schema::table('contacts', fn (Blueprint $t) => $t->dropColumn('company'));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex('orders_unpaid_idx');
            $t->dropColumn(['display_currency', 'display_subtotal', 'display_discount', 'display_amount', 'fx_rate', 'custom_price_id', 'extend_months', 'upgrade_license_id', 'cancel_reason', 'cancelled_at']);
        });
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn(['price_inr', 'compare_price_inr']));
    }
};
