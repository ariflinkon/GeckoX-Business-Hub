<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('subject');
            $t->string('category', 20)->default('technical'); // technical | license | billing | other
            $t->string('license_id', 40)->nullable();          // LIC-… the question is about
            $t->string('status', 20)->default('open')->index(); // open (our turn) | answered (customer's turn) | closed
            $t->string('priority', 10)->default('normal');      // normal | high
            $t->string('locale', 5)->default('bn');            // language the customer wrote in, for our e-mails
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('last_reply_at')->nullable()->index();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_staff')->default(false);
            $t->text('body');
            $t->string('attachment')->nullable();      // private disk path
            $t->string('attachment_name')->nullable();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
    }
};
