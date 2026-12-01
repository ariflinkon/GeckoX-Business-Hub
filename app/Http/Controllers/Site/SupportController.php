<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Services\Support;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SupportController extends Controller
{
    protected function mine(Request $request, Ticket $ticket): Ticket
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);

        return $ticket;
    }

    public function index(Request $request)
    {
        return view('portal.support.index', [
            'tickets' => Ticket::where('user_id', $request->user()->id)->orderByRaw("status = 'closed'")->latest('last_reply_at')->paginate(20),
        ]);
    }

    public function create(Request $request)
    {
        return view('portal.support.create', [
            'licenses' => License::where('user_id', $request->user()->id)->orderBy('product_name')->get(['license_id', 'product_name', 'product_code']),
            'selected' => $request->query('license'),
        ]);
    }

    public function store(Request $request, Support $support)
    {
        $data = $request->validate([
            'subject' => 'required|string|max:160',
            'category' => ['required', Rule::in(array_keys(Ticket::CATEGORIES))],
            'license_id' => ['nullable', Rule::exists('licenses', 'license_id')->where('user_id', $request->user()->id)],
            'body' => 'required|string|max:8000',
            'file' => 'nullable|file|max:'.Support::MAX_KB.'|mimes:'.Support::FILE_TYPES,
        ]);
        $ticket = $support->open($request->user(), $data, $request->file('file'));

        return redirect()->route('portal.support.show', $ticket)->with('status', __('portal.support.created'));
    }

    public function show(Request $request, Ticket $ticket)
    {
        $this->mine($request, $ticket);

        return view('portal.support.show', ['ticket' => $ticket->load('messages.user')]);
    }

    public function reply(Request $request, Ticket $ticket, Support $support)
    {
        $this->mine($request, $ticket);
        $data = $request->validate([
            'body' => 'required|string|max:8000',
            'file' => 'nullable|file|max:'.Support::MAX_KB.'|mimes:'.Support::FILE_TYPES,
        ]);
        $support->add($ticket, $request->user(), $data['body'], false, $request->file('file'));

        return redirect()->route('portal.support.show', $ticket)->with('status', __('portal.support.sent'));
    }

    public function close(Request $request, Ticket $ticket, Support $support)
    {
        $support->close($this->mine($request, $ticket));

        return redirect()->route('portal.support.show', $ticket)->with('status', __('portal.support.closed_note'));
    }

    /** Attachments live on the private disk: only the customer and staff can open them. */
    public function file(Request $request, Ticket $ticket, TicketMessage $message)
    {
        abort_unless($message->ticket_id === $ticket->id && $message->attachment, 404);
        abort_unless($ticket->user_id === $request->user()->id || $request->user()->isStaff(), 404);
        abort_unless(Storage::disk('local')->exists($message->attachment), 404);

        return Storage::disk('local')->download($message->attachment, $message->attachment_name ?: basename($message->attachment));
    }
}
