<?php

namespace Tests\Feature;

use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Every admin list opens, and every tab on it loads (a wrong closure argument name breaks a tab only when clicked). */
class AdminListsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_every_list_page_and_tab_loads(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $checked = 0;

        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $index = $resource::getPages()['index'] ?? null;
            $page = $index?->getPage();
            if (! $page || ! is_subclass_of($page, ListRecords::class)) {
                continue;
            }
            $tabs = array_keys((new $page)->getTabs());
            foreach ($tabs ?: [null] as $tab) {
                $test = Livewire::test($page, $tab === null ? [] : ['activeTab' => $tab]);
                $test->assertOk();
                $checked++;
            }
        }

        $this->assertGreaterThan(20, $checked);

        // Yes / no filters get their query by name too
        Livewire::test(ListContacts::class)
            ->filterTable('customer', true)->assertOk()->filterTable('customer', false)->assertOk()
            ->filterTable('unsubscribed', true)->assertOk();
    }

    public function test_bilingual_names_show_once_in_lists(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $product = Product::query()->whereNotNull('product_category_id')->firstOrFail();
        $name = $product->tr('name', 'en');
        $category = $product->category->tr('name', 'en');

        Livewire::test(ListProducts::class)->assertOk()
            ->assertSee($name)->assertDontSee($name.', '.$name)->assertDontSee($category.', '.$category);
    }
}
