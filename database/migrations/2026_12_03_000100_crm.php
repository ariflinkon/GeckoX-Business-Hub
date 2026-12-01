<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $t) {
            $t->decimal('value', 12, 2)->nullable()->after('budget');            // expected deal size, BDT
            $t->foreignId('assigned_to')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $t->string('next_action')->nullable()->after('assigned_to');
            $t->timestamp('next_action_at')->nullable()->index()->after('next_action');
            $t->string('lost_reason')->nullable()->after('next_action_at');
            $t->timestamp('stage_changed_at')->nullable()->after('lost_reason');
            $t->timestamp('closed_at')->nullable()->after('stage_changed_at');  // won or lost
        });

        Schema::create('lead_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 20)->default('note'); // note | call | email | whatsapp | meeting | stage | quote
            $t->text('body')->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_activities');
        Schema::table('leads', function (Blueprint $t) {
            $t->dropConstrainedForeignId('assigned_to');
            $t->dropColumn(['value', 'next_action', 'next_action_at', 'lost_reason', 'stage_changed_at', 'closed_at']);
        });
    }
};
