<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\Settings;
use App\Filament\Resources\Software\SoftwareResource;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Support\Menu;
use App\Support\ProductMenu;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Restaurant & Fast Food: its product page and packages, its settings and customers. */
class RestoToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-resto';

    private function product(): Product
    {
        return Product::where('license_product_code', self::TOOL)->sole();
    }

    private function admin(): void
    {
        config(['tools.'.self::TOOL.'.secret' => 'resto-secret']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $line = fn (int $used, ?int $limit) => ['used' => $used, 'limit' => $limit, 'warn' => false, 'full' => false];
        $one = ['id' => 5, 'name' => 'Demo restaurant', 'owner' => ['name' => 'Owner', 'geckox_id' => 0], 'state' => 'active', 'suspended_reason' => null, 'delete_requested_at' => null, 'plan_name' => 'Both', 'license' => null, 'ends_at' => null,
            'usage' => ['branches' => $line(1, 3), 'users' => $line(4, 15), 'devices' => $line(7, 15), 'storage_mb' => $line(3, 10240)], 'last_active_at' => null, 'support_until' => null];
        Http::fake(function (Request $r) use ($one) {
            $path = parse_url($r->url(), PHP_URL_PATH);

            return Http::response(['ok' => true] + match (true) {
                str_ends_with($path, 'customers') => ['items' => [$one], 'total' => 1],
                str_contains($path, 'settings') => ['providers' => [], 'settings' => ['support_whatsapp' => null, 'vat_restaurant' => 5, 'vat_catering' => 15, 'referral_percent' => 10, 'warn_days' => 7, 'help_video' => null]],
                str_ends_with($path, 'overview') => ['states' => ['active' => 1], 'facts' => [['Shops', '1', null, null]], 'daily' => ['columns' => ['Day', 'New shops', 'Entries'], 'rows' => [['2026-12-24', 1, 9]]], 'missing' => [], 'alarms' => []],
                default => [],
            });
        });
    }

    public function test_it_is_hidden_at_first_and_sells_in_both_languages_when_it_is_open(): void
    {
        $product = $this->product();
        $this->assertSame([false, 'restaurant-software', 'cloud', 'restaurants'], [$product->is_active, $product->slug, $product->category->slug, $product->niche->slug]);
        $this->get('/restaurant-software')->assertNotFound();
        $prices = Plan::where('product_id', $product->id)->where('is_trial', false)->orderBy('license_months')->get()->groupBy('license_plan')->map(fn ($plans) => $plans->map(fn (Plan $p) => (int) $p->price_bdt)->all())->sortKeys()->all();
        $this->assertSame(['both' => [699, 3790, 6990], 'mobile' => [399, 2190, 3990], 'web' => [499, 2690, 4990]], $prices);
        $this->assertSame('both', $product->plans()->where('is_trial', true)->sole()->license_plan);

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $this->assertContains('/restaurant-software', array_column(ProductMenu::rows('products'), 'url'));
        preg_match_all('#/images/tools/[\w/-]+\.(?:jpg|svg)#', stripslashes(json_encode([$product->landing, $product->cover, $product->logo])), $pictures);
        $this->assertCount(5, $pictures[0]);
        foreach ($pictures[0] as $picture) {
            $this->assertFileExists(public_path($picture));
        }
        $trial = route('checkout.show', $product->activePlans()->where('is_trial', true)->sole());
        $this->get('/restaurant-software?lang=bn')->assertOk()->assertSee('রেস্টুরেন্ট ও ফাস্টফুড')->assertSee('আগামীকালের বাজারের তালিকা')->assertSee($trial, false)->assertDontSee('#trial', false)->assertDontSee('লাইসেন্স কী');
        $this->get('/restaurant-software?lang=en')->assertOk()->assertSee('Fast Food')->assertSee('What a plate really costs');
    }

    public function test_the_settings_are_kept_by_the_tool(): void
    {
        $this->admin();
        $id = $this->product()->id;
        Livewire::test(Settings::class, ['record' => $id])->assertOk()->assertSee('VAT to begin with')->assertDontSee('Test the connection')
            ->set('data.vat_restaurant', 80)->callAction('save', ['reason' => 'New rule'])->assertHasFormErrors(['vat_restaurant']);
        Livewire::test(Settings::class, ['record' => $id])->set('data.vat_restaurant', 7.5)->callAction('save', ['reason' => 'New rule'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings.vat_restaurant') === 7.5 && data_get($r->data(), 'settings.referral_percent') === 10);
    }

    public function test_the_customers_and_the_pages_of_the_admin(): void
    {
        $this->admin();
        $id = $this->product()->id;
        Livewire::test(Customers::class, ['record' => $id])->assertOk()->assertSee('Demo restaurant')->assertSee('7 / 15');
        $menu = collect(SoftwareResource::getRecordSubNavigation(Livewire::test(Overview::class, ['record' => $id])->assertOk()->instance()))->map(fn (NavigationItem $i) => $i->getLabel());
        $this->assertSame([], array_diff(['Prices', 'Customers', 'Settings', 'Branding'], $menu->all()));
    }

    public function test_the_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $product = $this->product();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'both')->where('license_months', 1)->update(['price_bdt' => 777]);
        (require database_path('migrations/2026_12_30_100000_resto_tool_product.php'))->up();
        $this->assertSame([10, 1, 'Mine'], [$product->plans()->count(), $product->plans()->where('price_bdt', 777)->count(), $product->fresh()->tagline['en']]);
    }
}
