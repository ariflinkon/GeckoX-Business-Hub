<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// E-mail API providers (Brevo, Sender.net, Mailjet, Mailtrap, Resend): sent / failed per provider per day, and the
// unique recipients each provider has seen (as SHA-256 hashes). Free plans limit daily, monthly and contact counts;
// e-mail fails over to the next provider at a limit. Also moves the old settings to the new layout:
//  - mail.mailer (smtp | env) becomes mail.driver;
//  - campaign e-mail through Brevo / SendLayer becomes "API providers", and the Brevo key moves to mail.brevo_key_enc.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('email_provider_usage')) {
            Schema::create('email_provider_usage', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 20);
                $table->date('date');
                $table->unsignedInteger('sent')->default(0);
                $table->unsignedInteger('failed')->default(0);
                $table->unique(['provider', 'date']);
            });
        }
        if (! Schema::hasTable('email_provider_contacts')) {
            Schema::create('email_provider_contacts', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 20);
                $table->char('email_hash', 64);
                $table->timestamp('created_at')->nullable();
                $table->unique(['provider', 'email_hash']);
            });
        }

        $get = fn (string $key) => json_decode((string) DB::table('settings')->where('key', $key)->value('value'), true) ?: [];
        $put = fn (string $key, array $value) => DB::table('settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        $mail = $get('mail');
        $marketing = $get('marketing');
        $changed = false;

        if (! isset($mail['driver'])) {
            $mail['driver'] = ($mail['mailer'] ?? 'env') === 'smtp' ? 'smtp' : 'env';
            $changed = true;
        }
        if (filled($marketing['brevo_key_enc'] ?? null) && blank($mail['brevo_key_enc'] ?? null)) {
            $mail['brevo_key_enc'] = $marketing['brevo_key_enc'];
            if ((int) ($marketing['brevo_per_day'] ?? 0) > 0) {
                $mail['providers']['brevo']['daily_limit'] = (int) $marketing['brevo_per_day'];
            }
            $changed = true;
        }
        $hasBrevo = filled($mail['brevo_key_enc'] ?? null);
        foreach (['provider', 'fallback'] as $key) {
            if (in_array($marketing[$key] ?? null, ['brevo', 'sendlayer'], true)) {
                $marketing[$key] = $hasBrevo ? 'providers' : ($key === 'provider' ? 'smtp' : null);
                $changed = true;
            }
        }

        if ($changed) {
            $put('mail', $mail);
            $put('marketing', $marketing);
            Cache::forget(Settings::CACHE_KEY);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_provider_contacts');
        Schema::dropIfExists('email_provider_usage');
    }
};
