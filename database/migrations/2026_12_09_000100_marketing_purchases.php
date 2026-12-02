<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // E-mail reports show "bought" too: a paid order from the same e-mail or account within a few days of an e-mail.
        Schema::table('marketing_messages', function (Blueprint $t) {
            $t->timestamp('purchased_at')->nullable()->after('unsubscribed_at');
            $t->foreignId('order_id')->nullable()->after('purchased_at')->constrained()->nullOnDelete();
            $t->index(['channel', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('marketing_messages', function (Blueprint $t) {
            $t->dropIndex(['channel', 'created_at']);
            $t->dropConstrainedForeignId('order_id');
            $t->dropColumn('purchased_at');
        });
    }
};
