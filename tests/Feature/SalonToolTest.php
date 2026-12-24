<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Branding;
use App\Models\License;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\OnlineTools;
use App\Support\Menu;
use App\Support\ProductMenu;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Salon & Parlour: its product, its own look and the channels it may not use. */
class SalonToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-salon';

    private const SECRET = 'test-secret-of-salon-0123456789abcdef';

    private const FACE = ['name' => 'সেলুন ও পার্লার', 'name_en' => 'Salon & Parlour', 'pictures' => ['light' => null, 'dark' => null, 'icon' => null, 'favicon' => null, 'mail' => null], 'colours' => ['main' => '#6B1F3D', 'accent' => '#B4654A', 'deep' => '#4A1229', 'ground' => '#FAF7F8', 'ink' => '#241A1E']];

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL.'.url' => 'https://geckox.test/salon', 'tools.'.self::TOOL.'.secret' => self::SECRET]);
        Http::preventStrayRequests();
        Http::fake(['https://geckox.test/salon/site/*' => fn (Request $request) => Http::response(match (true) {
            str_ends_with($request->url(), '/face') => self::FACE,
            str_ends_with($request->url(), '/admin/branding/save') => ['main' => $request['main'], 'before' => null, 'colours' => ['main' => $request['main']] + self::FACE['colours']] + self::FACE,
            str_ends_with($request->url(), '/admin/branding') => self::FACE + ['main' => '#6B1F3D', 'before' => null],
            str_ends_with($request->url(), '/setup') => ['ready' => false, 'member' => false, 'fields' => []],
            default => ['ok' => true],
        })]);
    }

    public function test_product_is_hidden_until_it_is_switched_on_and_then_stands_under_products(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertSame([false, 'salon-parlour-software', 'beauty'], [$product->is_active, $product->slug, $product->niche->slug]);
        $this->get('/salon-parlour-software')->assertNotFound();

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $paid = $product->activePlans()->where('is_trial', false)->get();
        $this->assertSame([1, 6, 12], $paid->pluck('license_months')->unique()->sort()->values()->all());
        $this->assertSame(9, $paid->count());
        $this->assertSame('pro', $product->activePlans()->where('is_trial', true)->sole()->license_plan);
        $this->assertContains('/salon-parlour-software', array_column(ProductMenu::rows('products'), 'url'));
        $this->get('/salon-parlour-software?lang=bn')->assertOk()->assertSee('সেলুন ও পার্লার')->assertSee('/tools/'.self::TOOL.'/start', false)->assertDontSee('SMS');
        $this->get('/salon-parlour-software?lang=en')->assertOk()->assertSee('Up to 12 staff');
    }

    public function test_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        Plan::where('product_id', $product->id)->where('license_plan', 'pro')->update(['price_bdt' => 777]);
        (require database_path('migrations/2026_12_24_300000_salon_tool_product.php'))->up();
        $this->assertSame([10, 4], [Plan::where('product_id', $product->id)->count(), Plan::where('product_id', $product->id)->where('price_bdt', 777)->count()]);
    }

    public function test_sign_in_wears_the_look_of_the_tool(): void
    {
        Product::where('license_product_code', self::TOOL)->sole()->update(['is_active' => true]);
        $this->assertFileExists(public_path('images/tools/'.self::TOOL.'.svg'));
        $this->get('/login?lang=en&tool='.self::TOOL)->assertOk()->assertSee('Salon &amp; Parlour', false)->assertSee('#6B1F3D')->assertDontSee('GeckoX');
    }

    public function test_an_administrator_changes_the_main_colour(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $page = Livewire::test(Branding::class, ['record' => (string) $product->getRouteKey()])->assertFormSet(['main' => '#6B1F3D']);
        $page->fillForm(['main' => 'red'])->mountAction('save')->assertHasFormErrors(['main']);
        $page->fillForm(['main' => '#123456'])->assertSee('#123456')->callAction('save', ['reason' => 'Another colour'])->assertHasNoFormErrors()->assertNotified('Everybody sees it now')->assertFormSet(['main' => '#123456']);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/admin/branding/save') && $request['main'] === '#123456');
    }

    public function test_sms_and_whatsapp_never_leave_from_the_phones_of_this_website(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        License::create(['user_id' => $user->id, 'license_id' => 'LIC-S1', 'product_code' => self::TOOL, 'product_name' => 'Salon & Parlour', 'type' => 'subscription', 'status' => 'active',
            'plan_code' => 'pro', 'plan_name' => 'Pro', 'issued_at' => now(), 'activated_at' => now(), 'expires_at' => now()->addMonth(), 'synced_at' => now()]);
        $user->forceFill(['licenses_synced_at' => now()])->save();
        $path = '/api/tools/'.self::TOOL.'/messages';
        foreach (['sms', 'whatsapp'] as $channel) {
            $body = json_encode(['user' => $user->id, 'license' => 'LIC-S1', 'messages' => [['id' => (string) Str::uuid(), 'channel' => $channel, 'to' => '01700000009', 'body' => 'Hello']]]);
            $time = (string) time();
            $this->call('POST', $path, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_GX_TIMESTAMP' => $time, 'HTTP_X_GX_SIGNATURE' => OnlineTools::signature(self::SECRET, 'tool-to-site', $path, $time, $body)], content: $body)
                ->assertOk()->assertJsonPath('messages.0.reason', 'CHANNEL_OFF');
        }
    }
}
