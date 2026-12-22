<?php

namespace Tests\Feature;

use App\Filament\Pages\Reports;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductNiche;
use App\Models\User;
use App\Support\Sheets\Datasets\Coupons;
use App\Support\Sheets\Datasets\Plans;
use App\Support\Sheets\Datasets\Products;
use App\Support\Sheets\Sheet;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SpreadsheetTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(string $role = 'admin'): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** Runs a download and returns the file body. */
    protected function body($response): string
    {
        ob_start();
        $response->sendContent();

        return (string) ob_get_clean();
    }

    protected function tmp(string $content, string $ext = 'csv'): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sheet').'.'.$ext;
        file_put_contents($path, $content);

        return $path;
    }

    public function test_excel_and_csv_round_trip_keeps_bangla_and_blocks_formulas(): void
    {
        $rows = fn () => yield from [['ডিজিটাল পণ্য', '=HYPERLINK("x")', '01590152757', 12.5]];
        foreach (['xlsx', 'csv'] as $format) {
            $path = $this->tmp($this->body(Sheet::download('t', $format, ['Name', 'Formula', 'Phone', 'Price'], $rows)), $format);
            $read = iterator_to_array(Sheet::read($path));
            $this->assertSame(['name' => 'ডিজিটাল পণ্য', 'formula' => '=HYPERLINK("x")', 'phone' => '01590152757', 'price' => '12.5'], $read[2], $format);
        }
        $csv = $this->body(Sheet::download('t', 'csv', ['a'], fn () => yield ['=1+1']));
        $this->assertStringContainsString("'=1+1", $csv);
    }

    public function test_products_export_edit_and_import_back(): void
    {
        $this->admin();
        $cat = ProductCategory::create(['slug' => 'pos', 'name' => ['en' => 'POS'], 'is_active' => true]);
        $p = Product::create(['type' => 'saas', 'division' => 'technology', 'slug' => 'shop-pos', 'name' => ['en' => 'Shop POS', 'bn' => 'শপ পস'], 'is_active' => true, 'sort' => 1, 'product_category_id' => $cat->id, 'product_niche_id' => ProductNiche::where('slug', 'shops')->value('id')]);

        $set = new Products('saas');
        $rows = iterator_to_array($set->rows($set->query()->whereKey($p->id)->get()));
        $row = array_combine($set->headers(), $rows[0]);
        $this->assertSame(['pos', 'shops'], [$row['category'], $row['niche']]);
        $this->assertSame('শপ পস', $row['name_bn']);

        // edit one, add one, break two
        $lines = [implode(',', ['id', 'slug', 'name_en', 'name_bn', 'category', 'is_active']),
            implode(',', [$p->id, 'shop-pos', 'Shop POS Pro', 'শপ পস', 'pos', 'yes']),
            implode(',', ['', 'new-app', 'New App', '', '', 'no']),
            implode(',', ['', 'Bad Slug', 'Bad', '', '', 'yes']),
            implode(',', ['', 'other', 'Other', '', 'nope', 'yes']),
            implode(',', ['', 'new-app', 'Copy', '', '', 'yes'])];
        $path = $this->tmp(implode("\n", $lines));

        $dry = $set->run($path, false);
        $this->assertSame([1, 1, 3], [$dry['created'], $dry['updated'], count($dry['errors'])]);
        $this->assertSame('Shop POS', Product::find($p->id)->name['en']);   // nothing saved yet

        $done = $set->run($path, true);
        $this->assertSame([1, 1], [$done['created'], $done['updated']]);
        $this->assertSame('Shop POS Pro', $p->fresh()->name['en']);
        $this->assertSame('শপ পস', $p->fresh()->name['bn']);
        $new = Product::where('slug', 'new-app')->first();
        $this->assertSame(['saas', false], [$new->type, $new->is_active]);

        // same file again: nothing changes
        $again = $set->run($path, false);
        $this->assertSame([0, 0, 2], [$again['created'], $again['updated'], $again['unchanged']]);
    }

    public function test_plan_prices_import_by_id(): void
    {
        $p = Product::create(['type' => 'saas', 'division' => 'technology', 'slug' => 'pos', 'name' => ['en' => 'POS'], 'is_active' => true]);
        $plan = Plan::create(['product_id' => $p->id, 'name' => ['en' => 'Yearly'], 'price_bdt' => 1000, 'billing_period' => 'yearly', 'is_active' => true]);
        $path = $this->tmp("id,product,name_en,price_bdt\n{$plan->id},pos,Yearly,\"1,500\"\n,pos,Lifetime,9000\n,missing,X,1\n");

        $r = (new Plans('saas'))->run($path, true);
        $this->assertSame([1, 1, 1], [$r['created'], $r['updated'], count($r['errors'])]);
        $this->assertSame('1500.00', $plan->fresh()->price_bdt);
        $this->assertSame(2, $p->plans()->count());
    }

    public function test_coupon_import_matches_code_and_checks_values(): void
    {
        Coupon::create(['code' => 'EID10', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $path = $this->tmp("code,type,value,ends_at\neid10,percent,15,2026-12-31\nNEW50,fixed,50,\nBAD,percent,150,\n");

        $r = (new Coupons)->run($path, true);
        $this->assertSame([1, 1, 1], [$r['created'], $r['updated'], count($r['errors'])]);
        $this->assertSame('15.00', Coupon::where('code', 'EID10')->first()->value);
        $this->assertTrue(Coupon::where('code', 'NEW50')->exists());
    }

    public function test_admin_list_export_and_two_step_import(): void
    {
        Storage::fake('local');
        $this->admin();
        Coupon::create(['code' => 'OLD', 'type' => 'percent', 'value' => 5, 'is_active' => true]);

        Livewire::test(ListCoupons::class)->callAction('sheetExport', data: ['format' => 'csv'])->assertFileDownloaded('coupons-'.now()->format('Y-m-d').'.csv');

        $file = UploadedFile::fake()->createWithContent('coupons.csv', "code,type,value\nOLD,percent,7\nFRESH,fixed,100\n");
        Livewire::test(ListCoupons::class)
            ->callAction('sheetImport_main', data: ['file' => $file])
            ->assertActionMounted('confirmImport')
            ->assertMountedActionModalSee(['1', 'new', 'will change'])
            ->tap(fn () => $this->assertSame('5.00', Coupon::where('code', 'OLD')->first()->value))   // not saved before confirming
            ->callMountedAction();

        $this->assertSame('7.00', Coupon::where('code', 'OLD')->first()->value);
        $this->assertTrue(Coupon::where('code', 'FRESH')->exists());
        $this->assertSame([], Storage::disk('local')->files('imports'));
    }

    public function test_orders_export_follows_the_tab_and_editors_cannot_export(): void
    {
        $this->admin();
        $mk = fn (array $a) => Order::create($a + ['number' => Order::generateNumber(), 'item_name' => 'POS', 'customer_name' => 'A', 'email' => 'a@example.com',
            'amount' => 500, 'payment_method' => 'manual', 'payment_status' => 'pending', 'status' => 'pending', 'kind' => 'product']);
        $paid = $mk(['payment_status' => 'paid', 'customer_name' => 'Paid Person']);
        $mk(['customer_name' => 'Pending Person']);

        $res = Livewire::test(ListOrders::class, ['activeTab' => 'paid'])->callAction('sheetExport', data: ['format' => 'csv']);
        $res->assertFileDownloaded();
        $csv = base64_decode($res->effects['download']['content']);
        $this->assertStringContainsString('Paid Person', $csv);
        $this->assertStringNotContainsString('Pending Person', $csv);
        $this->assertStringContainsString($paid->number, $csv);

        $this->admin('editor');
        Livewire::test(ListFaqs::class)->assertActionHidden('sheetExport');
    }

    public function test_reports_export_as_excel(): void
    {
        $this->admin();
        foreach (['orders', 'products', 'sources'] as $name) {
            Livewire::test(Reports::class)->callAction($name, data: ['format' => 'xlsx'])->assertFileDownloaded();
        }
    }
}
