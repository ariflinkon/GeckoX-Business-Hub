<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per server-side conversion call (Meta CAPI, TikTok Events API, GA4 Measurement Protocol).
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 20)->index();
            $table->string('event', 40);
            $table->string('event_id', 80)->nullable()->index();
            $table->string('status', 12)->index(); // sent | failed
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->decimal('value', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->nullableMorphs('subject');
            $table->string('response', 500)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        // Browser IDs saved with the order, so the server-side Purchase matches the visitor
        // even when the payment gateway's callback has no cookies.
        Schema::table('orders', function (Blueprint $table) {
            $table->json('tracking')->nullable()->after('utm');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_events');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('tracking'));
    }
};
