<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Short payment link for an unpaid order (geckox.net/p/<token>), sent to the customer from the mobile app.
        Schema::table('orders', function (Blueprint $t) {
            $t->string('pay_token', 20)->nullable()->unique()->after('number');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropUnique(['pay_token']);
            $t->dropColumn('pay_token');
        });
    }
};
