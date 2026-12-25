<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\PriceTable;
use App\Filament\Resources\Software\Pages\Settings;
use App\Filament\Resources\Software\Pages\SourcedLists;
use App\Filament\Resources\Software\SoftwareResource;
use App\Models\License;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\OnlineTools;
use App\Support\Menu;
use App\Support\ProductMenu;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Vehicle Owner Manager: its product page and packages, the package that is given away, its customers, lists and settings. */
class GariToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-gari';

    private function product(): Product
    {
        return Product::where('license_product_code', self::TOOL)->sole();
    }

    private function admin(?User $owner = null): void
    {
        config(['tools.'.self::TOOL.'.secret' => 'gari-secret']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $line = fn (int $used, ?int $limit) => ['used' => $used, 'limit' => $limit, 'warn' => false, 'full' => false];
        $one = ['id' => 5, 'name' => 'Demo garage', 'owner' => ['name' => 'Owner', 'geckox_id' => $owner?->id ?? 0], 'state' => 'active', 'suspended_reason' => null, 'delete_requested_at' => null, 'plan_name' => 'Pro', 'license' => null, 'ends_at' => null,
            'usage' => ['vehicles' => $line(12, 20), 'drivers' => $line(14, null), 'storage_mb' => $line(3, null)], 'last_active_at' => null, 'support_until' => null];
        $lists = ['kinds' => ['rule' => ['name' => 'Rules', 'expert' => false, 'fields' => [], 'help' => 'One line a rule.', 'columns' => ['key', 'value'], 'must' => ['key']]], 'animals' => [], 'what' => [], 'districts' => [],
            'items' => [['id' => 7, 'kind' => 'rule', 'code' => 'x', 'version' => 1, 'name' => 'Test rules', 'source' => 'Only for the test', 'starts_on' => '2026-12-24', 'approved_by' => null, 'approved_at' => null, 'withdrawn' => false, 'lines' => 1, 'about' => [], 'batches' => 0]]];
        Http::fake(function (Request $r) use ($one, $lists) {
            $path = parse_url($r->url(), PHP_URL_PATH);

            return Http::response(['ok' => true] + match (true) {
                str_ends_with($path, 'customers') => ['items' => [$one], 'total' => 1],
                str_contains($path, 'lists') => $lists,
                str_contains($path, 'settings') => ['providers' => [], 'settings' => ['support_whatsapp' => null]],
                str_ends_with($path, 'overview') => ['states' => ['active' => 1], 'facts' => [['Garages', '1', '1 customer', null]], 'daily' => ['columns' => ['Entries'], 'rows' => [['2026-12-24', 9]]], 'missing' => [], 'alarms' => []],
                default => [],
            });
        });
    }

    public function test_it_is_hidden_at_first_and_has_the_prices_to_begin_with(): void
    {
        $product = $this->product();
        $this->assertSame([false, 'vehicle-owner-software', 'cloud', 'transport'], [$product->is_active, $product->slug, $product->category->slug, $product->niche->slug]);
        $this->get('/vehicle-owner-software')->assertNotFound();
        $prices = Plan::where('product_id', $product->id)->where('is_trial', false)->orderBy('license_months')->orderBy('price_bdt')->get()->groupBy('license_plan')->map(fn ($plans) => $plans->map(fn (Plan $p) => (int) $p->price_bdt)->all())->sortKeys()->all();
        $this->assertSame(['business' => [1999, 10790, 19990], 'free' => [0], 'pro' => [799, 4290, 7990], 'starter' => [299, 1590, 2990]], $prices);
        $this->assertSame('pro', $product->plans()->where('is_trial', true)->sole()->license_plan);
    }

    public function test_the_page_sells_in_both_languages_with_pictures_that_exist(): void
    {
        $product = $this->product();
        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $this->assertContains('/vehicle-owner-software', array_column(ProductMenu::rows('products'), 'url'));
        preg_match_all('#/images/tools/[\w/-]+\.(?:jpg|svg)#', stripslashes(json_encode([$product->landing, $product->cover, $product->logo])), $pictures);
        $this->assertCount(5, $pictures[0]);
        foreach ($pictures[0] as $picture) {
            $this->assertFileExists(public_path($picture));
        }
        $trial = route('checkout.show', $product->activePlans()->where('is_trial', true)->sole());
        $this->get('/vehicle-owner-software?lang=bn')->assertOk()->assertSee('গাড়ির মালিক ম্যানেজার')->assertSee('আজকের জমা এক বোর্ডে')->assertSee($trial, false)->assertDontSee('#trial', false);
        $page = $this->get('/vehicle-owner-software?lang=en')->assertOk()->assertSee('Vehicle Owner Manager')->assertSee('Deposits, trips, bookings');
        // The free package stands beside the others in each of the three periods.
        $free = route('checkout.show', $product->plans()->where('license_plan', 'free')->sole());
        $this->assertSame(3, substr_count($page->getContent(), 'href="'.$free.'"'));
    }

    public function test_the_free_package_neither_ends_a_trial_nor_goes_before_it(): void
    {
        $user = User::factory()->create();
        $licence = fn (string $id, string $type, string $plan, $ends) => License::create(['user_id' => $user->id, 'license_id' => $id, 'product_code' => self::TOOL, 'product_name' => 'Vehicle Owner Manager', 'type' => $type, 'plan_code' => $plan, 'plan_name' => ucfirst($plan), 'status' => 'active', 'expires_at' => $ends, 'synced_at' => now()]);
        $now = fn (): string => app(OnlineTools::class)->access(self::TOOL, $user)['license'];
        $licence('LIC-FREE', 'subscription', 'free', now()->addYear());
        $trial = $licence('LIC-TRIAL', 'trial', 'pro', now()->addDays(14));
        $this->assertSame('LIC-TRIAL', $now());
        $trial->update(['expires_at' => now()->subDay(), 'status' => 'expired']);
        $this->assertSame('LIC-FREE', $now());
        $licence('LIC-PAID', 'subscription', 'starter', now()->addMonth());
        $this->assertSame('LIC-PAID', $now());
    }

    public function test_its_pages_in_the_admin(): void
    {
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $this->admin($owner);
        $id = $this->product()->id;
        Livewire::test(Customers::class, ['record' => $id])->assertOk()->assertSee('Demo garage')->assertSee('owner@example.com')->assertSee('12 / 20')->assertSee('Vehicles');
        Livewire::test(SourcedLists::class, ['record' => $id])->assertOk()->assertSee('Test rules')->assertSee('Waits')->assertDontSee('Farmers')
            ->callAction('approve', ['by' => 'City office', 'reason' => 'Compared'], ['id' => 7, 'name' => 'Test rules', 'expert' => false])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'lists/approve') && data_get($r->data(), 'by') === 'City office');
        Livewire::test(Settings::class, ['record' => $id])->assertOk()->assertSee('WhatsApp of the support')->assertDontSee('weather')->assertDontSee('Test the connection')
            ->set('data.support_whatsapp', '01712345678')->callAction('save', ['reason' => 'A number of its own'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings') === ['support_whatsapp' => '01712345678']);
        Livewire::test(PriceTable::class, ['record' => $id])->assertOk()->assertSee('Free is offered');
        $menu = collect(SoftwareResource::getRecordSubNavigation(Livewire::test(Overview::class, ['record' => $id])->assertOk()->instance()))->map(fn (NavigationItem $i) => $i->getLabel());
        $this->assertSame([], array_diff(['Prices', 'Lists', 'Customers', 'Settings'], $menu->all()));
    }

    public function test_the_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $product = $this->product();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'pro')->where('license_months', 1)->update(['price_bdt' => 777]);
        (require database_path('migrations/2026_12_28_100000_gari_tool_product.php'))->up();
        $this->assertSame([11, 1, 'Mine'], [$product->plans()->count(), $product->plans()->where('price_bdt', 777)->count(), $product->fresh()->tagline['en']]);
    }
}
