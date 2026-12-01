<?php

namespace App\Services;

use App\Mail\AdminNotification;
use App\Mail\TicketReplyMail;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Customer support requests: customers write from the portal, staff answer from Admin → Support. */
class Support
{
    public const MAX_KB = 5120;

    public const FILE_TYPES = 'jpg,jpeg,png,webp,pdf,txt,log,zip';

    public function open(User $user, array $data, ?UploadedFile $file = null): Ticket
    {
        $ticket = Ticket::create([
            'user_id' => $user->id, 'subject' => $data['subject'], 'category' => $data['category'] ?? 'technical',
            'license_id' => $data['license_id'] ?? null, 'priority' => 'normal', 'locale' => app()->getLocale(),
        ]);
        $this->add($ticket, $user, $data['body'], false, $file);

        return $ticket;
    }

    public function add(Ticket $ticket, ?User $user, string $body, bool $staff, UploadedFile|string|null $file = null, ?string $fileName = null): TicketMessage
    {
        if ($file instanceof UploadedFile) {
            $fileName = Str::limit($file->getClientOriginalName(), 120, '');
            $file = $file->store('tickets/'.$ticket->id, 'local');
        }
        $message = $ticket->messages()->create([
            'user_id' => $user?->id, 'is_staff' => $staff, 'body' => trim($body),
            'attachment' => $file ?: null, 'attachment_name' => $file ? ($fileName ?: basename((string) $file)) : null, 'created_at' => now(),
        ]);
        $ticket->update(['status' => $staff ? 'answered' : 'open', 'last_reply_at' => now(), 'closed_at' => null]);

        $staff ? $this->tellCustomer($ticket, $message) : $this->tellStaff($ticket, $message);

        return $message;
    }

    public function close(Ticket $ticket): void
    {
        $ticket->update(['status' => 'closed', 'closed_at' => now()]);
    }

    protected function tellCustomer(Ticket $ticket, TicketMessage $message): void
    {
        try {
            Mail::to($ticket->user->email)->send(new TicketReplyMail($ticket, $message));
        } catch (Throwable $e) {
            Log::warning('Ticket reply e-mail failed: '.$e->getMessage());
        }
    }

    protected function tellStaff(Ticket $ticket, TicketMessage $message): void
    {
        $to = $ticket->assignee?->email ?: setting('mail.admin_email');
        if (! $to) {
            return;
        }
        try {
            Mail::to($to)->send(new AdminNotification(($ticket->messages()->count() > 1 ? 'Customer replied: ' : 'New support request: ').$ticket->subject.' ['.$ticket->number.']', [
                'Customer' => $ticket->user->name.' <'.$ticket->user->email.'> '.$ticket->user->phone,
                'About' => Ticket::CATEGORIES[$ticket->category] ?? $ticket->category,
                'License' => $ticket->license_id ?: '—',
                'Message' => Str::limit($message->body, 1500),
            ], admin_url('tickets/'.$ticket->id.'/edit')));
        } catch (Throwable $e) {
            Log::warning('Ticket staff e-mail failed: '.$e->getMessage());
        }
    }
}
