<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\EditProject;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\Settings;
use App\Filament\Resources\Software\SoftwareResource;
use App\Models\License;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Products lists all software by category, and each product has the same pages. */
class SoftwareAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.geckox-sitelog.secret' => 'log-secret', 'tools.geckox-tender.secret' => 'tender-secret']);
        Http::fake(['*' => Http::response(['ok' => false], 500)]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function product(string $code): Product
    {
        return Product::where('license_product_code', $code)->firstOrFail();
    }

    private function add(string $slug, array $more = []): Product
    {
        return Product::create($more + ['division' => 'technology', 'type' => 'saas', 'name' => ['en' => ucfirst($slug), 'bn' => $slug], 'slug' => $slug, 'is_active' => true]);
    }

    /** @return list<string> */
    private function menu(Product $product): array
    {
        $page = Livewire::test(Overview::class, ['record' => $product->id])->instance();

        return collect(SoftwareResource::getRecordSubNavigation($page))->map(fn (NavigationItem $item) => $item->getLabel())->values()->all();
    }

    public function test_the_left_bar_has_products_only_and_it_stays_marked(): void
    {
        $this->get(SoftwareResource::getUrl('customers', ['record' => $this->product('geckox-tender')]))->assertOk();
        $items = collect(Filament::getNavigation())->flatMap(fn (NavigationGroup $group) => $group->getItems());
        $products = $items->filter(fn (NavigationItem $item) => $item->getLabel() === 'Products');
        $this->assertCount(1, $products);
        $this->assertTrue($products->first()->isActive());
        $labels = $items->flatMap(fn (NavigationItem $item) => [$item, ...$item->getChildItems()])->map(fn (NavigationItem $item) => $item->getLabel());
        foreach (['Cloud projects', 'Site Log', 'Tender tool: data & rules', 'AI log', 'App releases'] as $gone) {
            $this->assertNotContains($gone, $labels);
        }
    }

    public function test_the_list_has_every_product_with_a_tab_per_category(): void
    {
        $in = fn (string $slug, string $category) => $this->add($slug, ['product_category_id' => ProductCategory::where('slug', $category)->value('id')]);
        [$cloud, $excel, $desktop, $mobile] = [$in('clinic', 'cloud'), $in('ledger', 'excel'), $in('billing', 'desktop'), $in('courier', 'mobile')];
        $package = $this->add('ads', ['type' => 'package']);
        $all = [$cloud, $excel, $desktop, $mobile];
        Livewire::test(ListProducts::class)->assertCanSeeTableRecords([...$all, $this->product('geckox-tender')])->assertCanNotSeeTableRecords([$package])
            ->searchTable('CLIN')->assertCanSeeTableRecords([$cloud])->assertCanNotSeeTableRecords([$excel]);
        foreach (['cloud' => $cloud, 'excel' => $excel, 'desktop' => $desktop, 'mobile' => $mobile] as $tab => $one) {
            Livewire::test(ListProducts::class)->set('activeTab', $tab)->assertCanSeeTableRecords([$one])->assertCanNotSeeTableRecords(array_filter($all, fn (Product $p) => $p->isNot($one)));
        }
        $inTools = ProductCategory::where('slug', 'tools')->value('id');
        Product::where('product_category_id', $inTools)->update(['product_category_id' => $cloud->product_category_id]);
        $this->assertSame(['all', 'cloud', 'excel', 'desktop', 'mobile'], array_keys(Livewire::test(ListProducts::class)->instance()->getTabs()), 'An empty Online tools tab is not shown.');
        foreach ($all as $one) {
            $this->get(SoftwareResource::getUrl('view', ['record' => $one]))->assertOk();
        }
        $this->get(SoftwareResource::getUrl('view', ['record' => $package]))->assertNotFound();
        $this->get(ProductResource::getUrl())->assertOk()->assertSee(SoftwareResource::getUrl('view', ['record' => $cloud]), false);
    }

    public function test_every_project_has_the_same_menu_and_only_more_when_its_tool_has_more(): void
    {
        $same = ['Overview', 'Customers', 'Product & packages', 'Settings', 'History'];
        $new = $this->add('clinic', ['hosting' => 'cloud']);
        $this->assertSame($same, $this->menu($new));
        $this->assertSame(['Overview', 'Customers', 'Product & packages', 'Tender data', 'Matching rules', 'Reported matches', 'Branding', 'Settings', 'History'], $this->menu($this->product('geckox-tender')));
        $this->assertSame(['Overview', 'Customers', 'Product & packages', 'Branding', 'AI log', 'App releases', 'Settings', 'History'], $this->menu($this->product('geckox-sitelog')));
        foreach (['view', 'customers', 'edit', 'settings', 'history'] as $page) {
            $this->get(SoftwareResource::getUrl($page, ['record' => $new]))->assertOk()->assertSee('Clinic');
        }
        foreach (['ai-log', 'releases', 'data', 'rules', 'reports'] as $page) {
            $this->get(SoftwareResource::getUrl($page, ['record' => $new]))->assertForbidden();
        }
    }

    public function test_a_project_shows_only_its_own_customers(): void
    {
        $tender = $this->product('geckox-tender');
        config(['tools.geckox-tender.admin' => []]);     // a tool that does not list its customers itself
        $make = fn (string $id, string $code, array $more = []) => License::create($more + ['user_id' => User::factory()->create()->id, 'license_id' => $id, 'product_code' => $code, 'type' => 'subscription', 'status' => 'active', 'expires_at' => now()->addDays(10)]);
        $paid = $make('LIC-PAID00001', 'geckox-tender');
        $trial = $make('LIC-TRIAL0001', 'geckox-tender', ['type' => 'trial']);
        $ended = $make('LIC-ENDED0001', 'geckox-tender', ['expires_at' => now()->subDay()]);
        $grace = $make('LIC-GRACE0001', 'geckox-tender', ['expires_at' => now()->subDay(), 'grace_until' => now()->addDay()]);
        $other = $make('LIC-OTHER0001', 'geckox-sitelog');
        Livewire::test(Customers::class, ['record' => $tender->id])->assertCanSeeTableRecords([$paid, $trial, $ended, $grace])->assertCanNotSeeTableRecords([$other])
            ->filterTable('type', 'trial')->assertCanSeeTableRecords([$trial])->assertCanNotSeeTableRecords([$paid]);
        Livewire::test(ListProducts::class)->assertTableColumnStateSet('customers_count', 2, $tender)->assertTableColumnStateSet('trials_count', 1, $tender);

        // Without a license code there is nothing to show, never everyone's licenses.
        Livewire::test(Customers::class, ['record' => $this->add('clinic', ['hosting' => 'cloud'])->id])->assertCountTableRecords(0);
    }

    public function test_settings_say_how_a_project_is_connected(): void
    {
        $tender = $this->product('geckox-tender');
        $settings = fn (Product $product) => Livewire::test(Settings::class, ['record' => $product->id]);
        $settings($tender)->assertSee('Connected')->assertSee('https://geckox.net/tender/admin')->assertDontSee('Provider keys')->assertDontSee('tender-secret')->assertActionHidden('save');
        config(['tools.geckox-tender.secret' => null]);
        $settings($tender)->assertSee('Secret missing')->assertDontSee('Open the protected area');
        $settings($this->add('clinic', ['hosting' => 'cloud']))->assertSee('Not an online tool');
    }

    public function test_the_product_is_edited_inside_the_project(): void
    {
        $new = $this->add('clinic', ['hosting' => 'cloud', 'product_category_id' => ProductCategory::where('slug', 'cloud')->value('id')]);
        Livewire::test(EditProject::class, ['record' => $new->id])->fillForm(['name.en' => 'Clinic Manager'])->call('save')->assertHasNoFormErrors()->assertNoRedirect();
        $this->assertSame('Clinic Manager', $new->fresh()->tr('name', 'en'));
        Livewire::test(EditProject::class, ['record' => $new->id])->fillForm(['product_category_id' => ProductCategory::where('slug', 'desktop')->value('id'), 'hosting' => 'windows'])
            ->call('save')->assertHasNoFormErrors()->assertNoRedirect();
    }

    public function test_only_administrators_get_in(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $tender = $this->product('geckox-tender');
        $this->get(ProductResource::getUrl())->assertOk()->assertSee(ProductResource::getUrl('edit', ['record' => $tender]), false)->assertDontSee('Open settings');
        foreach (['view', 'customers', 'edit', 'settings', 'history'] as $page) {
            $this->get(SoftwareResource::getUrl($page, ['record' => $tender]))->assertForbidden();
        }
        $this->get('/panel')->assertOk();
    }

    public function test_old_site_log_addresses_still_work(): void
    {
        $id = $this->product('geckox-sitelog')->id;
        $this->get('/panel/site-log')->assertRedirect("/panel/software/$id");
        $this->get('/panel/site-log/ai-log?filters[status][value]=failed')->assertRedirect("/panel/software/$id/ai-log?".http_build_query(['filters' => ['status' => ['value' => 'failed']]]));
    }
}
