<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\AppearanceSettings;
use App\Models\User;
use App\Services\FontKit;
use App\Services\ToolFonts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class FontsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected int $toolStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();
        config(['geckox.font_dir' => 'fonts/gx-test']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path(FontKit::dir()));
        parent::tearDown();
    }

    protected function fakeGoogle(): void
    {
        $css = fn (string $f) => implode("\n", array_map(fn ($s) => "/* $s */\n@font-face {\n  font-family: '$f';\n  font-weight: 400 700;\n  src: url(https://fonts.gstatic.com/".md5($f.$s).".woff2) format('woff2');\n  unicode-range: U+0000-00FF;\n}", ['cyrillic', 'latin-ext', 'latin', 'bengali']));
        Http::fake([
            'fonts.googleapis.com/*' => fn ($r) => Http::response($css(str_replace('+', ' ', explode(':', explode('family=', $r->url())[1])[0])), 200),
            'https://geckox.test/travel/site/fonts' => fn () => Http::response(['ok' => true], $this->toolStatus),
            'fonts.gstatic.com/*' => Http::response('wOF2'.str_repeat('x', 200), 200),
        ]);
    }

    public function test_default_fonts_are_modern_and_not_hind_siliguri(): void
    {
        $this->assertNotSame('Hind Siliguri', setting('theme.font_body_bn'));
        $this->assertNotSame('Hind Siliguri', setting('theme.font_display_bn'));
    }

    public function test_fonts_are_self_hosted_after_a_build(): void
    {
        $this->fakeGoogle();
        $this->assertNull(app(FontKit::class)->rebuild());

        $html = $this->get('/?lang=bn')->assertOk()->getContent();
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringContainsString("font-family:'".setting('theme.font_body_bn')."'", $html);
        $this->assertStringContainsString('rel="preload"', $html);
        $this->assertStringNotContainsString('cyrillic', setting('theme.font_faces'));
        // Bangla fonts carry only the Bengali subset; Latin comes from the English font.
        $this->assertSame(1, substr_count(setting('theme.font_faces'), "font-family:'".setting('theme.font_body_bn')."'"));
    }

    public function test_site_falls_back_to_google_when_the_build_fails(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $this->assertNotNull(app(FontKit::class)->rebuild());
        $this->get('/?lang=en')->assertOk()->assertSee('fonts.googleapis.com', false);
    }

    public function test_saving_appearance_builds_the_fonts(): void
    {
        $this->fakeGoogle();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(AppearanceSettings::class)
            ->set('data.font_body_en', 'Inter')->call('save')->assertHasNoErrors();

        $this->assertSame('Inter', setting('theme.font_body_en'));
        $this->assertContains('Inter', setting('theme.font_families'));
        $this->assertStringContainsString("font-family:'Inter'", setting('theme.font_faces'));
    }

    public function test_the_tools_get_the_fonts_when_they_change_and_once_an_hour(): void
    {
        config(['tools.geckox-travel.url' => 'https://geckox.test/travel', 'tools.geckox-travel.secret' => 'travel-secret']);
        $this->fakeGoogle();
        $this->assertNull(app(ToolFonts::class)->fonts());
        $this->artisan('geckox:tool-fonts')->assertSuccessful();
        Http::assertNothingSent();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $page = Livewire::test(AppearanceSettings::class)->set('data.font_body_en', 'Inter')->set('data.font_body_bn', 'Baloo Da 2')->call('save')->assertHasNoErrors();
        $sent = fn () => Http::recorded(fn ($r) => str_ends_with($r->url(), '/site/fonts'));
        $this->assertCount(1, $sent());
        $fonts = $sent()->last()[0]->data();
        $this->assertSame(['Inter', 'Baloo Da 2'], $fonts['text']);
        $this->assertSame([setting('theme.font_display_en'), setting('theme.font_display_bn')], $fonts['heads']);
        $this->assertSame(['family', 'weight', 'range', 'file'], array_keys($fonts['faces'][0]));
        $this->assertStringStartsWith('/fonts/gx-test/', $fonts['faces'][0]['file']);
        // Every file it is told about is there, and the font of keys and codes is not one of them.
        foreach ($fonts['faces'] as $face) {
            $this->assertFileExists(public_path($face['file']));
            $this->assertNotSame('JetBrains Mono', $face['family']);
        }

        // Another change of the page reaches a tool that was silent before.
        $this->toolStatus = 503;
        $page->call('save')->assertNotified('A tool did not answer');
        $this->artisan('geckox:tool-fonts')->assertFailed();
        $this->toolStatus = 200;
        $this->artisan('geckox:tool-fonts')->assertSuccessful();
    }
}
