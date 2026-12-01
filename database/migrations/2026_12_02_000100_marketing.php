<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Everyone the business can reach: customers, newsletter subscribers, leads, unfinished checkouts.
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->nullable()->unique();
            $table->string('phone', 30)->nullable()->index();
            $table->string('name', 120)->nullable();
            $table->string('locale', 5)->default('bn');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('sources')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('email_opt_in')->default(false);
            $table->timestamp('opted_in_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->unsignedInteger('orders_count')->default(0);
            $table->decimal('total_spent', 12, 2)->default(0);
            $table->timestamp('last_order_at')->nullable();
            $table->timestamp('last_emailed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('segments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('rules')->nullable();
            $table->timestamps();
        });

        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('channel', 10)->default('email'); // email | sms
            $table->foreignId('segment_id')->nullable()->constrained()->nullOnDelete();
            $table->json('subject')->nullable();
            $table->json('preheader')->nullable();
            $table->json('body')->nullable();
            $table->json('sms_text')->nullable();
            $table->string('status', 12)->default('draft'); // draft | scheduled | sending | sent | cancelled
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('recipients')->default(0);
            $table->timestamps();
        });

        Schema::create('automations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trigger', 20); // welcome | after_purchase | win_back
            $table->unsignedSmallInteger('delay_days')->default(0);
            $table->string('channel', 10)->default('email');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->json('subject')->nullable();
            $table->json('body')->nullable();
            $table->json('sms_text')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('active_since')->nullable(); // only people who qualify after this get it
            $table->timestamps();
        });

        // One row per person per send, for both campaigns and automations.
        Schema::create('marketing_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broadcast_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('automation_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('ref', 40)->nullable(); // e.g. the order an after-purchase e-mail is about
            $table->string('channel', 10);
            $table->string('status', 10)->default('queued'); // queued | sent | failed | skipped
            $table->string('provider', 12)->nullable();
            $table->string('provider_id', 190)->nullable();
            $table->string('token', 40)->unique();
            $table->string('error', 300)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
            $table->index(['broadcast_id', 'status']);
            $table->index(['automation_id', 'contact_id', 'ref']);
            $table->index(['provider', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_messages');
        Schema::dropIfExists('automations');
        Schema::dropIfExists('broadcasts');
        Schema::dropIfExists('segments');
        Schema::dropIfExists('contacts');
    }
};
