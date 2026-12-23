<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the first tool for an office needs from the account: one letterhead and a second step at sign-in. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'two_factor_secret')) {
            Schema::table('users', function (Blueprint $t) {
                $t->text('two_factor_secret')->nullable();                 // encrypted
                $t->text('two_factor_codes')->nullable();                  // hashes of the codes for a lost phone
                $t->timestamp('two_factor_at')->nullable();                // on since; null = off
                $t->unsignedBigInteger('two_factor_step')->nullable();     // the last code used, so none works twice
                $t->timestamp('sessions_ended_at')->nullable();            // "sign out other devices"
            });
        }

        if (! Schema::hasTable('business_profiles')) {
            Schema::create('business_profiles', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $t->string('name', 190)->nullable();
                $t->string('name_en', 190)->nullable();
                $t->string('address', 300)->nullable();
                $t->string('address_en', 300)->nullable();
                $t->string('phone', 60)->nullable();
                $t->string('email', 190)->nullable();
                $t->string('website', 190)->nullable();
                $t->string('licence_no', 60)->nullable();
                $t->string('hajj_licence_no', 60)->nullable();
                $t->string('umrah_licence_no', 60)->nullable();
                $t->string('signatory', 190)->nullable();
                $t->string('logo_path')->nullable();
                $t->string('signature_path')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Migrations of this website only add. The older code does not read any of this, so going back needs no change here,
        // and the letterheads and second steps of customers are still there when the update is put in again.
    }
};
