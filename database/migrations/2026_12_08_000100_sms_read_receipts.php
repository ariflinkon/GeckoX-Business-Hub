<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // WhatsApp shows when a message was read (blue ticks); the WhatsApp server reports it, the reports page shows it.
        // A paid order from the same number or account within a few days of a message credits that message ("bought").
        Schema::table('sms_messages', function (Blueprint $t) {
            $t->timestamp('read_at')->nullable()->after('delivered_at');
            $t->timestamp('purchased_at')->nullable()->after('read_at');
            $t->foreignId('order_id')->nullable()->after('purchased_at')->constrained()->nullOnDelete();
            $t->index(['channel', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('sms_messages', function (Blueprint $t) {
            $t->dropIndex(['channel', 'created_at']);
            $t->dropConstrainedForeignId('order_id');
            $t->dropColumn(['read_at', 'purchased_at']);
        });
    }
};
