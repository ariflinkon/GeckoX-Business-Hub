<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Orders can be deleted from the admin (fake orders). Deleted ones go to a "Deleted" tab first and can be restored. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->softDeletes();
            $t->string('delete_reason', 250)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropSoftDeletes();
            $t->dropColumn('delete_reason');
        });
    }
};
