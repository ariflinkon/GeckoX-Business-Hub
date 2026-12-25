<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\CountryRules;
use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\DiagnosticSettingsForm;
use App\Filament\Resources\Software\Pages\EditProject;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\PriceTable;
use App\Filament\Resources\Software\Pages\Settings;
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

/** Diagnostic & Clinic: its product page, the one table of prices, the rules of the country, its lists and the covered support view. */
class DiagnosticToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-diag';

    private const FORMULA = ['key' => 'ldl', 'name' => 'LDL', 'version' => 1, 'source' => null, 'approved_by' => null, 'approved_on' => null];

    private function product(): Product
    {
        return Product::where('license_product_code', self::TOOL)->sole();
    }

    private function admin(): void
    {
        config(['tools.'.self::TOOL.'.secret' => 'diag-secret']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Http::fake(function (Request $r) {
            $path = parse_url($r->url(), PHP_URL_PATH);

            return Http::response(['ok' => true] + match (true) {
                str_ends_with($path, 'customer/logs') => ['name' => 'Demo centre', 'until' => now()->addDay()->toIso8601String(), 'parts' => [['title' => 'Bills', 'columns' => ['No', 'Patient'], 'rows' => [['A-1', '•••']]]]],
                str_contains($path, 'settings') => ['providers' => [], 'settings' => ['support_phone' => '01000000000', 'formulas' => [self::FORMULA], 'tests' => [], 'machines' => [], 'rules_now' => ['referral' => ['allowed' => true, 'version' => 1]], 'rules' => []]],
                str_ends_with($path, 'overview') => ['states' => ['active' => 2], 'facts' => [['Last backup', 'Never', 'Set BACKUP_KEY', 'danger']], 'daily' => ['columns' => ['Centres at work', 'Bills'], 'rows' => [['2026-12-24', 1, 9]]], 'missing' => ['BACKUP_KEY'], 'alarms' => []],
                default => [],
            });
        });
    }

    public function test_it_is_hidden_and_not_on_sale_until_an_administrator_sets_a_price(): void
    {
        $product = $this->product();
        $this->assertSame([false, 'diagnostic-clinic-software'], [$product->is_active, $product->slug]);
        $this->get('/diagnostic-clinic-software')->assertNotFound();
        $paid = Plan::where('product_id', $product->id)->where('is_trial', false)->get();
        $this->assertSame([27, 0.0, false], [$paid->count(), (float) $paid->max('price_bdt'), $paid->contains('is_active', true)]);
        $this->assertSame(9, $paid->pluck('license_plan')->unique()->count());
        $this->assertSame('both-m', $product->activePlans()->sole()->license_plan);
    }

    public function test_the_page_shows_real_screens_and_the_small_calculator(): void
    {
        $product = $this->product();
        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $this->assertContains('/diagnostic-clinic-software', array_column(ProductMenu::rows('products'), 'url'));
        $page = $this->get('/diagnostic-clinic-software?lang=bn')->assertOk()->assertSee('https://geckox.net/diagnostic-demo/demo', false)->assertSee('একটা টেস্টে আসলে কত থাকে?')->assertSee('id="tp-kit"', false)->assertDontSee('১০০%');
        $this->assertSame(2, substr_count($page->getContent(), 'href="https://geckox.net/diagnostic-demo/demo"'), 'Both doors to the demo centre are on the page.');
        foreach (['bill', 'path', 'rack', 'report', 'profit'] as $picture) {
            $page->assertSee('/images/tools/'.self::TOOL."/$picture.jpg", false);
            $this->assertFileExists(public_path('images/tools/'.self::TOOL."/$picture.jpg"));
        }
        $this->get('/diagnostic-clinic-software?lang=en')->assertOk()->assertSee('What does one test really leave you?')->assertDontSee('diagnostic.');
    }

    public function test_the_form_keeps_the_pictures_of_the_page_and_puts_it_on_sale(): void
    {
        $this->admin();
        $product = $this->product();
        $pictures = fn (array $landing) => collect($landing)->flatMap(fn ($b) => [$b['data']['image'] ?? null, ...array_column($b['data']['images'] ?? [], 'image')])->filter()->values()->all();
        $before = $pictures($product->landing);
        Livewire::test(EditProject::class, ['record' => $product->id])->fillForm(['is_active' => true])->call('save')->assertHasNoFormErrors();
        $product->refresh();
        $this->assertTrue($product->is_active);
        $this->assertEqualsCanonicalizing(array_map(fn ($p) => '/images/tools/'.self::TOOL."/$p.jpg", ['bill', 'path', 'rack', 'report', 'profit']), $before);
        $this->assertSame($before, $pictures($product->landing));
        $this->get('/diagnostic-clinic-software')->assertOk()->assertSee('/images/tools/'.self::TOOL.'/rack.jpg', false);
    }

    public function test_the_form_of_every_tool_with_built_in_pictures_can_be_saved(): void
    {
        $this->admin();
        foreach (Product::where('landing', 'like', '%images%tools%')->get() as $product) {
            Livewire::test(EditProject::class, ['record' => $product->id])->call('save')->assertHasNoFormErrors();
        }
    }

    public function test_all_prices_stand_in_one_table_and_an_empty_one_is_off_sale(): void
    {
        $this->admin();
        $product = $this->product();
        $of = fn (int $months) => Plan::where('product_id', $product->id)->where('license_plan', 'diagnostic-m')->where('license_months', $months)->sole();
        $table = Livewire::test(PriceTable::class, ['record' => $product->id]);
        $table->set("data.p{$of(1)->id}", '1234')->set("data.p{$of(12)->id}", '12000.50')->callAction('save', ['reason' => 'First prices'])->assertHasNoErrors();
        $this->assertSame([[1234.0, true], [0.0, false], [12000.5, true]], array_map(fn ($m) => [(float) $of($m)->price_bdt, $of($m)->is_active], [1, 6, 12]));
        $this->assertSame('First prices', ToolAudit::latest('id')->first()->reason);
        Livewire::test(PriceTable::class, ['record' => $product->id])->set("data.p{$of(1)->id}", null)->callAction('save', ['reason' => 'Off sale'])->assertHasNoErrors();
        $this->assertFalse($of(1)->is_active);
        $this->assertTrue(Plan::where('product_id', $product->id)->where('is_trial', true)->sole()->is_active);
    }

    public function test_a_rule_goes_out_with_its_day_and_source(): void
    {
        $this->admin();
        $page = Livewire::test(CountryRules::class, ['record' => $this->product()->id])->assertOk()->assertSee('Referral fees');
        $starts = today('Asia/Dhaka')->addMonth()->format('Y-m-d');
        $page->callAction('addRule', ['key' => 'referral', 'allowed' => false, 'starts_on' => $starts, 'note' => 'নমুনা নোটিশ', 'source' => 'Demo order', 'reason' => 'New order'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings.rule.key') === 'referral' && data_get($r->data(), 'settings.rule.starts_on') === $starts && data_get($r->data(), 'settings.rule.value') === ['allowed' => false]);
        $page->callAction('addRule', ['key' => 'referral', 'allowed' => true, 'starts_on' => today('Asia/Dhaka')->subDay()->format('Y-m-d'), 'note' => 'x', 'source' => 'x', 'reason' => 'Too late'])->assertHasErrors();
    }

    public function test_settings_keep_the_formula_they_belong_to(): void
    {
        $this->admin();
        $page = Livewire::test(Settings::class, ['record' => $this->product()->id])->assertOk()->assertSee('Formulas')->assertDontSee('Test the connection');
        $row = array_key_first($page->get('data.formulas'));
        $page->set("data.formulas.$row.approved_by", 'Demo consultant')->callAction('save', ['reason' => 'Approved'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings.formulas.0.key') === 'ldl' && data_get($r->data(), 'settings.formulas.0.approved_by') === 'Demo consultant');
        $this->assertSame([['decimals' => 0, 'code' => 'x', 'name' => 'X', 'kind' => 'number']], DiagnosticSettingsForm::values(['tests' => [['code' => 'x', 'name' => 'X', 'minutes' => '30', 'fields' => [['code' => 'x', 'name' => 'X', 'kind' => 'number', 'unit' => '', 'decimals' => '0']]]]])['tests'][0]['fields']);
    }

    public function test_support_sees_a_covered_view_and_the_menu_has_the_pages(): void
    {
        $this->admin();
        $menu = fn (string $code) => collect(SoftwareResource::getRecordSubNavigation(Livewire::test(Overview::class, ['record' => Product::where('license_product_code', $code)->sole()->id])->instance()))->map(fn (NavigationItem $i) => $i->getLabel());
        $this->assertTrue($menu(self::TOOL)->contains('Prices') && $menu(self::TOOL)->contains('Rules'));
        $this->assertFalse($menu('geckox-pharmacy')->contains('Prices') || $menu('geckox-pharmacy')->contains('Rules'));
        $page = Livewire::test(Customers::class, ['record' => $this->product()->id]);
        (new \ReflectionMethod(Customers::class, 'openLogs'))->invoke($page->instance(), ['id' => 5, 'name' => 'Demo centre'], 'They asked');
        $this->assertSame('Bills', $page->instance()->support['parts'][0]['title']);
        $html = view('filament.pages.software.diagnostic.support', ['support' => $page->instance()->support])->render();
        $this->assertStringContainsString('•••', $html);
    }

    public function test_the_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $migration = require database_path('migrations/2026_12_24_400000_diagnostic_tool_product.php');
        $product = $this->product();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'both-l')->update(['price_bdt' => 777, 'is_active' => true]);
        $migration->up();
        $plans = Plan::where('product_id', $product->id);
        $this->assertSame([28, 3], [(clone $plans)->count(), (clone $plans)->where('price_bdt', 777)->where('is_active', true)->count()]);
        $this->assertSame('Mine', $product->fresh()->tagline['en']);
    }

    public function test_no_message_of_a_centre_may_leave_through_this_website(): void
    {
        $this->assertEmpty(config('tools.'.self::TOOL.'.messages'));
        $this->assertEmpty(config('tools.'.self::TOOL.'.apps'));
    }
}
