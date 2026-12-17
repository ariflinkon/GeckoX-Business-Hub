<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Editable e-mail templates (Outreach → Email templates): pre-inlined HTML per language, light or dark, imported and
// exported as JSON. Without a row the built-in design is used. Automations and campaigns can pick a design and a coupon.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('email_templates')) {
            Schema::create('email_templates', function (Blueprint $table) {
                $table->id();
                $table->string('key', 60)->unique();
                $table->string('theme', 10)->default('light');   // light | dark
                $table->string('layout', 10)->default('card');   // card | minimal
                $table->json('subject')->nullable();
                $table->json('preheader')->nullable();
                $table->json('html')->nullable();                // full, inline-styled document per language
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        foreach (['automations', 'broadcasts'] as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                if (! Schema::hasColumn($t, 'email_template')) {
                    $table->string('email_template', 60)->nullable();
                }
                if (! Schema::hasColumn($t, 'coupon_code')) {
                    $table->string('coupon_code', 40)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['automations', 'broadcasts'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn(['email_template', 'coupon_code']));
        }
        Schema::dropIfExists('email_templates');
    }
};
