<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\Settings;
use App\Filament\Resources\Software\Pages\SourcedLists;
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

/** KrishiGhor: its product page and packages, its settings and its lists. */
class AgriToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-agri';

    private function product(): Product
    {
        return Product::where('license_product_code', self::TOOL)->sole();
    }

    private function admin(): void
    {
        config(['tools.'.self::TOOL.'.secret' => 'agri-secret']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $line = fn (int $used, ?int $limit) => ['used' => $used, 'limit' => $limit, 'warn' => false, 'full' => false];
        $one = ['id' => 5, 'name' => 'Demo shop', 'owner' => ['name' => 'Owner', 'geckox_id' => 0], 'state' => 'active', 'suspended_reason' => null, 'delete_requested_at' => null, 'plan_name' => 'Both', 'license' => null, 'ends_at' => null,
            'usage' => ['branches' => $line(1, 3), 'users' => $line(4, 15), 'devices' => $line(7, 15), 'storage_mb' => $line(3, 10240)], 'last_active_at' => null, 'support_until' => null];
        $lists = ['kinds' => ['gov_price' => ['name' => 'Government prices', 'columns' => ['gov', 'farmer_taka'], 'must' => ['gov', 'farmer_taka'], 'fields' => [], 'help' => 'Taka for one kilogram.', 'expert' => false]], 'animals' => [], 'districts' => [], 'what' => [],
            'items' => [['id' => 3, 'kind' => 'gov_price', 'code' => 'main', 'name' => 'Prices of September', 'source' => 'Circular 12', 'version' => 1, 'approved_by' => null, 'withdrawn' => false, 'starts_on' => '2026-09-14', 'approved_at' => null, 'lines' => 4, 'batches' => 0, 'about' => []]]];
        Http::fake(function (Request $r) use ($one, $lists) {
            $path = parse_url($r->url(), PHP_URL_PATH);

            return Http::response(['ok' => true] + match (true) {
                str_ends_with($path, 'customers') => ['items' => [$one], 'total' => 1],
                str_contains($path, 'admin/lists') => $lists,
                str_contains($path, 'settings') => ['providers' => [], 'settings' => ['support_whatsapp' => null, 'kinds_off' => 'whole', 'features_off' => "ocr\nlink", 'dose_note' => 'x']],
                str_ends_with($path, 'overview') => ['states' => ['active' => 1], 'facts' => [['Shops', '1', null, null]], 'daily' => ['columns' => ['Day', 'New shops', 'Entries'], 'rows' => [['2026-12-24', 1, 9]]], 'missing' => [], 'alarms' => []],
                default => [],
            });
        });
    }

    public function test_it_is_hidden_at_first_and_sells_in_both_languages_when_it_is_open(): void
    {
        $product = $this->product();
        $this->assertSame([false, 'fertilizer-seed-pesticide-software', 'cloud', 'agriculture'], [$product->is_active, $product->slug, $product->category->slug, $product->niche->slug]);
        $this->get('/fertilizer-seed-pesticide-software')->assertNotFound();
        $prices = Plan::where('product_id', $product->id)->where('is_trial', false)->orderBy('license_months')->get()->groupBy('license_plan')->map(fn ($plans) => $plans->map(fn (Plan $p) => (int) $p->price_bdt)->all())->sortKeys()->all();
        $this->assertSame(['both' => [699, 3890, 6990], 'mobile' => [299, 1690, 2990], 'web' => [499, 2790, 4990]], $prices);
        $this->assertSame('both', $product->plans()->where('is_trial', true)->sole()->license_plan);

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $this->assertContains('/fertilizer-seed-pesticide-software', array_column(ProductMenu::rows('products'), 'url'));
        preg_match_all('#/images/tools/[\w/-]+\.(?:jpg|svg)#', stripslashes(json_encode([$product->landing, $product->cover, $product->logo])), $pictures);
        $this->assertCount(5, $pictures[0]);
        foreach ($pictures[0] as $picture) {
            $this->assertFileExists(public_path($picture));
        }
        $trial = route('checkout.show', $product->activePlans()->where('is_trial', true)->sole());
        $this->get('/fertilizer-seed-pesticide-software?lang=bn')->assertOk()->assertSee('কৃষিঘর')->assertSee('চোখে দেখা বস্তার সারি')->assertSee($trial, false)->assertDontSee('#trial', false);
        $this->get('/fertilizer-seed-pesticide-software?lang=en')->assertOk()->assertSee('KrishiGhor')->assertSee('Sacks you can see');
    }

    public function test_the_admin_switches_kinds_and_features_and_writes_lists(): void
    {
        $this->admin();
        $id = $this->product()->id;
        Livewire::test(Settings::class, ['record' => $id])->assertOk()->assertSee('Kinds of business')->assertDontSee('Test the connection')->assertSet('data.kinds_on', ['dealer', 'retailer', 'seed', 'pest', 'all'])
            ->set('data.kinds_on', ['dealer', 'all'])->set('data.features_on', ['voice', 'board'])->callAction('save', ['reason' => 'New rule'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings.kinds_off') === "retailer\nseed\npest\nwhole" && str_contains(data_get($r->data(), 'settings.features_off'), 'crop_pay'));
        Livewire::test(SourcedLists::class, ['record' => $id])->assertOk()->assertSee('Prices of September')->assertDontSee('Farmers see')
            ->callAction('approve', ['by' => 'Agriculture officer', 'reason' => 'Compared'], ['id' => 3, 'name' => 'Prices of September'])->assertHasNoErrors()->assertSee('Prices of September');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'lists/approve') && data_get($r->data(), 'by') === 'Agriculture officer');
        Livewire::test(Customers::class, ['record' => $id])->assertOk()->assertSee('Demo shop')->assertSee('7 / 15');
        $menu = collect(SoftwareResource::getRecordSubNavigation(Livewire::test(Overview::class, ['record' => $id])->assertOk()->instance()))->map(fn (NavigationItem $i) => $i->getLabel());
        $this->assertSame([], array_diff(['Prices', 'Lists', 'Customers', 'Settings'], $menu->all()));
    }

    public function test_the_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $product = $this->product();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'both')->where('license_months', 1)->update(['price_bdt' => 777]);
        (require database_path('migrations/2027_01_05_100000_agri_tool_product.php'))->up();
        $this->assertSame([10, 1, 'Mine'], [$product->plans()->count(), $product->plans()->where('price_bdt', 777)->count(), $product->fresh()->tagline['en']]);
    }
}
