<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\SoftwareResource;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Support\Menu;
use App\Support\ProductMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Construction Estimate Pack: its product in the Tools menu. The bridge itself is tested with the other tools. */
class EstimateToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-estimate';

    public function test_product_is_hidden_until_it_is_switched_on_and_then_stands_under_tools(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertSame([false, 'construction-estimate'], [$product->is_active, $product->slug]);
        $this->assertSame('tools', ProductCategory::find($product->product_category_id)->slug);
        $this->get('/construction-estimate')->assertNotFound();

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $this->assertSame(9, $product->activePlans()->where('is_trial', false)->count());
        $this->assertSame('pro', $product->activePlans()->where('is_trial', true)->sole()->license_plan);
        $this->assertContains('/construction-estimate', array_column(ProductMenu::rows('tools'), 'url'));
        $this->assertNotContains('/construction-estimate', array_column(ProductMenu::rows('products'), 'url'));
        $this->get('/tools?lang=bn')->assertOk()->assertSee('কনস্ট্রাকশন এস্টিমেট ও BOQ প্রো');
        $this->get('/construction-estimate?lang=bn')->assertOk()->assertSee('ফ্রি ক্যালকুলেটর চালান')->assertSee('/estimate/quick', false)->assertSee('/tools/'.self::TOOL.'/start', false);
        $this->get('/construction-estimate?lang=en')->assertOk()->assertSee('Open the app')->assertSee('30 saved estimates')->assertDontSee('tools.geckox');
    }

    public function test_migration_fills_an_empty_shell_and_never_overwrites(): void
    {
        $migration = require database_path('migrations/2026_12_23_300000_estimate_tool_product.php');
        $old = Product::where('license_product_code', self::TOOL)->sole();
        Plan::where('product_id', $old->id)->delete();
        $old->delete();
        // What the hourly catalogue sync makes of a new panel product.
        $shell = Product::create(['division' => 'technology', 'type' => 'saas', 'source' => 'license', 'name' => ['en' => 'Construction Estimate Pack', 'bn' => 'Construction Estimate Pack'], 'slug' => 'construction-estimate-pack',
            'license_product_code' => self::TOOL, 'product_category_id' => ProductCategory::where('slug', 'cloud')->sole()->id, 'is_active' => false, 'sort' => 100, 'license_kind' => 'subscription', 'hosting' => 'cloud']);

        $migration->up();
        $migration->up();
        $shell->refresh();
        $this->assertSame(['construction-estimate', 'কনস্ট্রাকশন এস্টিমেট প্যাক', false], [$shell->slug, $shell->tr('name', 'bn'), $shell->is_active]);
        $this->assertSame('tools', ProductCategory::find($shell->product_category_id)->slug);
        $this->assertSame(10, Plan::where('product_id', $shell->id)->count());

        $shell->forceFill(['name' => ['en' => 'My name', 'bn' => 'আমার নাম']])->saveQuietly();
        Plan::where('product_id', $shell->id)->where('license_plan', 'pro')->update(['price_bdt' => 777]);
        $migration->up();
        $this->assertSame('My name', $shell->refresh()->tr('name', 'en'));
        $this->assertSame(4, Plan::where('product_id', $shell->id)->where('price_bdt', 777)->count());
    }

    public function test_every_tool_with_a_secret_has_its_settings_listed(): void
    {
        $example = (string) file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString('ESTIMATE_TOOL_SECRET=', $example);
        $this->assertSame(['prices_page' => 'admin/rates', 'video' => 'videos/estimate-guide', 'admin' => ['branding'], 'push' => true, 'visitor_locale' => true, 'paid_ends_trial' => true], array_diff_key(config('tools.'.self::TOOL), ['url' => 1, 'secret' => 1, 'face' => 1, 'branding_page' => 1]));
    }

    /** On the product page, and for a customer on the licence and on the paid order. */
    public function test_the_guide_video_is_shown_to_visitors_and_customers(): void
    {
        $video = 'videos/estimate-guide.mp4';
        $this->assertFileExists(public_path($video));
        $this->assertFileExists(public_path('videos/estimate-guide.jpg'));
        config(['tools.'.self::TOOL.'.secret' => str_repeat('s', 40)]);
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $product->forceFill(['is_active' => true])->saveQuietly();
        $this->get('/construction-estimate')->assertOk()->assertSee($video, false);

        $user = User::factory()->create();
        $license = License::create(['user_id' => $user->id, 'license_id' => 'LIC-VIDEO', 'product_code' => self::TOOL, 'type' => 'trial', 'status' => 'active', 'expires_at' => now()->addWeek(), 'synced_at' => now()]);
        $this->actingAs($user)->get(route('portal.license', $license->license_id))->assertOk()->assertSee($video, false);
        $license->update(['product_code' => 'geckox-sitelog']);
        $this->get(route('portal.license', $license->license_id))->assertOk()->assertDontSee('<video', false);

        $plan = $product->activePlans()->where('is_trial', false)->firstOrFail();
        $order = Order::create(['number' => 'GX-VIDEO', 'user_id' => $user->id, 'plan_id' => $plan->id, 'item_name' => 'x', 'amount' => $plan->price_bdt, 'currency' => 'BDT', 'customer_name' => 'A', 'email' => $user->email, 'phone' => '01700000000', 'payment_status' => 'paid', 'license_ref' => 'LIC-VIDEO']);
        $this->view('site.order', ['order' => $order])->assertSee($video, false);
    }

    /** The page in the admin panel that leads to both kinds of prices. */
    public function test_administrator_finds_package_and_market_prices(): void
    {
        config(['tools.'.self::TOOL.'.secret' => str_repeat('s', 40)]);
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(SoftwareResource::getUrl('settings', ['record' => $product]))->assertOk()
            ->assertSee(SoftwareResource::getUrl('edit', ['record' => $product]), false)->assertSee('/estimate/admin/rates', false);
    }
}
