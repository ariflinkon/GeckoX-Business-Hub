<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->string('token', 40)->unique();                  // the customer's link
            $t->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->string('customer_name');
            $t->string('email')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('company')->nullable();
            $t->text('address')->nullable();
            $t->string('locale', 5)->default('bn');
            $t->string('currency', 3)->default('BDT');
            $t->json('items');                                   // [{description, details, qty, price}]
            $t->decimal('subtotal', 12, 2)->default(0);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('tax_percent', 5, 2)->default(0);
            $t->decimal('tax', 12, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
            $t->unsignedTinyInteger('deposit_percent')->nullable(); // pay this share first, the rest later
            $t->date('valid_until')->nullable();
            $t->text('intro')->nullable();
            $t->text('terms')->nullable();
            $t->string('status', 20)->default('draft')->index(); // draft | sent | viewed | accepted | declined | expired
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('viewed_at')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('declined_at')->nullable();
            $t->string('decline_reason')->nullable();
            $t->timestamps();
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('quote_id')->nullable()->after('plan_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropConstrainedForeignId('quote_id'));
        Schema::dropIfExists('quotes');
    }
};
