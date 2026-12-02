<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Send now" in the Outbox: a marketing message the admin wants out even during quiet hours.
        Schema::table('sms_messages', function (Blueprint $t) {
            $t->boolean('skip_quiet_hours')->default(false)->after('send_after');
        });
    }

    public function down(): void
    {
        Schema::table('sms_messages', function (Blueprint $t) {
            $t->dropColumn('skip_quiet_hours');
        });
    }
};
