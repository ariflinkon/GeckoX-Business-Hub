<?php

use App\Support\MegaMenuDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Header mega menu: each sub-item gets an icon, a category (column) and an optional badge such as "New". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('icon', 60)->nullable()->after('description');
            $table->json('group')->nullable()->after('icon');
            $table->json('badge')->nullable()->after('group');
        });
        MegaMenuDefaults::apply();
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn(['icon', 'group', 'badge']));
    }
};
