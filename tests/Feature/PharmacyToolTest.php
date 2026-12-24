<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Software\Pages\EditProject;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Support\Menu;
use App\Support\ProductMenu;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Pharmacy Counter: its product page, packages and demo shop. */
class PharmacyToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-pharmacy';

    public function test_product_is_hidden_until_it_is_switched_on_and_then_shows_real_screens_and_the_demo_shop(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertSame([false, 'pharmacy-software'], [$product->is_active, $product->slug]);
        $this->get('/pharmacy-software')->assertNotFound();

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $paid = $product->activePlans()->where('is_trial', false)->get();
        $this->assertSame([[1, 6, 12], 9], [$paid->pluck('license_months')->unique()->sort()->values()->all(), $paid->count()]);
        $this->assertSame(['chain', 'pro', 'starter'], $paid->pluck('license_plan')->unique()->sort()->values()->all());
        $this->assertSame('pro', $product->activePlans()->where('is_trial', true)->sole()->license_plan);
        $this->assertContains('/pharmacy-software', array_column(ProductMenu::rows('products'), 'url'));

        $page = $this->get('/pharmacy-software?lang=bn')->assertOk()->assertSee('ফার্মেসি কাউন্টার')->assertSee('https://geckox.net/pharmacy/demo', false)->assertSee('/tools/'.self::TOOL.'/start', false)
            ->assertSee('১ শাখা, ৪ কাউন্টার, ১৫ কর্মী')->assertSee('ইন্টারনেট চলে গেলে কী হবে?')
            ->assertSee('কোন পাতা কাটবেন, চোখের সামনে')->assertSee('এই প্যাকেজ নিন')->assertDontSee('কেন্দ্রীয় তালিকা');
        foreach ($paid as $plan) {
            $page->assertSee(route('checkout.show', $plan), false);
        }
        foreach (['cover', 'strips', 'expiry-near', 'registers-near', 'phones', 'counter', 'expiry', 'profit', 'today', 'prescriptions', 'inspection', 'reports', 'shelf-map'] as $picture) {
            $page->assertSee('/images/tools/'.self::TOOL."/$picture.jpg", false);
            $this->assertFileExists(public_path('images/tools/'.self::TOOL."/$picture.jpg"));
        }
        $this->assertFileExists(public_path('images/tools/'.self::TOOL.'.svg'));
        $this->get('/pharmacy-software?lang=en')->assertOk()->assertSee('1 branch, 4 counters, 15 staff')->assertSee('Central buying and branches side by side');
    }

    public function test_law_and_safety_are_in_every_package(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        foreach (Plan::where('product_id', $product->id)->get() as $plan) {
            $rules = collect($plan->features)->first(fn ($line) => str_contains($line['text']['en'], 'registers'));
            $this->assertTrue($rules['included'] ?? false, $plan->license_plan);
        }
    }

    public function test_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $migration = require database_path('migrations/2026_12_24_300000_pharmacy_tool_product.php');
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'pro')->update(['price_bdt' => 777]);
        $migration->up();
        $this->assertSame([10, 4], [Plan::where('product_id', $product->id)->count(), Plan::where('product_id', $product->id)->where('price_bdt', 777)->count()]);
        $this->assertSame('Mine', $product->fresh()->tagline['en']);
    }

    public function test_sales_page_replaces_only_what_nobody_changed(): void
    {
        $sales = require database_path('migrations/2026_12_25_100000_pharmacy_sales_page.php');
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার'], 'landing' => [], 'cover' => 'products/mine.jpg'])->saveQuietly();
        $sales->up();
        $product->refresh();
        $this->assertSame(['Mine', [], 'products/mine.jpg', false], [$product->tagline['en'], $product->landing, $product->cover, $product->is_active]);
    }

    public function test_the_product_form_opens_and_saves_with_every_picture_and_section_in_place(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $pictures = fn (array $landing): array => collect($landing)->flatMap(fn ($block) => [$block['data']['image'] ?? null, ...array_column($block['data']['images'] ?? [], 'image')])->filter()->values()->all();
        $before = $product->landing;
        $this->assertCount(12, $pictures($before));

        foreach ([EditProduct::class, EditProject::class] as $form) {
            Livewire::test($form, ['record' => $product->getRouteKey()])->assertOk()->call('save')->assertHasNoFormErrors();
        }

        $product->refresh();
        $this->assertSame($pictures($before), $pictures($product->landing));
        $this->assertSame(array_column($before, 'type'), array_column($product->landing, 'type'));
        $this->assertSame(['/images/tools/geckox-pharmacy/cover.jpg', '/images/tools/geckox-pharmacy.svg'], [$product->cover, $product->logo]);
    }

    public function test_no_message_of_a_pharmacy_may_leave_through_this_website(): void
    {
        $this->assertEmpty(config('tools.'.self::TOOL.'.messages'));
    }
}
