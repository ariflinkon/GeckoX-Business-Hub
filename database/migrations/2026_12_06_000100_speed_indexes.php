<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Indexes for the admin dashboard, reports and the default newest-first lists. */
return new class extends Migration
{
    protected array $indexes = [
        'orders' => [['payment_status', 'paid_at'], ['created_at']],
        'leads' => [['created_at']],
        'contacts' => [['created_at']],
        'checkout_carts' => [['created_at']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $sets) {
            foreach ($sets as $cols) {
                $name = $table.'_'.implode('_', $cols).'_speed_index';
                if (Schema::hasTable($table) && ! Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($cols, $name));
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $sets) {
            foreach ($sets as $cols) {
                $name = $table.'_'.implode('_', $cols).'_speed_index';
                if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
    }
};
