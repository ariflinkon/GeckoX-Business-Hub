<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\License;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function order(array $attrs = []): Order
    {
        return Order::create($attrs + ['number' => Order::generateNumber(), 'item_name' => 'Fake item', 'customer_name' => 'Fake', 'email' => 'fake@example.com',
            'amount' => 500, 'payment_method' => 'manual', 'payment_status' => 'pending', 'status' => 'pending', 'kind' => 'product']);
    }

    public function test_fake_order_goes_to_deleted_tab_and_back_and_can_be_removed_forever(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $fake = $this->order();
        $real = $this->order(['payment_status' => 'paid', 'status' => 'completed']);

        Livewire::test(ListOrders::class)->assertCanSeeTableRecords([$fake, $real])
            ->callAction(TestAction::make('trash')->table($fake), data: ['reason' => 'Fake order'])
            ->assertCanNotSeeTableRecords([$fake]);

        $this->assertSoftDeleted($fake);
        $this->assertSame('Fake order', Order::withTrashed()->find($fake->id)->delete_reason);
        $this->assertSame(1, Order::count());   // reports and lists no longer count it

        Livewire::test(ListOrders::class, ['activeTab' => 'deleted'])->assertCanSeeTableRecords([$fake])->assertCanNotSeeTableRecords([$real])
            ->callAction(TestAction::make('restore')->table($fake));
        $this->assertNotSoftDeleted($fake);

        $license = License::create(['order_id' => $fake->id, 'user_id' => User::factory()->create()->id, 'license_id' => 'LIC-FAKE1', 'product_code' => 'PSEM', 'status' => 'active']);
        $fake->delete();
        Livewire::test(ListOrders::class, ['activeTab' => 'deleted'])->callAction(TestAction::make('forceDelete')->table($fake));
        $this->assertNull(Order::withTrashed()->find($fake->id));
        $this->assertNull($license->fresh()->order_id);   // the license stays, without the link
    }

    public function test_bulk_delete_selected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $a = $this->order();
        $b = $this->order();

        Livewire::test(ListOrders::class)->callAction(TestAction::make('deleteSelected')->table()->bulk(), data: ['reason' => 'Spam'], arguments: [])
            ->assertOk();
        // nothing selected: nothing deleted
        $this->assertSame(2, Order::count());

        Livewire::test(ListOrders::class)->selectTableRecords([$a->id, $b->id])->callAction(TestAction::make('deleteSelected')->table()->bulk(), data: ['reason' => 'Spam']);
        $this->assertSame(0, Order::count());
        $this->assertSame(2, Order::onlyTrashed()->where('delete_reason', 'Spam')->count());
    }

    public function test_bulk_delete_forever_only_removes_deleted_orders(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $a = $this->order();
        $b = $this->order();
        $keep = $this->order();
        $a->delete();
        $b->delete();

        Livewire::test(ListOrders::class)->assertActionHidden(TestAction::make('forceDeleteSelected')->table()->bulk());
        Livewire::test(ListOrders::class, ['activeTab' => 'deleted'])->selectTableRecords([$a->id, $b->id])
            ->callAction(TestAction::make('forceDeleteSelected')->table()->bulk());

        $this->assertSame(0, Order::onlyTrashed()->count());
        $this->assertNotNull(Order::find($keep->id));
        $this->assertSame(1, Order::withTrashed()->count());
    }
}
