<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\PhoneReports;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Mobile Shop Manager: its product page and packages, its settings with keys, its reports of stolen phones. */
class GadgetToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-gadget';

    private function product(): Product
    {
        return Product::where('license_product_code', self::TOOL)->sole();
    }

    private function admin(): void
    {
        config(['tools.'.self::TOOL.'.secret' => 'gadget-secret']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $line = fn (int $used, ?int $limit) => ['used' => $used, 'limit' => $limit, 'warn' => false, 'full' => false];
        $one = ['id' => 5, 'name' => 'Demo mobile shop', 'owner' => ['name' => 'Owner', 'geckox_id' => 0], 'state' => 'active', 'suspended_reason' => null, 'delete_requested_at' => null, 'plan_name' => 'Both', 'license' => null, 'ends_at' => null,
            'usage' => ['branches' => $line(1, 3), 'users' => $line(4, 15), 'devices' => $line(7, 15), 'storage_mb' => $line(3, 10240)], 'last_active_at' => null, 'support_until' => null];
        $report = ['id' => 3, 'number' => '356938035643809', 'gd_no' => 'GD-77', 'gd_on' => '2026-12-20', 'note' => null, 'state' => 'waiting', 'decided_by' => null, 'shop' => 'Demo mobile shop', 'sent_at' => '2026-12-21T10:00:00Z', 'copy' => true];
        Http::fake(function (Request $r) use ($one, $report) {
            $path = parse_url($r->url(), PHP_URL_PATH);

            return Http::response(['ok' => true] + match (true) {
                str_ends_with($path, 'customers') => ['items' => [$one], 'total' => 1],
                str_ends_with($path, 'reports/copy') => ['picture' => 'data:image/jpeg;base64,AAAA'],
                str_contains($path, '/reports') => ['reports' => [$report], 'objections' => [['id' => 8, 'text' => 'It is mine', 'state' => 'waiting', 'number' => '356938035643809', 'shop' => 'Other shop', 'sent_at' => '2026-12-22T10:00:00Z']]],
                str_contains($path, 'lists') => ['kinds' => ['center' => ['name' => 'Service centres', 'expert' => false, 'fields' => [], 'help' => 'One line for each centre.', 'columns' => ['brand', 'name', 'address', 'phone'], 'must' => ['brand', 'name', 'address']]], 'animals' => [], 'what' => [], 'districts' => [], 'items' => []],
                str_contains($path, 'settings') => ['providers' => [], 'settings' => ['support_whatsapp' => null, 'neir_sms_number' => '16002', 'neir_sms_text' => 'KYD {imei}', 'neir_portal' => 'https://neir.btrc.gov.bd', 'lock_on' => false, 'has_btrc_key' => true, 'has_drive_secret' => false]],
                str_ends_with($path, 'overview') => ['states' => ['active' => 1], 'facts' => [['Shops', '1', null, null]], 'daily' => ['columns' => ['Day', 'New shops', 'Entries'], 'rows' => [['2026-12-24', 1, 9]]], 'missing' => [], 'alarms' => []],
                default => [],
            });
        });
    }

    public function test_it_is_hidden_at_first_and_sells_in_both_languages_when_it_is_open(): void
    {
        $product = $this->product();
        $this->assertSame([false, 'mobile-shop-software', 'cloud', 'electronics'], [$product->is_active, $product->slug, $product->category->slug, $product->niche->slug]);
        $this->get('/mobile-shop-software')->assertNotFound();
        $prices = Plan::where('product_id', $product->id)->where('is_trial', false)->orderBy('license_months')->get()->groupBy('license_plan')->map(fn ($plans) => $plans->map(fn (Plan $p) => (int) $p->price_bdt)->all())->sortKeys()->all();
        $this->assertSame(['both' => [699, 3790, 6990], 'mobile' => [399, 2190, 3990], 'web' => [499, 2690, 4990]], $prices);
        $this->assertSame('both', $product->plans()->where('is_trial', true)->sole()->license_plan);

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $this->assertContains('/mobile-shop-software', array_column(ProductMenu::rows('products'), 'url'));
        preg_match_all('#/images/tools/[\w/-]+\.(?:jpg|svg)#', stripslashes(json_encode([$product->landing, $product->cover, $product->logo])), $pictures);
        $this->assertCount(5, $pictures[0]);
        foreach ($pictures[0] as $picture) {
            $this->assertFileExists(public_path($picture));
        }
        $trial = route('checkout.show', $product->activePlans()->where('is_trial', true)->sole());
        $this->get('/mobile-shop-software?lang=bn')->assertOk()->assertSee('মোবাইল শপ ম্যানেজার')->assertSee('NEIR যাচাই')->assertSee($trial, false)->assertDontSee('#trial', false);
        $this->get('/mobile-shop-software?lang=en')->assertOk()->assertSee('Mobile Shop Manager')->assertSee('Used phones, bought safely');
    }

    public function test_the_settings_send_a_new_key_but_never_keep_it_here(): void
    {
        $this->admin();
        $id = $this->product()->id;
        Livewire::test(Settings::class, ['record' => $id])->assertOk()->assertSee('NEIR check')->assertDontSee('Test the connection')
            ->set('data.neir_sms_text', 'no hole')->callAction('save', ['reason' => 'New rule'])->assertHasFormErrors(['neir_sms_text']);
        Livewire::test(Settings::class, ['record' => $id])->set('data.neir_sms_number', '16003')->set('data.btrc_key', 'very-secret-key')->callAction('save', ['reason' => 'New rule'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings.neir_sms_number') === '16003' && data_get($r->data(), 'settings.btrc_key') === 'very-secret-key' && ! array_key_exists('drive_secret', data_get($r->data(), 'settings')));
        foreach (['audit_logs', 'activity_log', 'admin_logs', 'tool_admin_logs'] as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)) {
                $this->assertStringNotContainsString('very-secret-key', DB::table($table)->get()->toJson());
            }
        }
    }

    public function test_reported_phones_wait_for_a_yes(): void
    {
        $this->admin();
        $id = $this->product()->id;
        Livewire::test(PhoneReports::class, ['record' => $id])->assertOk()->assertSee('356938035643809')->assertSee('GD-77')->assertSee('It is mine')
            ->callAction('approve', ['by' => 'Rahim', 'reason' => 'Compared with the GD'], ['id' => 3, 'number' => '356938035643809'])->assertHasNoErrors()
            ->callAction('dismiss', ['by' => 'Rahim', 'reason' => 'No proof'], ['id' => 8])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'reports/decide') && data_get($r->data(), 'yes') === true && data_get($r->data(), 'id') === 3);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'reports/objection') && data_get($r->data(), 'yes') === false);
        Livewire::test(Customers::class, ['record' => $id])->assertOk()->assertSee('Demo mobile shop')->assertSee('7 / 15');
        Livewire::test(SourcedLists::class, ['record' => $id])->assertOk()->assertDontSee('Farmers');
        $menu = collect(SoftwareResource::getRecordSubNavigation(Livewire::test(Overview::class, ['record' => $id])->assertOk()->instance()))->map(fn (NavigationItem $i) => $i->getLabel());
        $this->assertSame([], array_diff(['Prices', 'Lists', 'Phone reports', 'Customers', 'Settings'], $menu->all()));
    }

    public function test_the_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $product = $this->product();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'both')->where('license_months', 1)->update(['price_bdt' => 777]);
        (require database_path('migrations/2026_12_29_100000_gadget_tool_product.php'))->up();
        $this->assertSame([10, 1, 'Mine'], [$product->plans()->count(), $product->plans()->where('price_bdt', 777)->count(), $product->fresh()->tagline['en']]);
    }
}
