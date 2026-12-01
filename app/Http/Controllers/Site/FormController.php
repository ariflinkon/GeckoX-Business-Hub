<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\AdminNotification;
use App\Models\CareerOpening;
use App\Models\JobApplication;
use App\Models\Lead;
use App\Models\Subscriber;
use App\Services\Tracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class FormController extends Controller
{
    public function lead(Request $request, Tracking $tracking)
    {
        if ($request->filled('website')) { // honeypot
            return back()->with('lead_sent', true);
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:190',
            'company' => 'nullable|string|max:190',
            'service_interest' => 'nullable|string|max:190',
            'budget' => 'nullable|string|max:60',
            'message' => 'nullable|string|max:5000',
            'source' => 'nullable|string|max:190',
            'page_url' => 'nullable|string|max:500',
            'division' => 'nullable|in:studio,technology',
        ]);

        $lead = Lead::create($data + [
            'utm' => session('utm'),
            'ip' => $request->ip(),
            'locale' => app()->getLocale(),
            'source' => $data['source'] ?? 'contact',
        ]);

        $eventId = 'lead-'.$lead->id.'-'.Str::random(6);
        $tracking->send('Lead', ['email' => $lead->email, 'phone' => $lead->phone, 'name' => $lead->name, 'url' => $lead->page_url], ['content_name' => $lead->service_interest ?: $lead->source], $eventId, $request, $lead);
        Tracking::flash('Lead', ['content_name' => $lead->service_interest ?: $lead->source], $eventId);

        if (setting('mail.notify_leads') && ($to = setting('mail.admin_email'))) {
            try {
                Mail::to($to)->send(new AdminNotification('New enquiry from '.$lead->name, [
                    'Name' => $lead->name, 'Phone' => $lead->phone, 'Email' => $lead->email, 'Company' => $lead->company,
                    'Interested in' => $lead->service_interest, 'Budget' => $lead->budget, 'Message' => $lead->message,
                    'Source' => $lead->source, 'Campaign' => $lead->utm['campaign'] ?? null,
                ], admin_url('leads/'.$lead->id.'/edit')));
            } catch (Throwable $e) {
                Log::warning('Lead email failed: '.$e->getMessage());
            }
        }

        return back()->with('lead_sent', true)->withFragment('main');
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:190']);
        Subscriber::firstOrCreate(['email' => strtolower($data['email'])], ['locale' => app()->getLocale()]);

        return back()->with('subscribed', true);
    }

    public function apply(Request $request, string $slug)
    {
        $job = CareerOpening::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:30',
            'portfolio_url' => 'nullable|url|max:300',
            'cover_letter' => 'nullable|string|max:5000',
            'cv' => 'required|file|mimes:pdf,doc,docx|max:5120',
        ]);

        $data['cv'] = $request->file('cv')->store('cv', 'local');
        $job->applications()->create($data);

        return back()->with('applied', true);
    }
}
