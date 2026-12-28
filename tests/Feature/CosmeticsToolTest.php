<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\CosmeticsList;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** SajGhor: its product page and packages, its settings and its ready list. */
class CosmeticsToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-cosmetics';

    /** @var array<string, mixed> */
    private array $item = ['key' => 'product:makeup:matte-lipstick', 'type' => 'product', 'brand' => null, 'grp' => 'makeup', 'name_bn' => 'ম্যাট লিপস্টিক', 'name_en' => 'Matte lipstick', 'aka' => null, 'sizes' => null, 'unit' => null,
        'level' => null, 'agency' => null, 'on' => null, 'lots' => null, 'link' => null, 'popular' => 1, 'hidden' => 0, 'sort' => 5];

    private function product(): Product
    {
        return Product::where('license_product_code', self::TOOL)->sole();
    }

    private function admin(): void
    {
        config(['tools.'.self::TOOL.'.secret' => 'cosmetics-secret']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $line = fn (int $used, ?int $limit) => ['used' => $used, 'limit' => $limit, 'warn' => false, 'full' => false];
        $one = ['id' => 5, 'name' => 'Demo shop', 'owner' => ['name' => 'Owner', 'geckox_id' => 0], 'state' => 'active', 'suspended_reason' => null, 'delete_requested_at' => null, 'plan_name' => 'Both', 'license' => null, 'ends_at' => null,
            'usage' => ['branches' => $line(1, 3), 'users' => $line(4, 15), 'devices' => $line(7, 15), 'storage_mb' => $line(3, 10240)], 'last_active_at' => null, 'support_until' => null];
        Http::fake(function (Request $r) use ($one) {
            $path = parse_url($r->url(), PHP_URL_PATH);

            return Http::response(['ok' => true] + match (true) {
                str_ends_with($path, 'customers') => ['items' => [$one], 'total' => 1],
                str_ends_with($path, 'catalog/export') => ['name' => 'cosmetics-list.csv', 'csv' => 'key,type'],
                str_ends_with($path, 'admin/catalog') => ['total' => 1, 'groups' => [], 'items' => [$this->item + ['edited' => false, 'merged_into' => null], ['key' => 'product:makeup:liquid-lipstick', 'name_en' => 'Liquid lipstick'] + $this->item + ['edited' => false, 'merged_into' => null]],
                    'proposals' => [['id' => 3, 'type' => 'product', 'brand' => null, 'grp' => 'skin', 'name_bn' => 'অন্য ক্রিম', 'name_en' => 'Odd cream', 'times' => 2]]],
                str_contains($path, 'settings') => ['providers' => [], 'settings' => ['support_whatsapp' => null, 'kinds_off' => 'import', 'vat_rates' => "0\n5\n15", 'vat_title' => 'চালান', 'has_drive_secret' => false]],
                str_ends_with($path, 'overview') => ['states' => ['active' => 1], 'facts' => [['Shops', '1', null, null]], 'daily' => ['columns' => ['Day', 'New shops', 'Entries'], 'rows' => [['2026-12-24', 1, 9]]], 'missing' => [], 'alarms' => []],
                default => [],
            });
        });
    }

    public function test_it_is_hidden_at_first_and_sells_in_both_languages_when_it_is_open(): void
    {
        $product = $this->product();
        $this->assertSame([false, 'cosmetics-shop-software', 'cloud', 'cosmetics'], [$product->is_active, $product->slug, $product->category->slug, $product->niche->slug]);
        $this->get('/cosmetics-shop-software')->assertNotFound();
        $prices = Plan::where('product_id', $product->id)->where('is_trial', false)->orderBy('license_months')->get()->groupBy('license_plan')->map(fn ($plans) => $plans->map(fn (Plan $p) => (int) $p->price_bdt)->all())->sortKeys()->all();
        $this->assertSame(['both' => [699, 3890, 6990], 'mobile' => [299, 1690, 2990], 'web' => [499, 2790, 4990]], $prices);
        $this->assertSame('both', $product->plans()->where('is_trial', true)->sole()->license_plan);

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $this->assertContains('/cosmetics-shop-software', array_column(ProductMenu::rows('products'), 'url'));
        preg_match_all('#/images/tools/[\w/-]+\.(?:jpg|svg)#', stripslashes(json_encode([$product->landing, $product->cover, $product->logo])), $pictures);
        $this->assertCount(5, $pictures[0]);
        foreach ($pictures[0] as $picture) {
            $this->assertFileExists(public_path($picture));
        }
        $trial = route('checkout.show', $product->activePlans()->where('is_trial', true)->sole());
        $this->get('/cosmetics-shop-software?lang=bn')->assertOk()->assertSee('সাজঘর')->assertSee('মেয়াদের তাক')->assertSee($trial, false)->assertDontSee('#trial', false);
        $this->get('/cosmetics-shop-software?lang=en')->assertOk()->assertSee('SajGhor')->assertSee('A palette instead of a list');
    }

    public function test_the_settings_turn_kinds_off_and_never_keep_a_key_here(): void
    {
        $this->admin();
        $id = $this->product()->id;
        Livewire::test(Settings::class, ['record' => $id])->assertOk()->assertSee('Kinds of business')->assertDontSee('Test the connection')->assertSet('data.kinds_on', ['retail', 'wholesale', 'online'])
            ->set('data.kinds_on', ['retail', 'online'])->set('data.vat_rates', "0\n5")->set('data.drive_secret', 'very-secret-key')->callAction('save', ['reason' => 'New rule'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings.kinds_off') === "wholesale\nimport" && data_get($r->data(), 'settings.drive_secret') === 'very-secret-key');
        $this->assertStringNotContainsString('very-secret-key', DB::table('tool_audits')->get()->toJson());
    }

    public function test_the_ready_list_can_be_changed_merged_and_brought_in(): void
    {
        $this->admin();
        $id = $this->product()->id;
        Livewire::test(CosmeticsList::class, ['record' => $id])->assertOk()->assertSee('ম্যাট লিপস্টিক')->assertSee('No price, no barcode')->assertSee('Odd cream')->assertDontSee('Demo shop')
            ->callAction('write', ['sizes' => '4 g', 'reason' => 'It was missing'], ['item' => $this->item])->assertHasNoErrors()
            ->callAction('merge', ['into' => 'product:makeup:liquid-lipstick', 'reason' => 'The same thing'], ['key' => $this->item['key'], 'name' => 'Matte lipstick'])->assertHasNoErrors()
            ->callAction('accept', ['reason' => 'Sold everywhere'], ['id' => 3, 'name_bn' => 'অন্য ক্রিম', 'name_en' => 'Odd cream', 'grp' => 'skin'])->assertHasNoErrors()
            ->callAction('import', ['file' => UploadedFile::fake()->createWithContent('list.csv', "type,brand,name_bn,name_en\n"), 'reason' => 'New products'])->assertHasNoErrors()
            ->callAction('export')->assertFileDownloaded('cosmetics-list.csv');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'catalog/save') && data_get($r->data(), 'key') === $this->item['key'] && data_get($r->data(), 'sizes') === '4 g');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'catalog/merge') && data_get($r->data(), 'into') === 'product:makeup:liquid-lipstick');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'catalog/decide') && data_get($r->data(), 'yes') === true && data_get($r->data(), 'id') === 3);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'catalog/import') && str_starts_with(data_get($r->data(), 'csv'), 'type,brand'));
        // A warning without its notice is not taken.
        Livewire::test(CosmeticsList::class, ['record' => $id, 'type' => 'warn'])->callAction('write', ['type' => 'warn', 'level' => 'banned', 'name_bn' => 'ক', 'name_en' => 'K cream', 'reason' => 'A new notice'])->assertHasActionErrors(['agency', 'on', 'link']);
        Livewire::test(Customers::class, ['record' => $id])->assertOk()->assertSee('Demo shop')->assertSee('7 / 15');
        $menu = collect(SoftwareResource::getRecordSubNavigation(Livewire::test(Overview::class, ['record' => $id])->assertOk()->instance()))->map(fn (NavigationItem $i) => $i->getLabel());
        $this->assertSame([], array_diff(['Prices', 'Ready list and warnings', 'Customers', 'Settings'], $menu->all()));
    }

    public function test_the_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $product = $this->product();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'both')->where('license_months', 1)->update(['price_bdt' => 777]);
        (require database_path('migrations/2027_01_04_100000_cosmetics_tool_product.php'))->up();
        $this->assertSame([10, 1, 'Mine'], [$product->plans()->count(), $product->plans()->where('price_bdt', 777)->count(), $product->fresh()->tagline['en']]);
    }
}
