<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coupons get a targeting matrix (products, categories, plans, billing cycles, new purchase or renewal, customer groups),
 * a per-customer limit and amounts per currency. Popup campaigns show a coupon (or any offer) on the website.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $t) {
            $t->json('product_ids')->nullable()->after('plan_ids');
            $t->json('category_ids')->nullable()->after('product_ids');
            $t->json('billing_periods')->nullable()->after('category_ids');      // monthly | yearly | lifetime …
            $t->string('applies_to', 12)->default('all')->after('billing_periods'); // all | new | renewal
            $t->string('customers', 12)->default('all')->after('applies_to');     // all | new | returning | listed
            $t->json('user_ids')->nullable()->after('customers');                 // for customers = listed
            $t->json('segment_ids')->nullable()->after('user_ids');               // Outreach segments (by e-mail)
            $t->unsignedInteger('per_customer_limit')->nullable()->after('max_uses');
            $t->json('fixed_amounts')->nullable()->after('value');               // {"INR": 200, "USD": 3} for fixed coupons
            $t->json('min_amounts')->nullable()->after('min_amount');            // {"INR": 1000, "USD": 15}
        });

        Schema::create('coupon_redemptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email')->nullable()->index();
            $t->string('currency', 3)->default('BDT');
            $t->decimal('discount', 12, 2)->default(0);
            $t->timestamps();
            $t->index(['coupon_id', 'user_id']);
        });

        Schema::create('popup_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->string('style', 12)->default('modal');           // modal | slide_in | top_bar
            $t->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $t->string('coupon_action', 8)->default('copy');     // copy | apply
            $t->json('heading')->nullable();
            $t->json('body')->nullable();
            $t->json('button_label')->nullable();
            $t->string('button_url', 500)->nullable();
            $t->string('image')->nullable();
            $t->string('trigger', 12)->default('delay');          // load | delay | scroll | exit
            $t->unsignedSmallInteger('delay_seconds')->default(5);
            $t->unsignedTinyInteger('scroll_percent')->default(50);
            $t->json('pages')->nullable();                        // ["/", "/products*"]; empty = every page
            $t->json('exclude_pages')->nullable();
            $t->string('audience', 12)->default('all');          // all | guests | customers
            $t->string('devices', 10)->default('all');           // all | desktop | mobile
            $t->string('frequency', 10)->default('days');        // once | session | days | always
            $t->unsignedSmallInteger('frequency_days')->default(3);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->integer('priority')->default(0);
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('clicks')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('popup_campaigns');
        Schema::dropIfExists('coupon_redemptions');
        Schema::table('coupons', fn (Blueprint $t) => $t->dropColumn([
            'product_ids', 'category_ids', 'billing_periods', 'applies_to', 'customers', 'user_ids', 'segment_ids',
            'per_customer_limit', 'fixed_amounts', 'min_amounts',
        ]));
    }
};
