<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // WhatsApp numbers added before the built-in server existed, and never paired with an outside server, move to the
        // built-in one, so "Link WhatsApp" shows a QR instead of a pairing code.
        DB::table('sms_devices')->where('channel', 'whatsapp')->where('runs_here', false)->whereNull('last_seen_at')->update(['runs_here' => true]);
    }

    public function down(): void
    {
        //
    }
};
