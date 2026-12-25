<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Branding;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Pharmacy Counter lets everything of its look be chosen: titles, a ready theme or two colours, a font for each language and the icon of a phone. */
class PharmacyBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-pharmacy';

    /** @var array<string, mixed> */
    private array $face = [
        'name' => 'ফার্মেসি কাউন্টার', 'name_en' => 'Pharmacy Counter', 'title' => null, 'title_en' => null, 'main' => '#007A5E', 'accent' => '#007A5E', 'font' => 'anek', 'font_en' => 'anek',
        'mark' => 'https://geckox.test/pharmacy/mark/{main}.svg', 'pictures' => ['light' => null, 'dark' => null, 'icon' => null, 'favicon' => null, 'mail' => null, 'app' => null, 'mark' => 'https://geckox.test/pharmacy/mark/007a5e.svg'], 'before' => null,
        'themes' => [['name' => 'River blue', 'main' => '#1B5E94', 'accent' => '#0B6E7A']], 'fonts' => ['anek' => 'Anek Bangla', 'baloo' => 'Baloo Da 2'], 'fonts_en' => ['anek' => 'Anek', 'inter' => 'Inter'],
        'font_files' => ['bn' => ['baloo' => 'https://geckox.test/pharmacy/build/fonts/baloo.woff2'], 'en' => ['inter' => 'https://geckox.test/pharmacy/build/fonts/inter.woff2']],
        'colours' => ['main' => '#007A5E', 'accent' => '#007A5E', 'deep' => '#14211F', 'ground' => '#EEF2F1', 'ink' => '#14211F'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL.'.url' => 'https://geckox.test/pharmacy', 'tools.'.self::TOOL.'.secret' => 'test-secret-of-pharmacy-0123456789abc']);
        Http::preventStrayRequests();
        Http::fake(['https://geckox.test/pharmacy/site/*' => function (Request $request) {
            if (str_ends_with($request->url(), '/admin/branding/save')) {
                $sent = $request->data();
                $this->face = ['colours' => ['main' => $sent['main'], 'accent' => $sent['accent']] + $this->face['colours'], 'pictures' => ['mark' => 'https://geckox.test/pharmacy/mark/'.strtolower(substr($sent['main'], 1)).'.svg'] + $this->face['pictures']]
                    + array_intersect_key($sent, $this->face) + $this->face;
            }

            return Http::response($this->face);
        }]);
    }

    private function page(): Testable
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return Livewire::test(Branding::class, ['record' => (string) Product::where('license_product_code', self::TOOL)->sole()->getRouteKey()]);
    }

    public function test_one_click_fills_in_both_colours_and_the_preview_follows(): void
    {
        $page = $this->page()->assertFormSet(['title' => null, 'font' => 'anek', 'font_en' => 'anek'])->assertDontSee('Font of the store')->assertSee('Dark theme')->assertDontSee('Side menu');
        $page->call('theme', 0)->assertFormSet(['main' => '#1B5E94', 'accent' => '#0B6E7A'])->assertSee('mark/1B5E94.svg', false);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'save'));
    }

    public function test_saving_reaches_the_sign_in_page_at_once_and_no_other_site(): void
    {
        $page = $this->page()->fillForm(['title' => 'দোকানের খাতা', 'title_en' => 'Shop book', 'main' => '#1B5E94', 'accent' => '#8A3A74', 'font' => 'baloo', 'font_en' => 'inter']);
        $page->assertSee('fonts/baloo.woff2', false)->assertSee('fonts/inter.woff2', false)->assertSee('দোকানের খাতা')->set('app', 'cG5n');
        $page->callAction('save', ['reason' => 'A look of its own'])->assertHasNoFormErrors()->assertNotified('Everybody sees it now')->assertFormSet(['title_en' => 'Shop book', 'main' => '#1B5E94', 'font_en' => 'inter']);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/admin/branding/save') && $request['title'] === 'দোকানের খাতা' && $request['accent'] === '#8A3A74' && $request['font'] === 'baloo' && $request['pictures']['app'] === 'cG5n');
        auth()->logout();
        $this->app->forgetScopedInstances();
        $this->get('/login?lang=en&tool='.self::TOOL)->assertOk()->assertSee('Shop book</title>', false)->assertSee('#1B5E94')->assertSee('mark/1b5e94.svg');
        $this->app->forgetScopedInstances();
        $this->get('/login?lang=en')->assertOk()->assertDontSee('Shop book')->assertDontSee('#1B5E94');
        $this->get('/login?lang=en&tool=geckox-salon')->assertOk()->assertDontSee('Shop book')->assertDontSee('#1B5E94');
    }
}
