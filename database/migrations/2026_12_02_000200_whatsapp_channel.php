<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The gateway carries WhatsApp too: the owner's own WhatsApp server pairs and pulls jobs like an SMS phone.
        Schema::table('sms_devices', fn (Blueprint $t) => $t->string('channel', 10)->default('sms')->after('name'));
        Schema::table('sms_messages', function (Blueprint $t) {
            $t->string('channel', 10)->default('sms')->after('uuid');
            $t->index(['channel', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('sms_messages', function (Blueprint $t) {
            $t->dropIndex(['channel', 'status']);
            $t->dropColumn('channel');
        });
        Schema::table('sms_devices', fn (Blueprint $t) => $t->dropColumn('channel'));
    }
};
