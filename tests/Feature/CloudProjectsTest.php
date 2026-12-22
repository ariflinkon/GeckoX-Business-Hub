<?php

namespace Tests\Feature;

use App\Filament\Resources\CloudProjects\CloudProjectResource;
use App\Filament\Resources\CloudProjects\Pages\Customers;
use App\Filament\Resources\CloudProjects\Pages\EditProject;
use App\Filament\Resources\CloudProjects\Pages\ListProjects;
use App\Filament\Resources\CloudProjects\Pages\Overview;
use App\Filament\Resources\CloudProjects\Pages\Settings;
use App\Filament\Resources\Products\ProductResource;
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

/** One item in the left bar for all cloud products, and the same pages inside each of them. */
class CloudProjectsTest extends TestCase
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

        return collect(CloudProjectResource::getRecordSubNavigation($page))->map(fn (NavigationItem $item) => $item->getLabel())->values()->all();
    }

    public function test_the_left_bar_has_one_item_and_no_project_under_it(): void
    {
        $this->get(CloudProjectResource::getUrl('customers', ['record' => $this->product('geckox-tender')]))->assertOk();
        $items = collect(Filament::getNavigation())->flatMap(fn (NavigationGroup $group) => $group->getItems());
        $cloud = $items->filter(fn (NavigationItem $item) => $item->getLabel() === 'Cloud projects');
        $this->assertCount(1, $cloud);
        $this->assertCount(0, $cloud->first()->getChildItems());
        $this->assertTrue($cloud->first()->isActive());
        $labels = $items->flatMap(fn (NavigationItem $item) => [$item, ...$item->getChildItems()])->map(fn (NavigationItem $item) => $item->getLabel());
        foreach (['Site Log', 'Tender tool: data & rules', 'AI log', 'App releases'] as $gone) {
            $this->assertNotContains($gone, $labels);
        }
    }

    public function test_the_list_has_every_cloud_product_and_new_ones_by_themselves(): void
    {
        $cloud = $this->add('clinic', ['hosting' => 'cloud']);
        $unset = $this->add('school', ['product_category_id' => ProductCategory::where('slug', 'cloud')->value('id')]);
        $desktop = $this->add('billing', ['hosting' => 'windows', 'product_category_id' => ProductCategory::where('slug', 'desktop')->value('id')]);
        $package = $this->add('ads', ['type' => 'package', 'hosting' => 'cloud']);
        Livewire::test(ListProjects::class)
            ->assertCanSeeTableRecords([$cloud, $unset, $this->product('geckox-tender'), $this->product('geckox-sitelog')])
            ->assertCanNotSeeTableRecords([$desktop, $package])
            ->searchTable('CLIN')->assertCanSeeTableRecords([$cloud])->assertCanNotSeeTableRecords([$unset]);
        $this->get(CloudProjectResource::getUrl('view', ['record' => $desktop]))->assertNotFound();
        $this->get(CloudProjectResource::getUrl())->assertOk()->assertSee(CloudProjectResource::getUrl('view', ['record' => $cloud]), false);
    }

    public function test_every_project_has_the_same_menu_and_only_more_when_its_tool_has_more(): void
    {
        $same = ['Overview', 'Customers', 'Product & packages', 'Settings', 'History'];
        $new = $this->add('clinic', ['hosting' => 'cloud']);
        $this->assertSame($same, $this->menu($new));
        $this->assertSame(['Overview', 'Customers', 'Product & packages', 'Tender data', 'Matching rules', 'Reported matches', 'Settings', 'History'], $this->menu($this->product('geckox-tender')));
        $this->assertSame(['Overview', 'Customers', 'Product & packages', 'AI log', 'App releases', 'Settings', 'History'], $this->menu($this->product('geckox-sitelog')));
        foreach (['view', 'customers', 'edit', 'settings', 'history'] as $page) {
            $this->get(CloudProjectResource::getUrl($page, ['record' => $new]))->assertOk()->assertSee('Clinic');
        }
        foreach (['ai-log', 'releases', 'data', 'rules', 'reports'] as $page) {
            $this->get(CloudProjectResource::getUrl($page, ['record' => $new]))->assertForbidden();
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
        Livewire::test(ListProjects::class)->assertTableColumnStateSet('customers_count', 2, $tender)->assertTableColumnStateSet('trials_count', 1, $tender);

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
            ->call('save')->assertHasNoFormErrors()->assertRedirect(ProductResource::getUrl('edit', ['record' => $new]));
    }

    public function test_only_administrators_get_in(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $tender = $this->product('geckox-tender');
        $this->get(CloudProjectResource::getUrl())->assertForbidden();
        foreach (['view', 'customers', 'edit', 'settings', 'history'] as $page) {
            $this->get(CloudProjectResource::getUrl($page, ['record' => $tender]))->assertForbidden();
        }
        $this->get('/panel')->assertOk()->assertDontSee('Cloud projects');
    }

    public function test_old_site_log_addresses_still_work(): void
    {
        $id = $this->product('geckox-sitelog')->id;
        $this->get('/panel/site-log')->assertRedirect("/panel/cloud-projects/$id");
        $this->get('/panel/site-log/ai-log?filters[status][value]=failed')->assertRedirect("/panel/cloud-projects/$id/ai-log?".http_build_query(['filters' => ['status' => ['value' => 'failed']]]));
    }
}
