<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\PriceTable;
use App\Filament\Resources\Software\Pages\Settings;
use App\Filament\Resources\Software\Pages\SourcedLists;
use App\Filament\Resources\Software\SoftwareResource;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ToolAudit;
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

/** Farm (poultry and dairy): its product page, the rule for the package with both, the lists with a source, its customers and settings. */
class FarmToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-farm';

    private const LISTS = [
        'kinds' => [
            'breed' => ['name' => 'Breed standards', 'expert' => true, 'fields' => ['kind'], 'help' => 'One line a day.', 'columns' => ['day', 'weight_g'], 'must' => ['day']],
            'service' => ['name' => 'Services nearby', 'expert' => false, 'fields' => ['what', 'phone', 'district', 'upazila'], 'help' => 'A public number.', 'columns' => [], 'must' => []],
        ],
        'animals' => ['broiler', 'layer'], 'what' => ['broiler'], 'districts' => [['id' => 'Jessore', 'upazilas' => ['Sharsha']]],
        'items' => [
            ['id' => 7, 'kind' => 'breed', 'code' => 'x', 'version' => 2, 'name' => 'Test breed', 'source' => 'Only for the test', 'starts_on' => '2026-12-24', 'approved_by' => null, 'approved_at' => null, 'withdrawn' => false, 'lines' => 1, 'about' => ['kind' => 'broiler'], 'batches' => 0],
            ['id' => 6, 'kind' => 'breed', 'code' => 'x', 'version' => 1, 'name' => 'Test breed', 'source' => 'Only for the test', 'starts_on' => '2026-12-01', 'approved_by' => 'Dr. Test', 'approved_at' => '2026-12-01T00:00:00Z', 'withdrawn' => false, 'lines' => 1, 'about' => ['kind' => 'broiler'], 'batches' => 3],
        ],
    ];

    private function product(): Product
    {
        return Product::where('license_product_code', self::TOOL)->sole();
    }

    private function admin(?User $owner = null): void
    {
        config(['tools.'.self::TOOL.'.secret' => 'farm-secret']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $line = fn (int $used, ?int $limit) => ['used' => $used, 'limit' => $limit, 'warn' => false, 'full' => false];
        $farm = ['id' => 5, 'name' => 'Demo farm', 'owner' => ['name' => 'Owner', 'geckox_id' => $owner?->id ?? 0], 'state' => 'active', 'suspended_reason' => null, 'delete_requested_at' => null, 'plan_name' => 'Mobile, small', 'license' => null, 'ends_at' => null,
            'usage' => ['birds' => $line(1500, 2000), 'cattle' => $line(4, 10), 'farms' => $line(2, null), 'storage_mb' => $line(3, null)], 'last_active_at' => null, 'support_until' => null];
        Http::fake(function (Request $r) use ($farm) {
            $path = parse_url($r->url(), PHP_URL_PATH);

            return Http::response(['ok' => true] + match (true) {
                str_ends_with($path, 'customer') => $farm + ['checked_at' => null, 'created_at' => '2026-12-24T00:00:00Z', 'devices' => []],
                str_ends_with($path, 'customers') => ['items' => [$farm], 'total' => 1],
                str_ends_with($path, 'lists/one') => ['id' => 6, 'kind' => 'breed', 'name' => 'Test breed', 'source' => 'Only for the test', 'version' => 1, 'rows' => [['day' => 0, 'weight_g' => 42]]],
                str_contains($path, 'lists') => self::LISTS,
                str_contains($path, 'settings') => ['providers' => ['weather' => ['key' => 'missing']], 'settings' => ['support_whatsapp' => null, 'weather_agent' => null]],
                str_ends_with($path, 'overview') => ['states' => ['active' => 1], 'facts' => [['Farms', '1', '1 customers', null]], 'daily' => ['columns' => ['Entries'], 'rows' => [['2026-12-24', 9]]], 'missing' => [], 'alarms' => []],
                default => [],
            });
        });
    }

    public function test_it_is_hidden_and_without_a_price_until_an_administrator_sets_one(): void
    {
        $product = $this->product();
        $this->assertSame([false, 'poultry-dairy-farm-software'], [$product->is_active, $product->slug]);
        $this->get('/poultry-dairy-farm-software')->assertNotFound();
        $paid = Plan::where('product_id', $product->id)->where('is_trial', false)->get();
        $this->assertSame([31, 0.0, false], [$paid->count(), (float) $paid->max('price_bdt'), $paid->contains('is_active', true)]);
        $this->assertSame('both-m', $product->activePlans()->sole()->license_plan);
    }

    public function test_the_page_shows_real_screens_and_the_calculator_and_says_nothing_of_an_app_that_cannot_be_downloaded(): void
    {
        $product = $this->product();
        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $this->assertContains('/poultry-dairy-farm-software', array_column(ProductMenu::rows('products'), 'url'));
        $page = $this->get('/poultry-dairy-farm-software?lang=bn')->assertOk()->assertSee('এক কেজি মুরগিতে আসলে কত খরচ?')->assertSee('id="cc-bags"', false)->assertSee('সব শেড এক ছকে')->assertDontSee('Bluetooth')->assertDontSee('ইন্টারনেট ছাড়া')->assertDontSee('__contextArgs', false)->assertSee('{"@context":"https://schema.org","@type":"FAQPage"', false)->assertDontSee('১০০%')->assertDontSee('farm.title');
        foreach (['flock', 'keep', 'cow', 'today'] as $picture) {
            $page->assertSee('/images/tools/'.self::TOOL."/$picture.jpg", false);
            $this->assertFileExists(public_path('images/tools/'.self::TOOL."/$picture.jpg"));
        }
        $this->get('/poultry-dairy-farm-software?lang=en')->assertOk()->assertSee('What does a kilogram of chicken really cost you?')->assertDontSeeText('farm.');   // no key of a text; the logo is a file named so
    }

    public function test_the_package_with_both_must_cost_more_than_each_alone(): void
    {
        $this->admin();
        $product = $this->product();
        $of = fn (string $plan, int $months = 1) => Plan::where('product_id', $product->id)->where('is_trial', false)->where('license_plan', $plan)->where('license_months', $months)->sole();
        $set = function (float $mobile, float $web, float $both) use ($product, $of) {
            $page = Livewire::test(PriceTable::class, ['record' => $product->id]);

            return $page->set("data.p{$of('mobile-s')->id}", $mobile)->set("data.p{$of('web-s')->id}", $web)->set("data.p{$of('both-s')->id}", $both)->callAction('save', ['reason' => 'First prices']);
        };
        $set(300, 400, 400)->assertNotified('Not saved');
        $this->assertSame(0.0, (float) $of('mobile-s')->price_bdt);
        $this->assertFalse($of('both-s')->is_active);

        $set(300, 400, 550)->assertNotified('3 prices saved')->assertNotNotified('The package with both costs as much as the two alone');
        $this->assertSame([300.0, 400.0, 550.0, true], [(float) $of('mobile-s')->price_bdt, (float) $of('web-s')->price_bdt, (float) $of('both-s')->price_bdt, $of('both-s')->is_active]);
        $set(300, 400, 700)->assertNotified('The package with both costs as much as the two alone');
        $this->assertSame(700.0, (float) $of('both-s')->price_bdt);
    }

    public function test_the_free_step_is_a_switch_that_is_off(): void
    {
        $this->admin();
        $free = fn () => Plan::where('product_id', $this->product()->id)->where('license_plan', 'free')->sole();
        $this->assertFalse($free()->is_active);
        Livewire::test(PriceTable::class, ['record' => $this->product()->id])->set("data.p{$free()->id}", true)->callAction('save', ['reason' => 'The owner wants it'])->assertHasNoErrors();
        $this->assertSame([true, 0.0], [$free()->is_active, (float) $free()->price_bdt]);
        Livewire::test(PriceTable::class, ['record' => $this->product()->id])->set("data.p{$free()->id}", false)->callAction('save', ['reason' => 'Off again'])->assertHasNoErrors();
        $this->assertFalse($free()->is_active);
    }

    public function test_a_list_needs_a_source_and_the_name_of_who_approved_it(): void
    {
        $this->admin();
        $page = Livewire::test(SourcedLists::class, ['record' => $this->product()->id])->assertOk()->assertSee('Test breed')->assertSee('Dr. Test')->assertSee('3 running batches')->assertSee('Waits');
        $list = ['kind' => 'breed', 'name' => 'Test breed', 'code' => 'x', 'source' => 'Only for the test', 'starts_on' => '2026-12-24', 'data' => ['kind' => 'broiler'], 'rows' => "day\tweight_g\n0\t42\n7\t180", 'reason' => 'A newer book'];
        $page->callAction('write', ['source' => ''] + $list)->assertHasErrors();
        Livewire::test(SourcedLists::class, ['record' => $this->product()->id])->callAction('write', $list)->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'lists/save') && data_get($r->data(), 'source') === 'Only for the test' && data_get($r->data(), 'data.kind') === 'broiler' && str_contains((string) data_get($r->data(), 'rows'), "7\t180"));
        $this->assertStringNotContainsString('180', json_encode(ToolAudit::latest('id')->first()->toArray()));

        $approve = fn () => Livewire::test(SourcedLists::class, ['record' => $this->product()->id]);
        $approve()->callAction('approve', ['by' => '', 'reason' => 'Compared'], ['id' => 7, 'name' => 'Test breed', 'expert' => true])->assertHasErrors();
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), 'lists/approve'));
        $approve()->callAction('approve', ['by' => 'Dr. Test', 'reason' => 'Compared'], ['id' => 7, 'name' => 'Test breed', 'expert' => true])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'lists/approve') && data_get($r->data(), 'by') === 'Dr. Test' && data_get($r->data(), 'id') === 7);
        $this->assertStringContainsString('42', view('filament.pages.software.list', ['one' => ['id' => 6, 'version' => 1, 'source' => 'x', 'rows' => [['day' => 0, 'weight_g' => 42]]], 'problem' => null])->render());
    }

    public function test_the_email_of_a_customer_comes_from_the_account_here(): void
    {
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $this->admin($owner);
        Livewire::test(Customers::class, ['record' => $this->product()->id])->assertOk()->assertSee('Demo farm')->assertSee('owner@example.com')->assertSee('1,500 / 2,000')->assertSee('Cattle');
    }

    public function test_settings_and_the_menu(): void
    {
        $this->admin();
        Livewire::test(Settings::class, ['record' => $this->product()->id])->assertOk()->assertSee('WhatsApp of the support')->assertDontSee('Test the connection')
            ->set('data.support_whatsapp', '01712345678')->callAction('save', ['reason' => 'A number of its own'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings.support_whatsapp') === '01712345678');
        $menu = fn (string $code) => collect(SoftwareResource::getRecordSubNavigation(Livewire::test(Overview::class, ['record' => Product::where('license_product_code', $code)->sole()->id])->instance()))->map(fn (NavigationItem $i) => $i->getLabel());
        $this->assertSame([], array_diff(['Prices', 'Lists', 'App releases'], $menu(self::TOOL)->all()));
        $this->assertFalse($menu('geckox-pharmacy')->contains('Lists'));
    }

    public function test_the_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $migration = require database_path('migrations/2026_12_26_100000_farm_tool_product.php');
        $product = $this->product();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'both-l')->update(['price_bdt' => 777, 'is_active' => true]);
        $migration->up();
        $plans = Plan::where('product_id', $product->id);
        $this->assertSame([32, 3], [(clone $plans)->count(), (clone $plans)->where('price_bdt', 777)->where('is_active', true)->count()]);
        $this->assertSame('Mine', $product->fresh()->tagline['en']);
    }

    public function test_a_farm_sends_no_sms_or_whatsapp_through_this_website(): void
    {
        $this->assertSame(['email'], config('tools.'.self::TOOL.'.messages'));
    }
}
