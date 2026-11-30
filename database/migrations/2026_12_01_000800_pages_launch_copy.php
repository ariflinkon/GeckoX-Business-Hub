<?php

use Database\Seeders\PageSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Final launch copy and layout for the main pages (ajl, 2026-11-30). Writes only these pages,
 * once; legal pages, landing pages and later admin edits are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new PageSeeder)->only(['studio', 'technology', 'pricing', 'about', 'contact', 'faq', 'studio/pricing', 'technology/pricing'])->run();
    }
};
