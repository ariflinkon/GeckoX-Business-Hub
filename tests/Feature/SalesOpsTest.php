<?php

namespace Tests\Feature;

use App\Filament\Resources\Leads\Pages\LeadBoard;
use App\Mail\QuoteMail;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Quote;
use App\Models\User;
use App\Services\OrderFulfillment;
use App\Services\Quotes;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class SalesOpsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function quote(array $extra = []): Quote
    {
        return Quote::create($extra + [
            'title' => 'Clinic website', 'customer_name' => 'Dr. Nusrat Jahan', 'email' => 'nusrat@example.com', 'phone' => '01711000002', 'locale' => 'en',
            'items' => [['description' => 'Design and build', 'qty' => 1, 'price' => 40000], ['description' => 'Hosting, 1 year', 'qty' => 2, 'price' => 2500]],
            'discount' => 1000, 'tax_percent' => 5, 'deposit_percent' => 50,
        ]);
    }

    public function test_lead_stages_are_logged_and_follow_ups_are_found(): void
    {
        $this->actingAs($admin = $this->admin());
        $lead = Lead::create(['name' => 'Karim', 'phone' => '01811000000', 'source' => 'contact']);
        $this->assertSame('new', $lead->status);

        $lead->update(['status' => 'contacted', 'next_action_at' => now()->subDay(), 'next_action' => 'Call back']);
        $this->assertTrue($lead->isOverdue());
        $this->assertSame(1, Lead::query()->followUpDue()->count());
        $this->assertSame('New → Contacted', $lead->activities()->sole()->body);

        $lead->update(['status' => 'lost', 'lost_reason' => 'Price too high']);
        $this->assertNotNull($lead->fresh()->closed_at);
        $this->assertSame(0, Lead::query()->followUpDue()->count(), 'closed leads need no follow-up');

        Livewire::test(LeadBoard::class)->call('move', $lead->id, 'qualified');
        $this->assertSame('qualified', $lead->fresh()->status);
        $this->assertNull($lead->fresh()->closed_at);
        $this->assertSame($admin->id, $lead->activities()->first()->user_id);
    }

    public function test_quote_totals_and_the_customer_journey(): void
    {
        Mail::fake();
        $lead = Lead::create(['name' => 'Dr. Nusrat Jahan', 'email' => 'nusrat@example.com', 'source' => 'contact']);
        $q = $this->quote(['lead_id' => $lead->id]);
        // 40000 + 5000 − 1000 = 44000, VAT 5% = 2200
        $this->assertEquals(45000, $q->subtotal);
        $this->assertEquals(2200, $q->tax);
        $this->assertEquals(46200, $q->total);
        $this->assertMatchesRegularExpression('/^Q-\d{4}-001$/', $q->number);

        $this->get($q->url())->assertNotFound(); // drafts stay private

        app(Quotes::class)->send($q);
        Mail::assertSent(QuoteMail::class, fn ($m) => $m->hasTo('nusrat@example.com'));
        $this->assertSame('proposal', $lead->fresh()->status);

        $this->get($q->url())->assertOk()->assertSee('Clinic website')->assertSee('Accept quotation');
        $this->assertSame('viewed', $q->fresh()->status);

        $this->post(route('quotes.accept', $q->token))->assertRedirect();
        $this->assertSame('accepted', $q->fresh()->status);
        $this->assertSame('won', $lead->fresh()->status);
        $this->assertEquals(46200, $lead->fresh()->value);

        // Advance first (50%), then the rest.
        $s = app(Settings::class);
        $s->setGroup('payment', ['manual_enabled' => true, 'manual_methods' => [['name' => 'bKash', 'number' => '01700000000']]] + $s->group('payment'));
        $this->post(route('quotes.pay', $q->token), ['payment_method' => 'manual', 'manual_method' => 'bKash', 'manual_sender' => '01711000002', 'manual_trx' => 'abc123'])->assertRedirect();
        $first = Order::where('quote_id', $q->id)->sole();
        $this->assertEquals(23100, $first->amount);
        $this->assertTrue((bool) $first->is_deposit);
        $this->assertEquals(23100, $first->balance_due);

        $this->get($first->statusUrl())->assertOk()->assertSee($q->number);
        $first->update(['payment_status' => 'failed']);
        $this->get($first->statusUrl())->assertOk()->assertSee($q->url().'#pay', false);
        $first->update(['payment_status' => 'pending']);
        app(OrderFulfillment::class)->markPaid($first);
        $this->get($first->invoiceUrl())->assertOk()->assertSee('Clinic website');
        $this->assertSame('completed', $first->fresh()->status);
        $this->assertEquals(23100, $q->fresh()->nextPayment());

        $this->post(route('quotes.pay', $q->token), ['payment_method' => 'manual', 'manual_method' => 'bKash', 'manual_sender' => '01711000002', 'manual_trx' => 'def456']);
        $second = Order::where('quote_id', $q->id)->latest('id')->first();
        $this->assertEquals(23100, $second->amount);
        app(OrderFulfillment::class)->markPaid($second);
        $this->assertEquals(0, $q->fresh()->nextPayment());
        $this->get($q->url())->assertSee('Paid in full');
    }

    public function test_declined_and_expired_quotes_cannot_be_accepted(): void
    {
        $q = $this->quote(['status' => 'sent']);
        $this->post(route('quotes.decline', $q->token), ['reason' => 'Over budget'])->assertRedirect();
        $this->assertSame('declined', $q->fresh()->status);
        $this->post(route('quotes.accept', $q->token));
        $this->assertSame('declined', $q->fresh()->status);

        $old = $this->quote(['status' => 'sent', 'valid_until' => now()->subDays(2)]);
        $this->get($old->url())->assertOk()->assertSee('expired');
        $this->post(route('quotes.accept', $old->token));
        $this->assertSame('expired', $old->fresh()->status);
    }

    public function test_admin_sales_pages_open(): void
    {
        $this->actingAs($this->admin());
        $lead = Lead::create(['name' => 'Board lead', 'source' => 'contact', 'value' => 15000]);
        $q = $this->quote(['lead_id' => $lead->id]);

        $this->get('/panel/leads')->assertOk()->assertSee('Board lead');
        $this->get('/panel/leads/board')->assertOk()->assertSee('Board lead');
        $this->get('/panel/leads/'.$lead->id.'/edit')->assertOk()->assertSee('Make a quotation');
        $this->get('/panel/quotes')->assertOk()->assertSee($q->number);
        $this->get('/panel/quotes/create?lead='.$lead->id)->assertOk()->assertSee('Board lead');
        $this->get('/panel/quotes/'.$q->id.'/edit')->assertOk();
    }
}
