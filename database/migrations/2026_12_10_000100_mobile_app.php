<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // GeckoX mobile app: an admin connects a phone (QR) to see orders, reports and campaign reports, approve and create orders.
        // Each row is one connected phone for one admin; only SHA-256 hashes of the code and token are stored.
        Schema::create('app_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name')->nullable();                 // phone model, from the app
            $t->string('token_hash', 64)->nullable()->unique();
            $t->string('pairing_code_hash', 64)->nullable()->index();
            $t->timestamp('pairing_expires_at')->nullable();
            $t->string('app_version', 20)->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_tokens');
    }
};
