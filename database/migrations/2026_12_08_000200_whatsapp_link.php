<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The built-in WhatsApp server runs on the website's own hosting and shows its link state (QR / code / linked) in the admin.
        Schema::table('sms_devices', function (Blueprint $t) {
            $t->boolean('runs_here')->default(false)->after('channel');
            $t->string('link_state', 20)->nullable()->after('runs_here');   // idle | starting | qr | code | connected | logged_out | error | no_node
            $t->text('link_qr')->nullable()->after('link_state');
            $t->string('link_code', 16)->nullable()->after('link_qr');
            $t->string('link_phone', 30)->nullable()->after('link_code');  // number to get a pairing code for, instead of a QR
            $t->string('link_command', 20)->nullable()->after('link_phone');
            $t->string('link_error')->nullable()->after('link_command');
            $t->timestamp('link_requested_at')->nullable()->after('link_error');
            $t->timestamp('link_updated_at')->nullable()->after('link_requested_at');
        });
    }

    public function down(): void
    {
        Schema::table('sms_devices', function (Blueprint $t) {
            $t->dropColumn(['runs_here', 'link_state', 'link_qr', 'link_code', 'link_phone', 'link_command', 'link_error', 'link_requested_at', 'link_updated_at']);
        });
    }
};
