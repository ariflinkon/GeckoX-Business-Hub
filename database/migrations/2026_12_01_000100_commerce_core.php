<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 of the business-platform upgrade:
 * - products/plans can come from the License Panel catalog (Store API)
 * - customers' licenses are cached locally for the portal (refreshed by webhooks)
 * - own SMS gateway for promotional SMS: Android phones with a SIM fetch queued messages and report back
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('source', 20)->default('local')->after('type');           // local | license (synced from the License Panel)
            $table->string('license_kind', 20)->nullable()->after('license_product_code'); // device | subscription
            $table->json('license_snapshot')->nullable()->after('license_kind');    // last catalog entry from the panel
            $table->timestamp('license_synced_at')->nullable()->after('license_snapshot');
            $table->json('landing')->nullable()->after('faqs');                      // funnel landing page sections
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->string('license_plan')->nullable()->after('license_plan_code');  // server plan code (subscription products)
            $table->unsignedSmallInteger('license_months')->nullable()->after('license_plan');
            $table->string('license_hosting', 20)->nullable()->after('license_months'); // cloud | self_hosted
            $table->boolean('is_trial')->default(false)->after('license_hosting');
            $table->decimal('renewal_price_bdt', 12, 2)->nullable()->after('compare_price_bdt');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->timestamp('licenses_synced_at')->nullable()->after('phone_verified_at');
            $table->string('google_id', 64)->nullable()->unique()->after('licenses_synced_at');    // one-click sign-in
            $table->string('facebook_id', 64)->nullable()->unique()->after('google_id');
            $table->string('avatar_url', 500)->nullable()->after('facebook_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('renew_license_id', 40)->nullable()->after('is_renewal');
            $table->text('license_key')->nullable()->change();   // now stored encrypted
        });

        // Customers' licenses as the License Panel reports them (the full key only when this site issued it).
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('license_id', 40)->unique();                // LIC-…
            $table->string('product_code', 60)->index();
            $table->string('product_name')->nullable();
            $table->string('category', 30)->nullable();                // excel | desktop | android | cloud | self_hosted
            $table->string('type', 20)->nullable();                    // lifetime | term | trial | subscription
            $table->string('period', 60)->nullable();
            $table->string('status', 20)->default('active')->index();  // active | suspended | revoked | expired | converted
            $table->string('key_hint', 12)->nullable();
            $table->text('key_encrypted')->nullable();
            $table->unsignedSmallInteger('max_devices')->nullable();
            $table->unsignedSmallInteger('active_devices')->default(0);
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('grace_until')->nullable();
            $table->unsignedSmallInteger('term_months')->nullable();
            $table->string('plan_code', 60)->nullable();
            $table->string('plan_name')->nullable();
            $table->string('hosting', 20)->nullable();
            $table->string('download_url', 500)->nullable();
            $table->json('devices')->nullable();
            $table->json('raw')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('license_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 80)->unique();
            $table->string('type', 60)->index();
            $table->string('external_id', 64)->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('sms_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token_hash', 64)->nullable()->unique();    // sha256 of the device token
            $table->string('pairing_code_hash', 64)->nullable()->index();
            $table->timestamp('pairing_expires_at')->nullable();
            $table->string('phone_number', 30)->nullable();
            $table->string('operator', 40)->nullable();
            $table->unsignedTinyInteger('sim_slot')->nullable();
            $table->string('app_version', 20)->nullable();
            $table->string('device_model', 80)->nullable();
            $table->unsignedTinyInteger('battery')->nullable();
            $table->boolean('charging')->nullable();
            $table->string('network', 20)->nullable();
            $table->unsignedSmallInteger('per_minute')->default(6);
            $table->unsignedInteger('per_day')->default(200);
            $table->boolean('allow_marketing')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 36)->unique();
            $table->string('to', 20)->index();
            $table->text('body');
            $table->string('purpose', 20)->default('marketing')->index();     // marketing | transactional (never sign-in codes)
            $table->unsignedTinyInteger('priority')->default(9);               // lower goes first: 5 service notice, 9 marketing
            $table->string('status', 20)->default('queued')->index();          // queued | sending | sent | delivered | failed | cancelled
            $table->foreignId('sms_device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('related');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('parts')->nullable();
            $table->timestamp('send_after')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('claim_token', 32)->nullable()->index();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();
            $table->index(['status', 'priority', 'id']);
        });

        Schema::create('sms_inbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sms_device_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from', 20)->index();
            $table->text('body');
            $table->timestamp('received_at')->nullable();
            $table->string('action', 30)->nullable(); // e.g. unsubscribed
            $table->timestamps();
        });

        Schema::create('sms_optouts', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->unique();
            $table->string('source', 30)->default('reply');
            $table->timestamps();
        });

        // EPS sandbox host is sandboxpgapi.eps.com.bd (EPS Sandbox Merchant API guide v4); fix the old default.
        $pay = DB::table('settings')->where('key', 'payment')->first();
        if ($pay) {
            $p = json_decode((string) $pay->value, true) ?: [];
            if (($p['eps_sandbox_url'] ?? null) === 'https://sandbox-pgapi.eps.com.bd') {
                $p['eps_sandbox_url'] = 'https://sandboxpgapi.eps.com.bd';
                DB::table('settings')->where('key', 'payment')->update(['value' => json_encode($p, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            }
        }

        // Brand palette 2026 (olive / lime on near-black). Only replace colours that still have the old defaults,
        // so a colour someone picked in Admin → Appearance is kept.
        $row = DB::table('settings')->where('key', 'theme')->first();
        if ($row) {
            $theme = json_decode((string) $row->value, true) ?: [];
            $old = ['primary' => '#0F7A4A', 'primary_ink' => '#FFFFFF', 'accent' => '#C8F031', 'ink' => '#10140F', 'paper' => '#F6F5F0', 'muted' => '#5E6660', 'line' => '#DEDDD4', 'dark' => '#0C110D'];
            $new = ['primary' => '#4E7A1C', 'primary_ink' => '#FFFFFF', 'accent' => '#A3C83A', 'ink' => '#141A0E', 'paper' => '#F6F6F1', 'muted' => '#5C6552', 'line' => '#E3E6DA', 'dark' => '#0B0F08'];
            foreach ($old as $k => $v) {
                if (! isset($theme[$k]) || strcasecmp((string) $theme[$k], $v) === 0) {
                    $theme[$k] = $new[$k];
                }
            }
            DB::table('settings')->where('key', 'theme')->update(['value' => json_encode($theme, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_optouts');
        Schema::dropIfExists('sms_inbox');
        Schema::dropIfExists('sms_messages');
        Schema::dropIfExists('sms_devices');
        Schema::dropIfExists('license_webhook_events');
        Schema::dropIfExists('licenses');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('renew_license_id'));
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['google_id']);
            $t->dropUnique(['facebook_id']);
            $t->dropColumn(['phone_verified_at', 'licenses_synced_at', 'google_id', 'facebook_id', 'avatar_url']);
        });
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn(['license_plan', 'license_months', 'license_hosting', 'is_trial', 'renewal_price_bdt']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['source', 'license_kind', 'license_snapshot', 'license_synced_at', 'landing']));
    }
};
