<?php

namespace Tests\Feature;

use App\Mail\AdminNotification;
use App\Mail\TicketReplyMail;
use App\Models\License;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Support;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupportTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_customer_opens_a_request_and_staff_reply_reaches_them(): void
    {
        Mail::fake();
        Storage::fake('local');
        $s = app(Settings::class);
        $s->setGroup('mail', ['admin_email' => 'team@example.com'] + $s->group('mail'));

        $customer = User::factory()->create(['role' => 'customer', 'email' => 'shop@example.com']);
        License::create(['user_id' => $customer->id, 'license_id' => 'LIC-ABC123', 'product_code' => 'pos', 'product_name' => 'Shop POS']);
        $this->actingAs($customer);

        $this->get(route('portal.support'))->assertOk();
        $this->get(route('portal.support.create', ['license' => 'LIC-ABC123']))->assertOk()->assertSee('Shop POS');
        $this->post(route('portal.support.store'), [
            'subject' => 'Activation fails', 'category' => 'license', 'license_id' => 'LIC-ABC123',
            'body' => 'It says the key is in use.', 'file' => UploadedFile::fake()->image('error.png'),
        ])->assertRedirect();

        $ticket = Ticket::sole();
        $this->assertSame('open', $ticket->status);
        $msg = $ticket->messages()->sole();
        Storage::disk('local')->assertExists($msg->attachment);
        Mail::assertSent(AdminNotification::class, fn ($m) => $m->hasTo('team@example.com'));
        $this->get($msg->attachmentUrl())->assertOk();

        // Someone else's request stays hidden.
        $other = User::factory()->create(['role' => 'customer']);
        $this->actingAs($other)->get(route('portal.support.show', $ticket))->assertNotFound();
        $this->get($msg->attachmentUrl())->assertNotFound();
        $this->post(route('portal.support.store'), ['subject' => 'x', 'category' => 'license', 'license_id' => 'LIC-ABC123', 'body' => 'y'])->assertSessionHasErrors('license_id');

        $staff = User::factory()->create(['role' => 'admin']);
        $this->actingAs($staff);
        app(Support::class)->add($ticket, $staff, 'Please free the old device from your account.', true);
        $this->assertSame('answered', $ticket->fresh()->status);
        Mail::assertSent(TicketReplyMail::class, fn ($m) => $m->hasTo('shop@example.com'));
        $this->get('/panel/tickets')->assertOk()->assertSee('Activation fails');
        $this->get('/panel/tickets/'.$ticket->id.'/edit')->assertOk()->assertSee('Please free the old device');

        $this->actingAs($customer);
        $this->post(route('portal.support.close', $ticket))->assertRedirect();
        $this->assertSame('closed', $ticket->fresh()->status);
        $this->post(route('portal.support.reply', $ticket), ['body' => 'It happened again.'])->assertRedirect();
        $this->assertSame('open', $ticket->fresh()->status, 'a reply reopens it');
        $this->get(route('portal.support.show', $ticket))->assertOk()->assertSee('It happened again.');
    }
}
