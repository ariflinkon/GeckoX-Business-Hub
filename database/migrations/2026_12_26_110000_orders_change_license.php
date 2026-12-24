<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The licence whose package an order makes bigger, without adding time. One new, empty column. */
return new class extends Migration
{
    public function up(): void
    {
        // Safe to run again: the column is added once.
        if (! Schema::hasColumn('orders', 'change_license_id')) {
            Schema::table('orders', fn (Blueprint $t) => $t->string('change_license_id', 40)->nullable()->after('upgrade_license_id'));
        }
    }

    /** The column stays: it is empty for every order the older code makes. */
    public function down(): void {}
};
