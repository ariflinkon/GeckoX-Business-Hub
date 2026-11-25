<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('description')->nullable();
            $table->string('type')->default('percent'); // percent | fixed
            $table->decimal('value', 12, 2);
            $table->string('division')->nullable();    // limit to studio | technology
            $table->json('plan_ids')->nullable();       // limit to specific plans
            $table->decimal('min_amount', 12, 2)->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedTinyInteger('deposit_percent')->nullable()->after('price_usd'); // e.g. 50 = pay half now
            $table->unsignedSmallInteger('delivery_days')->nullable()->after('deposit_percent');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('subtotal', 12, 2)->nullable()->after('currency');
            $table->decimal('discount', 12, 2)->default(0)->after('subtotal');
            $table->string('coupon_code')->nullable()->after('discount');
            $table->boolean('is_deposit')->default(false)->after('coupon_code');
            $table->decimal('balance_due', 12, 2)->default(0)->after('is_deposit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn(['deposit_percent', 'delivery_days']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['subtotal', 'discount', 'coupon_code', 'is_deposit', 'balance_due']));
    }
};
