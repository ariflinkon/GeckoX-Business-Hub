<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_header_mega_menu_groups_items_by_category_with_icons(): void
    {
        $item = MenuItem::where('url', '/services/meta-ads')->first();
        $this->assertSame('megaphone', $item->icon);
        $this->assertSame('Advertising', $item->tr('group', 'en'));

        $item->update(['badge' => ['en' => 'New', 'bn' => 'নতুন']]);
        $this->get('/?lang=en')->assertOk()
            ->assertSee('data-mega', false)
            ->assertSee('Advertising')
            ->assertSee('Websites')
            ->assertSee('New')
            ->assertSee('id="site-search"', false);
    }

    public function test_mobile_menu_has_drill_down_panels_and_pinned_actions(): void
    {
        $tech = MenuItem::whereNull('parent_id')->where('location', 'header')->whereHas('children')->first();
        $this->get('/?lang=bn')->assertOk()
            ->assertSee('data-mnav', false)
            ->assertSee('data-drill="#mnav-'.$tech->id.'"', false)
            ->assertSee('id="mnav-'.$tech->id.'"', false)
            ->assertSee('ফিরে যান')
            ->assertSee(url('/get-a-quote'), false);
    }

    public function test_search_finds_services_in_both_languages(): void
    {
        $this->get('/search?q=website&lang=en')->assertOk()->assertSee('Business Website')->assertSee('noindex', false);

        $json = $this->getJson('/search?q='.urlencode('ওয়েবসাইট').'&lang=bn')->assertOk()->json('results');
        $this->assertNotEmpty($json);
        $this->assertStringContainsString('<svg', $json[0]['icon_svg']);

        $this->getJson('/search?q=zzzqqq')->assertOk()->assertJsonCount(0, 'results');
        $this->get('/search?q=a')->assertOk(); // too short: shows the form only
    }

    public function test_admin_can_set_menu_icon_and_category(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $item = MenuItem::where('url', '/services/seo')->first();
        $this->get('/panel/menu-items/'.$item->id.'/edit')->assertOk()->assertSee('Mega menu');
    }
}
