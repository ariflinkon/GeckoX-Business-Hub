<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('slug')->unique();
            $table->string('layout', 20)->default('default'); // default | landing | blank
            $table->json('blocks')->nullable();
            $table->json('seo')->nullable();
            $table->boolean('is_home')->default(false);
            $table->string('status', 20)->default('published');
            $table->text('custom_css')->nullable();
            $table->text('custom_head')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('location', 30)->index(); // header | footer_studio | footer_technology | footer_company | footer_legal
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->json('label');
            $table->json('description')->nullable();
            $table->string('url');
            $table->boolean('new_tab')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('division', 20)->index(); // studio | technology
            $table->json('title');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->json('excerpt')->nullable();
            $table->json('body')->nullable();
            $table->string('image')->nullable();
            $table->json('features')->nullable();
            $table->json('deliverables')->nullable();
            $table->json('faqs')->nullable();
            $table->decimal('starting_price', 12, 2)->nullable();
            $table->json('price_note')->nullable();
            $table->json('seo')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('division', 20)->default('technology')->index();
            $table->string('type', 20)->default('saas'); // saas | package
            $table->json('name');
            $table->string('slug')->unique();
            $table->json('tagline')->nullable();
            $table->json('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('cover')->nullable();
            $table->json('features')->nullable();
            $table->json('faqs')->nullable();
            $table->string('demo_url')->nullable();
            $table->string('docs_url')->nullable();
            $table->string('license_product_code')->nullable();
            $table->json('seo')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->json('summary')->nullable();
            $table->decimal('price_bdt', 12, 2)->default(0);
            $table->decimal('compare_price_bdt', 12, 2)->nullable();
            $table->decimal('price_usd', 12, 2)->nullable();
            $table->string('billing_period', 20)->default('monthly'); // monthly | quarterly | half_yearly | yearly | lifetime | one_time
            $table->unsignedInteger('duration_days')->nullable();
            $table->json('features')->nullable();
            $table->json('cta_label')->nullable();
            $table->string('license_plan_code')->nullable();
            $table->unsignedInteger('max_activations')->nullable();
            $table->boolean('requires_license')->default(true);
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->string('customer_name');
            $table->string('email')->index();
            $table->string('phone', 30)->nullable();
            $table->string('company')->nullable();
            $table->string('domain')->nullable();
            $table->string('country', 2)->nullable();
            $table->string('locale', 5)->default('en');
            $table->string('currency', 3)->default('BDT');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 20)->nullable(); // eps | manual | free
            $table->string('payment_status', 20)->default('pending')->index(); // pending | paid | failed | cancelled | refunded
            $table->string('status', 20)->default('pending')->index(); // pending | processing | completed | cancelled
            $table->string('merchant_txn_id')->nullable()->unique();
            $table->string('gateway_txn_id')->nullable();
            $table->string('manual_method')->nullable();
            $table->string('manual_sender')->nullable();
            $table->string('manual_trx')->nullable();
            $table->json('payment_payload')->nullable();
            $table->boolean('is_renewal')->default(false);
            $table->string('license_key')->nullable();
            $table->string('license_ref')->nullable();
            $table->string('license_status', 30)->nullable();
            $table->timestamp('license_expires_at')->nullable();
            $table->json('license_payload')->nullable();
            $table->text('license_error')->nullable();
            $table->json('utm')->nullable();
            $table->text('notes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('post');
            $table->json('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('title');
            $table->string('slug')->unique();
            $table->json('excerpt')->nullable();
            $table->json('body')->nullable();
            $table->string('cover')->nullable();
            $table->json('tags')->nullable();
            $table->json('seo')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('division', 20)->index();
            $table->json('title');
            $table->string('slug')->unique();
            $table->string('client')->nullable();
            $table->json('industry')->nullable();
            $table->json('summary')->nullable();
            $table->json('body')->nullable();
            $table->string('cover')->nullable();
            $table->json('gallery')->nullable();
            $table->json('results')->nullable();
            $table->json('tags')->nullable();
            $table->string('url')->nullable();
            $table->json('seo')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('division', 20)->nullable();
            $table->string('name');
            $table->json('role')->nullable();
            $table->string('company')->nullable();
            $table->string('avatar')->nullable();
            $table->json('quote');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->string('url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->json('role')->nullable();
            $table->json('bio')->nullable();
            $table->string('photo')->nullable();
            $table->json('socials')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('group', 30)->default('general')->index();
            $table->json('question');
            $table->json('answer');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('career_openings', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('slug')->unique();
            $table->string('department')->nullable();
            $table->string('location')->nullable();
            $table->string('employment_type', 30)->default('full_time');
            $table->json('summary')->nullable();
            $table->json('description')->nullable();
            $table->date('deadline')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_opening_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('portfolio_url')->nullable();
            $table->string('cv')->nullable();
            $table->text('cover_letter')->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('platform', 20)->default('meta'); // meta | google | tiktok | other
            $table->string('utm_campaign')->nullable()->index();
            $table->foreignId('page_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('budget', 12, 2)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('company')->nullable();
            $table->string('division', 20)->nullable();
            $table->string('service_interest')->nullable();
            $table->string('budget')->nullable();
            $table->text('message')->nullable();
            $table->string('source')->default('contact');
            $table->string('page_url')->nullable();
            $table->json('utm')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->text('notes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('locale', 5)->nullable();
            $table->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 5)->default('en');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();
            $table->string('to_url');
            $table->unsignedSmallInteger('code')->default(301);
            $table->unsignedInteger('hits')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['redirects', 'subscribers', 'leads', 'campaigns', 'job_applications', 'career_openings', 'faqs',
            'team_members', 'clients', 'testimonials', 'projects', 'posts', 'categories', 'orders', 'plans',
            'products', 'services', 'menu_items', 'pages', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
