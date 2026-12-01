<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\MarketingMessage;
use App\Services\Marketing\Campaigns;
use App\Services\Marketing\Contacts;
use Illuminate\Http\Request;

/** Open pixel, tracked links and the unsubscribe page of marketing e-mails. */
class MarketingController extends Controller
{
    public function open(string $token)
    {
        MarketingMessage::where('token', $token)->whereNull('opened_at')->update(['opened_at' => now()]);

        return response(base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 200, [
            'Content-Type' => 'image/gif', 'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    public function click(Request $request, string $token)
    {
        $url = (string) $request->query('u');
        // Only links this e-mail really contained (signed), so the route cannot be used to redirect anywhere.
        if (! preg_match('#^https?://#i', $url) || ! hash_equals(Campaigns::sign($token, $url), (string) $request->query('s'))) {
            return redirect('/');
        }
        if ($m = MarketingMessage::where('token', $token)->first()) {
            $m->forceFill(['clicked_at' => $m->clicked_at ?? now(), 'opened_at' => $m->opened_at ?? now()])->save();
        }

        return redirect()->away($url);
    }

    /**
     * Short tracked link in an SMS or WhatsApp text: 12 characters of the message token plus the link's position.
     * The address comes from the campaign's own text, so the route cannot send anyone elsewhere.
     */
    public function short(string $code)
    {
        $m = MarketingMessage::with(['contact', 'broadcast', 'automation'])->where('token', 'like', substr($code, 0, 12).'%')->whereIn('channel', ['sms', 'whatsapp'])->first();
        $source = $m?->broadcast ?? $m?->automation;
        $url = $source ? (Campaigns::links((string) t($source->sms_text, $m->contact?->locale))[(int) substr($code, 12)] ?? null) : null;
        if (! $url) {
            return redirect('/');
        }
        $m->forceFill(['clicked_at' => $m->clicked_at ?? now()])->save();

        return redirect()->away($url);
    }

    public function unsubscribe(Request $request, string $token, Contacts $contacts)
    {
        $m = MarketingMessage::with('contact')->where('token', $token)->first();
        $locale = $m?->contact?->locale;
        if ($locale) {
            app()->setLocale($locale);
        }
        if ($request->isMethod('post') && $m?->contact) {
            $contacts->unsubscribe($m->contact, $m);

            return $request->has('List-Unsubscribe') ? response()->noContent()
                : view('site.message', ['heading' => __('site.marketing.unsubscribed'), 'text' => __('site.marketing.unsubscribed_text')]);
        }

        return view('site.unsubscribe', ['message' => $m, 'done' => (bool) $m?->contact?->unsubscribed_at]);
    }
}
