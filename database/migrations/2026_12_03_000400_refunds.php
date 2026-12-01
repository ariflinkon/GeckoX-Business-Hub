<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->decimal('refunded_amount', 12, 2)->default(0)->after('amount');
            $t->timestamp('refunded_at')->nullable()->after('paid_at');
            $t->string('refund_reason')->nullable()->after('refunded_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['refunded_amount', 'refunded_at', 'refund_reason']));
    }
};
