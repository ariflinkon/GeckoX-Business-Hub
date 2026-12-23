<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\AiLog;
use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\GoldRates;
use App\Filament\Resources\Software\Pages\GoldRules;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\Settings as SettingsPage;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductNiche;
use App\Models\ToolAudit;
use App\Models\User;
use App\Support\Menu;
use App\Support\ProductMenu;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** GeckoX Jewellery Shop Manager: its product, niche and packages, how it opens, and its pages in the admin. */
class JewelToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-jewel';

    private const PAGE = '/jewellery-shop-software';

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL.'.url' => 'https://geckox.test/jewel', 'tools.'.self::TOOL.'.secret' => 'jewel-secret']);
        Http::preventStrayRequests();
    }

    public function test_product_is_hidden_until_it_is_switched_on_and_then_stands_under_products(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertSame([false, ltrim(self::PAGE, '/')], [$product->is_active, $product->slug]);
        $this->assertSame('cloud', ProductCategory::find($product->product_category_id)->slug);
        $niche = ProductNiche::find($product->product_niche_id);
        $this->assertSame(['jewellery', 'sparkles', 'জুয়েলারি ও স্বর্ণ', 'Jewellery & gold'], [$niche->slug, $niche->icon, $niche->tr('name', 'bn'), $niche->tr('name', 'en')]);
        $this->get(self::PAGE)->assertNotFound();

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $prices = $product->activePlans()->where('is_trial', false)->orderBy('sort')->get()->groupBy('license_plan')->map(fn ($plans) => $plans->pluck('price_bdt', 'license_months')->map(fn ($p) => (int) $p)->all())->all();
        $this->assertSame(['starter' => [1 => 599, 6 => 3199, 12 => 5990], 'pro' => [1 => 1299, 6 => 6999, 12 => 12990], 'business' => [1 => 2999, 6 => 15999, 12 => 29990]], $prices);
        $this->assertSame('pro', $product->activePlans()->where('is_trial', true)->sole()->license_plan);
        $this->assertContains(self::PAGE, array_column(ProductMenu::rows('products'), 'url'));
        $this->assertNotContains(self::PAGE, array_column(ProductMenu::rows('tools'), 'url'));

        $bn = $this->get(self::PAGE.'?lang=bn')->assertOk()->assertSee('উদাহরণ')->assertSee('কারিগরের দুই হিসাব')->assertSee('৳৪৩,৩২৮.২৭')->assertSee('১৪ দিন');
        $en = $this->get(self::PAGE.'?lang=en')->assertOk()->assertSee('Two ledgers: taka and gold')->assertSee('14 days');
        foreach ([$bn, $en] as $page) {
            // Parts that wait for a paid key or a lawyer are promised nowhere, and the trial is never called 7 days.
            foreach (['Gemini', 'বন্ধক', 'pledge', 'saving scheme', 'সঞ্চয় স্কিম', '৭ দিন', '7 days'] as $word) {
                $page->assertDontSee($word);
            }
        }
    }

    public function test_migration_fills_a_shell_of_the_sync_and_keeps_what_an_administrator_typed(): void
    {
        $migration = require database_path('migrations/2026_12_23_500000_jewel_tool_product.php');
        $old = Product::where('license_product_code', self::TOOL)->sole();
        Plan::where('product_id', $old->id)->delete();
        $old->delete();
        $shell = Product::create(['division' => 'technology', 'type' => 'saas', 'source' => 'license', 'name' => ['en' => 'GeckoX Jewellery Shop Manager', 'bn' => 'GeckoX Jewellery Shop Manager'], 'slug' => 'geckox-jewellery-shop-manager',
            'license_product_code' => self::TOOL, 'product_category_id' => ProductCategory::where('slug', 'tools')->sole()->id, 'is_active' => false, 'sort' => 100, 'license_kind' => 'subscription', 'hosting' => 'cloud']);
        $niches = ProductNiche::count();
        $migration->up();
        $migration->up();
        $shell->refresh();
        $this->assertSame([ltrim(self::PAGE, '/'), 'জেকোএক্স স্বর্ণের দোকান ম্যানেজার', false], [$shell->slug, $shell->tr('name', 'bn'), $shell->is_active]);
        $this->assertSame('cloud', ProductCategory::find($shell->product_category_id)->slug);
        $this->assertSame([10, $niches], [Plan::where('product_id', $shell->id)->count(), ProductNiche::count()]);

        $shell->forceFill(['name' => ['en' => 'My name', 'bn' => 'আমার নাম']])->saveQuietly();
        Plan::where('product_id', $shell->id)->where('license_plan', 'pro')->update(['price_bdt' => 777]);
        $migration->up();
        $this->assertSame('My name', $shell->refresh()->tr('name', 'en'));
        $this->assertSame(4, Plan::where('product_id', $shell->id)->where('price_bdt', 777)->count());
    }

    public function test_open_button_asks_the_tool_and_shows_its_three_questions(): void
    {
        Http::fake(['https://geckox.test/jewel/site/setup' => Http::response(['ready' => false, 'member' => false, 'fields' => [
            ['name' => 'kind', 'type' => 'choice', 'label' => 'কী ব্যবসা করেন?', 'value' => 'retail', 'options' => [['value' => 'retail', 'label' => 'খুচরা'], ['value' => 'wholesale', 'label' => 'পাইকারি'], ['value' => 'both', 'label' => 'দুটোই']]],
            ['name' => 'weight', 'type' => 'choice', 'label' => 'ওজন আগে কীভাবে দেখবেন?', 'value' => 'bhori', 'options' => [['value' => 'bhori', 'label' => 'ভরি-আনা'], ['value' => 'gram', 'label' => 'গ্রাম']]],
        ]])]);
        $user = User::factory()->create(['role' => 'customer', 'licenses_synced_at' => now()]);
        $user->licenses()->create(['license_id' => 'LIC-J1', 'product_code' => self::TOOL, 'product_name' => 'GeckoX Jewellery Shop Manager', 'category' => 'cloud', 'type' => 'subscription', 'status' => 'active',
            'plan_code' => 'pro', 'plan_name' => 'Pro', 'issued_at' => now()->subDay(), 'activated_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'max_devices' => 1]);
        $this->actingAs($user)->get('/tools/'.self::TOOL.'/start')->assertOk()->assertSee('কী ব্যবসা করেন?')->assertSee('ভরি-আনা');
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-GX-Signature') && $request['user']['id'] === $user->id);
    }

    // ------------------------------------------------------------------ admin

    /** @return array{0: array<string, mixed>, 1: array{record: int}} the answers of the tool, as the tool itself wrote them, and the product */
    private function panel(array $change = []): array
    {
        $answers = array_replace_recursive(json_decode((string) file_get_contents(base_path('tests/Fixtures/jewel-admin.json')), true), $change);
        Http::fake(function (Request $r) use ($answers) {
            $path = str($r->url())->after('/site/admin/')->toString();

            return Http::response($answers[$path] ?? $answers[str($path)->before('/')->toString()]);
        });
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return [$answers, ['record' => Product::where('license_product_code', self::TOOL)->sole()->id]];
    }

    /** @return array<string, mixed> */
    private function lastSent(string $path): array
    {
        return json_decode(Http::recorded(fn (Request $r) => str_ends_with($r->url(), $path))->last()[0]->body(), true);
    }

    public function test_overview_and_customers_show_pieces_and_staff(): void
    {
        [$answers, $record] = $this->panel();
        Livewire::test(Overview::class, $record)->assertSee('Memos this month')->assertSee('Current rate')->assertDontSee('AI cost');
        $id = $answers['customers']['items'][0]['id'];
        Livewire::test(Customers::class, $record)->assertSee('Pieces')->assertSee('1 / no limit')->assertSee('0 / 30')->assertDontSee('Voice min')->mountTableAction('details', $id)->assertMountedActionModalSee('Tagged pieces in stock');
        $this->get(AiLog::getUrl($record))->assertForbidden();
        // The desk belongs to this product only.
        $other = Product::where('license_product_code', 'geckox-rent')->sole();
        $this->get(GoldRates::getUrl(['record' => $other->id]))->assertForbidden();
        $this->get(GoldRates::getUrl($record))->assertOk()->assertSee('Rules');
    }

    public function test_a_notice_is_entered_once_with_the_change_in_sight_and_sent_in_dhaka_time(): void
    {
        [$answers, $record] = $this->panel();
        $page = Livewire::test(GoldRates::class, $record)->assertSee('200,504')->assertSee('Waits for its time')->mountAction('notice')
            ->fillForm(['starts_at' => '2026-12-23 11:30', 'source' => 'BAJUS notice', 'reason' => 'New notice', 'lines' => [0 => '17,30']]);
        $page->callMountedAction()->assertHasActionErrors(['lines.0', 'compared']);
        $page->fillForm(['lines' => [0 => '27190']])->assertMountedActionModalSee('This is a large change');
        $page->fillForm(['lines' => [0 => '17300', 1 => '16525']])->assertMountedActionModalSee('201,787')->assertMountedActionModalDontSee('This is a large change')
            ->fillForm(['compared' => true])->callMountedAction()->assertHasNoActionErrors()->assertNotified('Every shop gets this rate');
        $sent = $this->lastSent('rates/save');
        $this->assertSame(['gold:22' => '17300', 'gold:21' => '16525'], $sent['lines']);
        $this->assertSame(['2026-12-23 11:30', 'BAJUS notice', 'New notice'], [$sent['starts_at'], $sent['source'], $sent['reason']]);
        $set = $answers['rates']['sets'][0];
        Livewire::test(GoldRates::class, $record)->callAction(TestAction::make('cancelRate')->arguments(['id' => $set['id'], 'source' => $set['source']]), ['reason' => 'Typed wrong'])->assertNotified('The notice was cancelled');
        $this->assertSame($set['id'], $this->lastSent('rates/cancel')['id']);
        $this->assertSame(['rates/save', 'rates/cancel'], ToolAudit::orderBy('id')->pluck('action')->all());
    }

    public function test_what_an_automatic_source_announced_waits_in_the_form_until_somebody_compared_it(): void
    {
        [, $record] = $this->panel(['rates' => ['proposal' => ['starts_at' => '2026-12-23T05:30:00Z', 'source' => 'A feed', 'lines' => ['gold:22' => 1730000]]]]);
        Livewire::test(GoldRates::class, $record)->mountAction('notice')->assertSchemaStateSet(['source' => 'A feed', 'lines.0' => '17300'])
            ->fillForm(['reason' => 'New notice'])->callMountedAction()->assertHasActionErrors(['compared']);
    }

    public function test_rules_are_added_confirmed_and_removed_with_a_reason(): void
    {
        [$answers, $record] = $this->panel();
        $rule = $answers['settings']['settings']['rules'][0];
        $page = Livewire::test(GoldRules::class, $record)->assertSee('Minimum making charge')->assertSee('8%')->assertSee('Confirm');
        $page->callAction(TestAction::make('confirmRule')->arguments(['id' => $rule['id'], 'name' => $rule['name']]), ['reason' => 'Seen the notice'])->assertNotified('The rule is confirmed');
        $this->assertSame([$rule['id']], $this->lastSent('settings/save')['settings']['confirm']);
        $page->callAction('addRule', ['kind' => 'making_min', 'metal' => 'gold', 'value' => '9', 'from' => '2027-01-01 00:00', 'source_bn' => 'বাজুসের বিজ্ঞপ্তি', 'source_en' => 'BAJUS notice', 'reason' => 'New rule'])->assertHasNoActionErrors();
        $this->assertSame(['kind' => 'making_min', 'metal' => 'gold', 'value' => '9', 'from' => '2027-01-01 00:00', 'source_bn' => 'বাজুসের বিজ্ঞপ্তি', 'source_en' => 'BAJUS notice'], $this->lastSent('settings/save')['settings']['add']);
        $page->callAction(TestAction::make('removeRule')->arguments(['id' => $rule['id'], 'name' => $rule['name']]), ['reason' => 'Wrong date'])->assertNotified('The rule is removed');
    }

    public function test_the_legal_lock_needs_a_lawyer_and_a_date(): void
    {
        [, $record] = $this->panel();
        $page = Livewire::test(SettingsPage::class, $record)->assertSee('Legal lock')->assertDontSee('Voice notes')->assertDontSee('Rent rules');
        $page->fillForm(['legal' => ['pawn_ledger' => ['open' => true]]])->mountAction('save')->assertHasFormErrors(['legal.pawn_ledger.lawyer', 'legal.pawn_ledger.dated']);
        $this->assertSame(0, ToolAudit::count());
        Livewire::test(SettingsPage::class, $record)->fillForm(['message_limits' => ['person_day' => 2, 'company_day' => 200], 'messages_on' => false])->callAction('save', ['reason' => 'Fewer messages'])->assertNotified('Saved');
        $sent = $this->lastSent('settings/save')['settings'];
        $this->assertSame([false, 2, false], [$sent['messages_on'], $sent['message_limits']['person_day'], $sent['legal']['pawn_ledger']['open']]);
    }
}
