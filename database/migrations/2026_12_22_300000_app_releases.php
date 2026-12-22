<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Phone and desktop builds of the online tools, and a log of what administrators change in a tool from this admin. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_releases')) {
            Schema::create('app_releases', function (Blueprint $table) {
                $table->id();
                $table->string('product_code', 16);
                $table->string('platform', 16);
                $table->string('channel', 16)->default('stable');
                $table->string('version', 20);
                $table->unsignedInteger('build');
                $table->unsignedInteger('min_build')->default(0);
                $table->string('file')->nullable();
                $table->string('url', 500)->nullable();
                $table->char('sha256', 64)->nullable();
                $table->unsignedBigInteger('size')->nullable();
                $table->json('notes')->nullable();
                $table->string('status', 16)->default('draft');
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->unsignedBigInteger('downloads')->default(0);
                $table->timestamps();
                $table->unique(['product_code', 'platform', 'channel', 'build']);
                $table->index(['product_code', 'status']);
            });
        }
        if (! Schema::hasTable('tool_audits')) {
            Schema::create('tool_audits', function (Blueprint $table) {
                $table->id();
                $table->string('product_code', 16);
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('action', 60);
                $table->string('subject', 120)->nullable();
                $table->string('reason', 500);
                $table->json('details')->nullable();
                $table->string('result', 20)->default('ok');
                $table->timestamp('created_at')->nullable();
                $table->index(['product_code', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        // Published files and the audit log are records, so they stay.
    }
};
