<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\AppearanceSettings;
use App\Models\User;
use App\Services\FontKit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class FontsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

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
}
