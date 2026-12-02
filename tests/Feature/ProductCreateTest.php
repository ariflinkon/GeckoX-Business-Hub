<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_product_can_be_created_and_opened(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $desktop = ProductCategory::where('slug', 'desktop')->firstOrFail();

        $this->get('/panel/products/create')->assertOk();
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => ['en' => 'Test POS', 'bn' => ''], 'slug' => 'test-pos', 'division' => 'technology', 'product_category_id' => $desktop->id, 'hosting' => 'windows'])
            ->call('create')->assertHasNoFormErrors();
        $p = Product::where('slug', 'test-pos')->firstOrFail();
        $this->assertSame('windows', $p->hosting);
        $this->get('/panel/products/'.$p->id.'/edit')->assertOk();
        $this->get('/'.$p->slug)->assertOk()->assertSee('Windows PC');
    }

    public function test_where_it_runs_follows_the_category_and_reserved_slugs_are_refused(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $cats = ProductCategory::pluck('id', 'slug');

        Livewire::test(CreateProduct::class)
            ->fillForm(['product_category_id' => $cats['mobile']])->assertFormFieldExists('hosting')
            ->fillForm(['name' => ['en' => 'App'], 'slug' => 'my-app', 'division' => 'technology', 'product_category_id' => $cats['mobile'], 'hosting' => 'cloud'])
            ->call('create')->assertHasFormErrors(['hosting']);
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => ['en' => 'Blog'], 'slug' => 'blog', 'division' => 'technology', 'product_category_id' => $cats['cloud'], 'hosting' => 'cloud'])
            ->call('create')->assertHasFormErrors(['slug']);
        $this->assertSame(Product::HOSTING, Product::hostingOptions('cloud'));
        $this->assertArrayHasKey('android', Product::hostingOptions('mobile'));

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => ['en' => 'About us'], 'slug' => 'about-us-2', 'division' => 'technology'])
            ->call('create')->assertHasNoFormErrors(['slug']);
    }
}
