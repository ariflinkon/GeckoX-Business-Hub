<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Branding;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Every online tool has the same Branding page, and what is chosen for one shows on the way into that one only. */
class ToolLookTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** @return array<string, array{string}> */
    public static function tools(): array
    {
        $codes = array_keys(require __DIR__.'/../../config/tools.php');

        return array_combine($codes, array_map(fn (string $code): array => [$code], $codes));
    }

    #[DataProvider('tools')]
    public function test_the_whole_look_is_chosen_on_its_page(string $tool): void
    {
        $own = config("tools.$tool.face");
        $this->assertStringNotContainsStringIgnoringCase('gecko', $own['name'].$own['name_en']);
        config(["tools.$tool.url" => 'https://geckox.test/one', "tools.$tool.secret" => 'test-secret-0123456789abcdef0123456789']);
        $face = ['name' => $own['name'], 'name_en' => $own['name_en'], 'title' => null, 'title_en' => null, 'main' => $own['colours']['main'], 'accent' => $own['colours']['accent'], 'font' => 'own', 'font_en' => 'own', 'before' => null,
            'fonts' => ['own' => 'Its own', 'baloo' => 'Baloo Da 2'], 'fonts_en' => ['own' => 'Its own', 'inter' => 'Inter'], 'themes' => [['name' => 'River blue', 'main' => '#1D4E7E', 'accent' => '#FFD166']],
            'mark' => 'https://geckox.test/one/brand-mark/{main}-{accent}.svg', 'pictures' => array_fill_keys(['light', 'dark', 'icon', 'favicon', 'mail', 'app', 'mark'], null), 'colours' => $own['colours']];
        Http::preventStrayRequests();
        Http::fake(['https://geckox.test/one/site/*' => function (Request $request) use (&$face) {
            if (str_ends_with($request->url(), '/admin/branding/save')) {
                $face = ['colours' => ['main' => $request['main'], 'accent' => $request['accent']] + $face['colours']] + array_intersect_key($request->data(), array_flip(['name', 'name_en', 'title', 'title_en', 'main', 'accent', 'font', 'font_en'])) + $face;
            }

            return Http::response($face);
        }]);
        $product = Product::where('license_product_code', $tool)->sole();
        $called = $product->getAttributes()['name'];
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(Branding::class, ['record' => (string) $product->getRouteKey()])->assertSee('River blue')->call('theme', 0)->assertFormSet(['main' => '#1D4E7E', 'accent' => '#FFD166'])->assertSee('brand-mark/1D4E7E-FFD166.svg', false)
            ->fillForm(['title' => 'ভালো টাইটেল', 'title_en' => 'A good title', 'font' => 'baloo', 'font_en' => 'inter'])->callAction('save', ['reason' => 'A new look'])->assertHasNoFormErrors()->assertNotified('Everybody sees it now');
        // Colours alone do not rename the product.
        $this->assertSame($called, $product->fresh()->getAttributes()['name']);
        auth()->logout();
        $this->app->forgetScopedInstances();
        $this->get("/login?lang=en&tool=$tool")->assertOk()->assertSee('A good title</title>', false)->assertSee('#1D4E7E');
        $this->app->forgetScopedInstances();
        $this->get('/login?lang=en')->assertOk()->assertDontSee('A good title')->assertDontSee('#1D4E7E');
    }
}
