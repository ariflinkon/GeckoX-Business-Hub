<?php

namespace App\Services\Marketing;

use App\Models\Automation;
use App\Models\Broadcast;
use App\Models\Contact;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\License;
use App\Models\MarketingMessage;
use App\Models\MessageTemplate;
use App\Models\Order;
use App\Models\Quote;
use App\Models\User;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailHtml;
use App\Services\Mail\EmailTemplateLibrary;
use App\Services\Mail\EmailTemplates;
use App\Services\SmsGateway;
use App\Support\Wording;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs campaigns and automations (every minute, from the scheduler):
 * scheduled campaigns start, automations pick up whoever is due, and queued messages go out
 * as fast as the e-mail service limits allow. SMS and WhatsApp are handed to the own gateway,
 * which has its own per-phone limits, quiet hours and STOP list.
 *
 * Every message can come from Outreach → Templates: an e-mail design (the text written in the campaign goes in its
 * {content}) or an SMS / WhatsApp text (used when the campaign has no own text).
 */
class Campaigns
{
    public const CHANNELS = ['email' => 'E-mail', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'];

    public function __construct(protected Audience $audience, protected Sender $sender, protected SmsGateway $sms, protected Contacts $contacts) {}

    /** @return array{started:int, automated:int, emails:int, texts:int, waiting:int} */
    public function tick(): array
    {
        $out = ['started' => 0, 'automated' => 0, 'emails' => 0, 'texts' => 0, 'waiting' => 0];
        Broadcast::where('status', 'scheduled')->where('scheduled_at', '<=', now())->get()->each(function (Broadcast $b) use (&$out) {
            $this->start($b);
            $out['started']++;
        });
        $out['automated'] = $this->automations();
        [$out['emails'], $out['texts'], $out['waiting']] = $this->deliver();

        Broadcast::where('status', 'sending')->whereDoesntHave('messages', fn ($q) => $q->where('status', 'queued'))
            ->update(['status' => 'sent', 'finished_at' => now()]);

        return $out;
    }

    /** Freeze the audience: one queued message per person. */
    public function start(Broadcast $b): int
    {
        if (! in_array($b->status, ['draft', 'scheduled'], true)) {
            return 0;
        }
        $b->forceFill(['status' => 'sending', 'started_at' => now()])->save();
        $n = 0;
        $this->audience->query((array) $b->segment?->rules, $b->channel)->select('id')->chunkById(500, function ($chunk) use ($b, &$n) {
            $now = now();
            MarketingMessage::insert($chunk->map(fn ($c) => [
                'broadcast_id' => $b->id, 'contact_id' => $c->id, 'channel' => $b->channel, 'status' => 'queued',
                'token' => Str::random(32), 'created_at' => $now, 'updated_at' => $now,
            ])->all());
            $n += $chunk->count();
        });
        $b->forceFill(['recipients' => $n])->save();

        return $n;
    }

    /** Send queued messages within the limits. @return array{0:int,1:int,2:int} e-mails sent, texts handed over, e-mails waiting */
    public function deliver(int $maxEmails = 60): array
    {
        $emails = $texts = 0;

        // SMS / WhatsApp: the gateway queues and paces them itself.
        MarketingMessage::with(['contact', 'broadcast', 'automation'])->whereIn('channel', ['sms', 'whatsapp'])->where('status', 'queued')
            ->orderByRaw('automation_id is null')->orderBy('id')->limit(500)->get()
            ->each(function (MarketingMessage $m) use (&$texts) {
                $source = $m->broadcast ?? $m->automation;
                $text = $source ? $this->shorten($this->textFor($source, $m), $m) : '';
                // Order confirmations and renewal reminders are service notices: they skip quiet hours and the marketing footer.
                $purpose = $m->automation?->isService() ? 'transactional' : 'marketing';
                $queued = $m->contact->phone && $text !== '' ? $this->sms->queue($m->contact->phone, $text, $purpose, ['channel' => $m->channel, 'related' => $m, 'user' => $m->contact->user_id]) : null;
                $m->forceFill($queued
                    ? ['status' => 'sent', 'provider' => $m->channel, 'provider_id' => $queued->uuid, 'sent_at' => now()]
                    : ['status' => 'skipped', 'error' => 'No number, empty text, gateway off or the person replied STOP'])->save();
                $queued && $texts++;
            });

        // E-mail: as many as the service allows this minute, outside the e-mail quiet hours.
        if ($this->sms->quietHours(null, 'email')) {
            return [$emails, $texts, MarketingMessage::where('channel', 'email')->where('status', 'queued')->count()];
        }
        $queue = MarketingMessage::with(['contact', 'broadcast', 'automation'])->where('channel', 'email')->where('status', 'queued')
            ->orderByRaw('automation_id is null')->orderBy('id')->limit($maxEmails)->get();
        foreach ($queue as $m) {
            if (! $provider = $this->sender->available()) {
                break;
            }
            $this->sendEmail($m, $provider) && $emails++;
        }

        return [$emails, $texts, MarketingMessage::where('channel', 'email')->where('status', 'queued')->count()];
    }

    public function sendEmail(MarketingMessage $m, string $provider): bool
    {
        $contact = $m->contact;
        $source = $m->broadcast ?? $m->automation;
        if (! $source || ! $contact?->email || ($contact->unsubscribed_at && ! ($source instanceof Automation && $source->isService()))) {
            $m->forceFill(['status' => 'skipped', 'error' => 'Unsubscribed or no e-mail'])->save();

            return false;
        }
        [$subject, $html, $text] = $this->render($source, $m);
        $result = $this->sender->send($provider, $contact->email, $contact->name, $subject, $html, $text, [
            'List-Unsubscribe' => '<'.$m->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ], [$m->broadcast_id ? 'campaign-'.$m->broadcast_id : 'automation-'.$m->automation_id]);

        $m->forceFill($result['ok']
            ? ['status' => 'sent', 'provider' => $result['provider'] ?? $provider, 'provider_id' => mb_substr((string) $result['id'], 0, 190) ?: null, 'sent_at' => now(), 'error' => null]
            : ['status' => 'failed', 'provider' => $result['provider'] ?? $provider, 'error' => $result['error']])->save();
        if ($result['ok']) {
            $contact->forceFill(['last_emailed_at' => now()])->saveQuietly();
        }

        return $result['ok'];
    }

    /** @return array{0:string,1:string,2:string} subject, html, plain text */
    public function render(Broadcast|Automation $source, MarketingMessage $m): array
    {
        $locale = $m->contact->locale === 'bn' ? 'bn' : ($m->contact->locale ?: 'en');
        $subscription = $this->aboutSubscription($m);
        $subject = $this->fill(Wording::for($subscription, $source->tr('subject', $locale)), $m);
        $body = $this->fill(Wording::for($subscription, $source->tr('body', $locale)), $m);
        $preheader = $source instanceof Broadcast ? $this->fill($source->tr('preheader', $locale), $m) : '';
        $unsubscribe = $m->unsubscribeUrl();
        $pixel = setting('marketing.track_opens', true) && $m->exists ? route('marketing.open', $m->token) : null;
        $extra = $this->refVars($m, $locale);
        $coupon = (string) ($source->coupon_code ?? '');

        // A ready-made or own design (Outreach → Templates → Email); the message written here goes in its {content}.
        $key = (string) ($source->template ?? '');
        if ($key !== '' && (isset(EmailTemplateLibrary::keys()[$key]) || EmailTemplate::active($key))) {
            $license = $this->refLicense($m);
            $out = EmailTemplates::render($key, $locale === 'bn' ? 'bn' : 'en', [
                'full_name' => $m->contact->name, 'customer_email' => (string) $m->contact->email, 'coupon' => strtoupper($coupon), 'link' => url('/'),
            ] + $extra + ['renew_url' => $extra['link'] ?? url('/')], fn (array $p) => [
                'content' => $body,
                'message' => $body,
                'coupon_box' => EmailTemplates::couponBox($coupon, $p, $locale),
                'renew_plans' => $license ? RenewalOffer::block($license, $locale, $p) : '',
                'unsubscribe_footer' => EmailTemplates::unsubscribeFooter($unsubscribe, $pixel, $p, $locale),
            ], ['subject' => $subject !== '' ? $subject : null, 'preheader' => $preheader !== '' ? $preheader : null, 'subscription' => $subscription]);
            [$subject, $html] = [$out['subject'], $out['html']];
        } else {
            $subject = EmailTemplates::fillText($subject, $extra + ['coupon' => strtoupper($coupon)]);
            $p = EmailDesign::palette((string) setting('mail.template_theme', 'light'));
            $html = EmailDesign::wrap(
                '<div style="font-size:15px;line-height:24px;color:'.$p['ink'].'">'.$body.'</div>'.EmailTemplates::couponBox($coupon, $p, $locale),
                $p['theme'], 'card', $locale, $preheader ?: null, EmailTemplates::unsubscribeFooter($unsubscribe, $pixel, $p, $locale));
        }
        $html = preg_replace('/(src|href)="\/(?!\/)/', '$1="'.url('/').'/', $html);
        if (setting('marketing.track_clicks', true)) {
            $html = preg_replace_callback('/href="(https?:\/\/[^"]+)"/i', function ($x) use ($m, $unsubscribe) {
                $url = html_entity_decode($x[1]);

                return $url === $unsubscribe ? $x[0] : 'href="'.e(self::clickUrl($m, $url)).'"';
            }, $html);
        }
        $text = EmailHtml::toText($html);
        if (! str_contains($text, $unsubscribe)) {
            $text .= "\n\n".($locale === 'bn' ? 'আর ইমেইল চান না? ' : 'Unsubscribe: ').$unsubscribe;
        }

        return [$subject, $html, $text];
    }

    /** The license a message is about (license and trial automations), if any. */
    protected function refLicense(MarketingMessage $m): ?License
    {
        [$type, $id] = array_pad(explode('-', (string) $m->ref, 3), 2, null);

        return $type === 'license' && $id ? License::with(['user', 'order', 'product.category'])->find((int) $id) : null;
    }

    /** The message is about a subscription the customer has or bought, so it must not say "license". */
    protected function aboutSubscription(MarketingMessage $m): bool
    {
        [$type, $id] = array_pad(explode('-', (string) $m->ref, 3), 2, null);

        return match ($type) {
            'license' => (bool) $this->refLicense($m)?->soldAsSubscription(),
            'order' => (bool) Order::with('plan.product.category')->find((int) $id)?->plan?->product?->isSubscription(),
            default => false,
        };
    }

    /**
     * Placeholders that come from what the message is about (its "ref"): a license (expiry reminders, trials),
     * an order (after purchase), an enquiry or a quotation.
     */
    public function refVars(MarketingMessage $m, string $locale): array
    {
        [$type, $id] = array_pad(explode('-', (string) $m->ref, 3), 2, null);
        $id = (int) $id;
        $date = fn ($d) => $d ? $d->translatedFormat('d M Y') : '';

        return match ($type) {
            'license' => ($l = $this->refLicense($m)) ? [
                'product' => (string) ($l->product_name ?: $l->product_code), 'license' => $l->label(),
                'date' => $date($l->expires_at), 'days' => (string) max(0, (int) $l->daysLeft()),
                'category' => (string) $l->product?->category?->tr('name', $locale),
                'link' => RenewalOffer::link($l),
            ] : [],
            'order' => ($o = Order::with('plan.product.category')->find($id)) ? [
                'product' => (string) ($o->plan?->product?->tr('name', $locale) ?: $o->item_name), 'order_number' => (string) $o->number,
                'item' => (string) $o->item_name, 'amount' => money($o->amount, $o->currency ?: 'BDT'),
                'category' => (string) $o->plan?->product?->category?->tr('name', $locale),
                'link' => route('account.dashboard'),
            ] : [],
            'quote' => ($q = Quote::find($id)) ? ['quote_number' => (string) $q->number, 'link' => $q->url()] : [],
            'lead' => ['link' => url('/contact')],
            default => [],
        };
    }

    /** Web addresses in an SMS / WhatsApp text, in order (up to 10). */
    public static function links(string $text): array
    {
        // ASCII only: a Bangla full stop (।) or word right after the address is not part of it.
        preg_match_all('#https?://[^\s<>"\x80-\xFF]+#i', $text, $found);

        return array_slice(array_map(fn ($u) => rtrim($u, '.,;:!?)'), $found[0]), 0, 10);
    }

    /** Swap each address in a text message for a short tracked link, so clicks are counted per person. */
    public function shorten(string $text, MarketingMessage $m): string
    {
        if (! setting('marketing.track_clicks', true) || ! $m->exists) {
            return $text;
        }
        foreach (self::links($text) as $i => $url) {
            $text = preg_replace('#'.preg_quote($url, '#').'#', route('marketing.short', substr($m->token, 0, 12).$i), $text, 1);
        }

        return $text;
    }

    public static function clickUrl(MarketingMessage $m, string $url): string
    {
        return route('marketing.click', ['token' => $m->token, 'u' => $url, 's' => self::sign($m->token, $url)]);
    }

    public static function sign(string $token, string $url): string
    {
        return substr(hash_hmac('sha256', $token.'|'.$url, (string) config('app.key')), 0, 20);
    }

    protected function fill(string $text, MarketingMessage $m): string
    {
        $c = $m->contact;
        $first = $c->firstName() ?: ($c->locale === 'bn' ? 'আপনি' : 'there');

        return strtr($text, ['{name}' => e($first), '{first_name}' => e($first), '{full_name}' => e($c->name ?: $first), '{email}' => e((string) $c->email)]);
    }

    /**
     * The SMS / WhatsApp text of one message: the campaign's own text, or else its template from Outreach → Templates,
     * with every placeholder filled (name, coupon, site, and what the message is about: product, date, link …).
     */
    public function textFor(Broadcast|Automation $source, MarketingMessage $m): string
    {
        $locale = $m->contact->locale === 'en' ? 'en' : 'bn';
        $text = trim((string) t($source->sms_text, $locale));
        if ($text === '') {
            $text = MessageTemplate::textFor($m->channel ?: $source->channel, $source->template, $locale);
        }
        if ($text === '') {
            return '';
        }
        $text = $this->fill(Wording::for($this->aboutSubscription($m), $text), $m);
        $vars = $m->exists || $m->ref ? $this->refVars($m, $locale) : [];

        return html_entity_decode(EmailTemplates::fillText($text, EmailTemplates::globals($vars + [
            'full_name' => (string) $m->contact->name, 'customer_email' => (string) $m->contact->email,
            'coupon' => strtoupper((string) ($source->coupon_code ?? '')), 'link' => url('/'),
        ], $locale)), ENT_QUOTES);
    }

    /** Send a sample to the admin. The sample is not counted in the campaign. */
    public function test(Broadcast|Automation $source, string $to): array
    {
        $channel = $source->channel;
        $contact = new Contact(['name' => auth()->user()?->name ?? 'Test', 'email' => $channel === 'email' ? $to : null, 'phone' => $channel === 'email' ? null : $to, 'locale' => app()->getLocale()]);
        $m = new MarketingMessage(['channel' => $channel, 'token' => 'test']);
        $m->setRelation('contact', $contact);
        if ($channel !== 'email') {
            $text = $this->textFor($source, $m);
            if ($text === '') {
                return ['ok' => false, 'error' => 'There is no text: write one or pick a template'];
            }
            $queued = $this->sms->queue($to, $text, 'transactional', ['channel' => $channel, 'force' => true]);

            return ['ok' => (bool) $queued, 'error' => $queued ? null : 'Not a valid number'];
        }
        $provider = $this->sender->available() ?? (string) setting('marketing.provider', 'smtp');
        [$subject, $html, $text] = $this->render($source, $m);

        return $this->sender->send($provider, $to, $contact->name, '[Test] '.$subject, $html, $text);
    }

    // ------------------------------------------------------------------ automations

    /** Queue a message for everyone an active automation is due for. Returns how many were queued. */
    public function automations(): int
    {
        $n = 0;
        Automation::where('is_active', true)->get()->each(function (Automation $a) use (&$n) {
            try {
                $n += match ($a->trigger) {
                    'welcome' => $this->welcome($a),
                    'after_purchase' => $this->afterPurchase($a),
                    'win_back' => $this->winBack($a),
                    'trial_started', 'trial_expiring', 'trial_expired', 'license_expiring', 'license_expired' => $this->licenseTrigger($a),
                    'lead_follow_up' => $this->leadFollowUp($a),
                    'quote_follow_up' => $this->quoteFollowUp($a),
                    default => 0,
                };
            } catch (Throwable $e) {
                report($e);
            }
        });

        return $n;
    }

    protected function reachable(Automation $a)
    {
        // Service messages (payment confirmation, renewal reminders) still reach people who opted out of offers.
        $q = Contact::query()->when(! $a->isService(), fn ($q) => $q->whereNull('unsubscribed_at'));

        return $a->channel === 'email' ? $q->whereNotNull('email') : $q->whereNotNull('phone');
    }

    protected function welcome(Automation $a): int
    {
        $due = now()->subDays($a->delay_days);
        $contacts = $this->reachable($a)->where('email_opt_in', true)->whereJsonContains('sources', 'subscriber')
            ->where('opted_in_at', '>=', $a->active_since)->where('opted_in_at', '<=', $due)
            ->whereDoesntHave('messages', fn ($q) => $q->where('automation_id', $a->id))->limit(200)->get();

        return $this->queueFor($a, $contacts->map(fn ($c) => [$c->id, null])->all());
    }

    protected function afterPurchase(Automation $a): int
    {
        $orders = Order::where('payment_status', 'paid')->where('paid_at', '>=', $a->active_since)->where('paid_at', '<=', now()->subDays($a->delay_days))
            ->when($a->product_id, fn ($q) => $q->where('product_id', $a->product_id))
            ->orderBy('id')->limit(500)->get();
        $done = MarketingMessage::where('automation_id', $a->id)->whereIn('ref', $orders->map(fn ($o) => 'order-'.$o->id))->pluck('ref')->flip();
        $pairs = [];
        foreach ($orders->reject(fn ($o) => isset($done['order-'.$o->id]))->take(200) as $o) {
            $c = $this->reachable($a)->where(fn ($q) => $q->where('email', strtolower((string) $o->email))->when($o->user_id, fn ($q) => $q->orWhere('user_id', $o->user_id)))->first();
            if ($c) {
                $pairs[] = [$c->id, 'order-'.$o->id];
            } else {
                // Unsubscribed or unreachable: mark the order as handled so it is not looked at again.
                $pairs[] = [null, 'order-'.$o->id];
            }
        }

        return $this->queueFor($a, $pairs);
    }

    protected function winBack(Automation $a): int
    {
        // Once per quiet spell: the reference is the date of the last order, so a new purchase starts a new spell.
        $contacts = $this->reachable($a)->where('orders_count', '>', 0)
            ->where('last_order_at', '<=', now()->subDays(max(1, $a->delay_days)))
            ->where('last_order_at', '>=', now()->subDays(max(1, $a->delay_days) + 30))
            ->limit(200)->get()
            ->reject(fn ($c) => MarketingMessage::where('automation_id', $a->id)->where('contact_id', $c->id)->where('ref', 'since-'.$c->last_order_at->toDateString())->exists());

        return $this->queueFor($a, $contacts->map(fn ($c) => [$c->id, 'since-'.$c->last_order_at->toDateString()])->values()->all());
    }

    /**
     * Trials and term licenses (synced from the License Panel): trial started, trial ending in N days, trial ended
     * N days ago without a paid license, license ending in N days (7 / 3 / 1), license ended N days ago.
     */
    protected function licenseTrigger(Automation $a): int
    {
        $days = max(0, (int) $a->delay_days);
        $q = License::query()->with('user')->whereNotNull('user_id');
        $q = match ($a->trigger) {
            'trial_started' => $q->where('type', 'trial')->where('issued_at', '>=', $a->active_since)->where('issued_at', '<=', now()->subDays($days)),
            'trial_expiring' => $q->where('type', 'trial')->where('status', 'active')->where('expires_at', '>', now())->where('expires_at', '<=', now()->addDays(max(1, $days))),
            'trial_expired' => $q->where('type', 'trial')->where('expires_at', '>=', $a->active_since->copy()->subDays($days))->where('expires_at', '<=', now()->subDays($days)),
            'license_expiring' => $q->whereIn('type', ['term', 'subscription'])->where('status', 'active')->where('expires_at', '>', now())->where('expires_at', '<=', now()->addDays(max(1, $days))),
            default => $q->whereIn('type', ['term', 'subscription'])->whereNotIn('status', ['revoked', 'converted'])
                ->where('expires_at', '>=', $a->active_since->copy()->subDays($days))->where('expires_at', '<=', now()->subDays($days)),
        };
        $suffix = fn (License $l) => match ($a->trigger) {
            'trial_started' => '',
            'trial_expiring' => '-soon',
            'trial_expired' => '-end',
            default => '-'.$l->expires_at?->format('ymd'), // a renewed license is reminded again before its new end
        };
        $licenses = $q->orderBy('id')->limit(300)->get();
        if ($a->trigger === 'trial_expired') {
            // Only people who did not buy a paid license for the same product.
            $licenses = $licenses->reject(fn (License $l) => License::where('user_id', $l->user_id)->where('product_code', $l->product_code)->where('type', '!=', 'trial')->exists());
        }

        return $this->queueRefs($a, $licenses->map(fn (License $l) => [$l->user?->email, $l->user_id, 'license-'.$l->id.$suffix($l)])->all());
    }

    /** A license changed on the License Panel (webhook): queue the license and trial reminders now; the next run sends them. */
    public function licenseChanged(): int
    {
        $n = 0;
        Automation::where('is_active', true)->whereIn('trigger', ['trial_started', 'trial_expiring', 'trial_expired', 'license_expiring', 'license_expired'])->get()
            ->each(function (Automation $a) use (&$n) {
                try {
                    $n += $this->licenseTrigger($a);
                } catch (Throwable $e) {
                    report($e);
                }
            });

        return $n;
    }

    protected function leadFollowUp(Automation $a): int
    {
        $leads = Lead::query()->whereIn('status', ['new', 'contacted'])->whereNotNull('email')
            ->where('created_at', '>=', $a->active_since)->where('created_at', '<=', now()->subDays(max(0, (int) $a->delay_days)))
            ->orderBy('id')->limit(300)->get();

        return $this->queueRefs($a, $leads->map(fn (Lead $l) => [$l->email, null, 'lead-'.$l->id])->all());
    }

    protected function quoteFollowUp(Automation $a): int
    {
        $quotes = Quote::query()->whereIn('status', ['sent', 'viewed'])->whereNotNull('email')
            ->where('sent_at', '>=', $a->active_since)->where('sent_at', '<=', now()->subDays(max(0, (int) $a->delay_days)))
            ->orderBy('id')->limit(300)->get();

        return $this->queueRefs($a, $quotes->map(fn (Quote $q) => [$q->email, null, 'quote-'.$q->id])->all());
    }

    /** @param list<array{0:?string,1:?int,2:string}> $rows e-mail, account, reference: each reference gets one message per automation */
    protected function queueRefs(Automation $a, array $rows): int
    {
        if (! $rows) {
            return 0;
        }
        $done = MarketingMessage::where('automation_id', $a->id)->whereIn('ref', array_column($rows, 2))->pluck('ref')->flip();
        $pairs = [];
        foreach ($rows as [$email, $userId, $ref]) {
            if (isset($done[$ref]) || count($pairs) >= 200) {
                continue;
            }
            $done[$ref] = true;
            $c = $this->reachable($a)->where(fn ($q) => $q->where('email', strtolower((string) $email))->when($userId, fn ($q) => $q->orWhere('user_id', $userId)))->first();
            if (! $c && $a->isService() && $a->channel === 'email' && $email) {
                // A license holder who is not on the contact list yet still gets their service e-mail (renewal reminder).
                $c = $this->contacts->touch(['email' => $email, 'user_id' => $userId, 'name' => $userId ? User::whereKey($userId)->value('name') : null], 'customer');
            }
            $pairs[] = [$c?->id, $ref];
        }

        return $this->queueFor($a, $pairs);
    }

    /** @param list<array{0:?int,1:?string}> $pairs contact id + reference */
    protected function queueFor(Automation $a, array $pairs): int
    {
        $n = 0;
        foreach ($pairs as [$contactId, $ref]) {
            if ($contactId === null) {
                // Keep a trace so the order is not checked again; there is no one to send to.
                MarketingMessage::create(['automation_id' => $a->id, 'ref' => $ref, 'channel' => $a->channel, 'status' => 'skipped', 'error' => 'Unsubscribed or no contact']);

                continue;
            }
            MarketingMessage::create(['automation_id' => $a->id, 'contact_id' => $contactId, 'ref' => $ref, 'channel' => $a->channel, 'status' => 'queued']);
            $n++;
        }

        return $n;
    }
}
