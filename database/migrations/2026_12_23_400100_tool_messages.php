<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What an online tool asked this website to send, by the tool's own id, so nothing goes out twice (App\Services\ToolMessages). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tool_messages')) {
            return;
        }
        Schema::create('tool_messages', function (Blueprint $table) {
            $table->id();
            $table->string('product_code', 16);
            $table->uuid('message_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('license_id', 40);
            $table->string('channel', 10);
            $table->string('state', 12)->default('queued');
            $table->string('reason', 40)->nullable();
            // SMS and WhatsApp wait in sms_messages. An e-mail waits here, and its text is emptied once it has gone.
            $table->foreignId('sms_message_id')->nullable()->constrained()->nullOnDelete();
            $table->text('mail')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();
            $table->unique(['product_code', 'message_id']);
            $table->index(['product_code', 'license_id', 'created_at']);
            $table->index(['channel', 'state']);
        });
    }

    public function down(): void
    {
        // A record of what was sent for customers, so it stays.
    }
};
