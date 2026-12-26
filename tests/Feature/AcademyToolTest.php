<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Settings;
use App\Models\License;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\OnlineTools;
use App\Support\Menu;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** School, Madrasa & Coaching: its pages and packages, its settings, and one owner with several licences. */
class AcademyToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-academy';

    private const PAGES = ['kindergarten-software' => 'kg', 'school-management-software' => 'school', 'madrasa-management-software' => 'madrasa', 'coaching-management-software' => 'coaching'];

    private function product(): Product
    {
        return Product::where('license_product_code', self::TOOL)->sole();
    }

    private function open(): Product
    {
        $product = $this->product();
        $product->forceFill(['is_active' => true])->saveQuietly();
        Page::whereIn('slug', array_keys(self::PAGES))->update(['status' => 'published']);
        Menu::flush();

        return $product;
    }

    public function test_it_is_hidden_at_first(): void
    {
        $this->assertFalse($this->product()->is_active);
        foreach (['school-madrasa-coaching-software', ...array_keys(self::PAGES)] as $slug) {
            $this->get("/$slug")->assertNotFound();
        }
        $this->assertSame([108, 4], [Plan::where('product_id', $this->product()->id)->where('is_trial', false)->count(), Plan::where('product_id', $this->product()->id)->where('is_trial', true)->count()]);
    }

    public function test_every_picture_exists(): void
    {
        $product = $this->product();
        preg_match_all('#/images/tools/[\w/-]+\.(?:jpg|svg)#', stripslashes(json_encode([$product->landing, $product->cover, $product->logo, Page::whereIn('slug', array_keys(self::PAGES))->pluck('blocks')])), $pictures);
        $this->assertGreaterThan(5, count($pictures[0]));
        foreach ($pictures[0] as $picture) {
            $this->assertFileExists(public_path($picture));
        }
    }

    public function test_the_product_page_shows_one_kind_and_size_at_a_time(): void
    {
        $product = $this->open();
        $link = fn (string $code) => route('checkout.show', $product->plans()->where(['license_plan' => $code, 'license_months' => 1])->sole());
        $this->get('/school-madrasa-coaching-software?lang=bn')->assertOk()->assertSee('স্কুল, মাদ্রাসা ও কোচিং')->assertSee($link('school-both-m'), false)->assertDontSee($link('madrasa-both-m'), false)->assertDontSee('লাইসেন্স কী');
        $this->get('/school-madrasa-coaching-software?kind=madrasa&size=l')->assertOk()->assertSee($link('madrasa-web-l'), false)->assertDontSee($link('school-both-m'), false);
    }

    public function test_each_kind_has_a_page_with_only_its_own_packages(): void
    {
        $product = $this->open();
        foreach (self::PAGES as $slug => $kind) {
            $plans = $product->plans()->where('license_months', 1)->where('license_plan', 'like', '%-both-m')->get()->keyBy('license_plan');
            $trial = $product->plans()->where(['is_trial' => true, 'license_plan' => "$kind-both-m"])->sole();
            foreach (['bn', 'en'] as $locale) {
                $page = $this->get("/$slug?lang=$locale")->assertOk()->assertSee(route('checkout.show', $plans["$kind-both-m"]), false)->assertSee(route('checkout.show', $trial), false);
                foreach (array_diff(self::PAGES, [$kind]) as $other) {
                    $page->assertDontSee(route('checkout.show', $plans["$other-both-m"]).'"', false);
                }
            }
        }
    }

    public function test_the_tool_gets_every_licence_and_can_open_the_packages_of_one(): void
    {
        $product = $this->open();
        $user = User::factory()->create();
        $make = fn (string $id, string $plan, string $status = 'active') => License::create(['license_id' => $id, 'user_id' => $user->id, 'product_code' => self::TOOL, 'plan_code' => $plan, 'type' => 'subscription', 'status' => $status,
            'issued_at' => now(), 'expires_at' => now()->addMonth(), 'synced_at' => now()]);
        $make('LIC-A', 'school-both-m');
        $make('LIC-B', 'coaching-web-s');
        $tools = app(OnlineTools::class);
        $this->assertSame(['LIC-A', 'LIC-B'], array_column($tools->licenses(self::TOOL, $user)['licenses'], 'license'));
        $this->assertSame([], $tools->licenses('geckox-resto', $user));
        $this->actingAs($user);
        $this->assertStringContainsString('LIC-B', $this->get(route('tools.plans', ['tool' => self::TOOL, 'license' => 'LIC-B']))->headers->get('Location'));
        $this->get(route('tools.plans', ['tool' => self::TOOL, 'new_license' => 1]))->assertRedirect($product->url().'#pricing');
    }

    public function test_the_settings_are_kept_by_the_tool(): void
    {
        config(['tools.'.self::TOOL.'.secret' => 'academy-secret']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Http::fake(fn () => Http::response(['ok' => true, 'providers' => [], 'settings' => ['support_whatsapp' => null, 'help_video' => null, 'warn_days' => 7, 'referral_percent' => 10, 'kind_kg' => true, 'kind_school' => true, 'kind_madrasa' => true, 'kind_coaching' => true,
            'readmission_words' => 'a', 'readmission_text' => 'b', 'teacher_text' => 'c', 'extra_most' => 40, 'extra_classes' => 12, 'extra_metro' => 300, 'extra_district' => 200, 'extra_other' => 150, 'extra_teacher' => 90]]));
        Livewire::test(Settings::class, ['record' => $this->product()->id])->assertOk()->assertSee('Kinds of institutes')->assertDontSee('Test the connection')
            ->set('data.kind_coaching', false)->callAction('save', ['reason' => 'Closed'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings.kind_coaching') === false && data_get($r->data(), 'settings.extra_most') === 40);
    }

    public function test_the_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $product = $this->product();
        Page::where('slug', 'kindergarten-software')->sole()->update(['title' => ['en' => 'Mine', 'bn' => 'আমার']]);
        Plan::where(['product_id' => $product->id, 'license_plan' => 'kg-both-m', 'license_months' => 1])->update(['price_bdt' => 777]);
        (require database_path('migrations/2026_12_31_100000_academy_tool_product.php'))->up();
        $this->assertSame([112, 1, 'Mine'], [$product->plans()->count(), $product->plans()->where('price_bdt', 777)->count(), Page::where('slug', 'kindergarten-software')->sole()->title['en']]);
    }
}
