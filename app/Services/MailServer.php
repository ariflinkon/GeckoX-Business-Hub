<?php

namespace App\Services;

use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The site's own mail server, set in Admin → Settings → E-mail (like WordPress's SMTP mailer): every e-mail the site
 * sends (orders, licenses, campaigns) goes out from your own mailbox. The password is stored encrypted.
 * Also checks the DNS records (SPF, DKIM, DMARC) that keep those e-mails out of spam.
 */
class MailServer
{
    /** Hostinger e-mail: the values to use when the mailbox is on Hostinger. */
    public const HOSTINGER = ['host' => 'smtp.hostinger.com', 'port' => 465, 'encryption' => 'ssl', 'spf' => '_spf.mail.hostinger.com', 'dkim' => ['hostingermail1', 'hostingermail2', 'hostingermail3']];

    public const ENCRYPTIONS = ['ssl' => 'SSL (port 465)', 'tls' => 'STARTTLS (port 587)', 'none' => 'None'];

    /** Point Laravel's mailer at the admin's mail server, when one is set. Runs once, when mail is first used. */
    public static function apply(): void
    {
        try {
            $m = app(Settings::class)->group('mail');
        } catch (Throwable) {
            return; // no settings table yet (fresh install)
        }
        if (($m['mailer'] ?? 'env') !== 'smtp' || blank($m['smtp_host'] ?? null) || blank($m['smtp_username'] ?? null)) {
            return;
        }
        $password = '';
        try {
            $password = filled($m['smtp_password_enc'] ?? null) ? Crypt::decryptString($m['smtp_password_enc']) : '';
        } catch (Throwable) {
        }
        $enc = $m['smtp_encryption'] ?? 'ssl';
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.scheme' => $enc === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => trim((string) $m['smtp_host']),
            'mail.mailers.smtp.port' => (int) ($m['smtp_port'] ?? 0) ?: ($enc === 'ssl' ? 465 : 587),
            'mail.mailers.smtp.username' => trim((string) $m['smtp_username']),
            'mail.mailers.smtp.password' => $password,
            'mail.mailers.smtp.timeout' => 20,
            'mail.mailers.smtp.local_domain' => self::domain(),
            'mail.from.address' => trim((string) ($m['from_address'] ?? '')) ?: trim((string) $m['smtp_username']),
            'mail.from.name' => t($m['from_name'] ?? null) ?: config('mail.from.name'),
        ]);
    }

    /** After saving: the next e-mail in this request uses the new values. */
    public static function refresh(): void
    {
        self::apply();
        Mail::purge('smtp');
        Mail::purge(config('mail.default'));
    }

    /** The domain e-mails are sent from (the part after @ in the From address). */
    public static function domain(): string
    {
        $from = (string) (setting('mail.from_address') ?: setting('mail.smtp_username') ?: config('mail.from.address'));

        return strtolower(trim(str_contains($from, '@') ? substr($from, strrpos($from, '@') + 1) : (parse_url((string) config('app.url'), PHP_URL_HOST) ?: '')));
    }

    /** @var callable(string, int): array */
    protected $lookup;

    public function __construct(?callable $lookup = null)
    {
        $this->lookup = $lookup ?? fn (string $name, int $type) => @dns_get_record($name, $type) ?: [];
    }

    /**
     * The checks that decide whether mail lands in the inbox, with the exact record to add when one is missing.
     *
     * @return list<array{key:string, label:string, ok:bool, warn:bool, found:?string, add:?array, note:string}>
     */
    public function check(?string $domain = null, bool $fresh = false): array
    {
        $domain = $domain ?: self::domain();
        if ($domain === '') {
            return [];
        }
        $key = 'mail-dns:'.$domain;
        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, now()->addMinutes(10), fn () => $this->run($domain));
    }

    protected function run(string $domain): array
    {
        $hostinger = str_contains(strtolower((string) setting('mail.smtp_host', '')), 'hostinger') || $this->mxIsHostinger($domain);
        $include = $hostinger ? self::HOSTINGER['spf'] : null;
        $rows = [];

        // MX: where replies and bounces go.
        $mx = array_map(fn ($r) => strtolower($r['target'] ?? ''), $this->dns($domain, DNS_MX));
        $rows[] = ['key' => 'mx', 'label' => 'MX (mailbox)', 'ok' => (bool) $mx, 'warn' => false, 'found' => implode(', ', $mx) ?: null,
            'add' => $mx ? null : ['MX', '@', $hostinger ? 'mx1.hostinger.com (priority 5) and mx2.hostinger.com (priority 10)' : "Your e-mail provider's MX records"],
            'note' => 'Without MX records, replies and bounces are lost and many inboxes distrust the domain.'];

        // SPF: which servers may send for the domain. Exactly one record.
        $spf = array_values(array_filter(array_map(fn ($r) => $r['txt'] ?? '', $this->dns($domain, DNS_TXT)), fn ($t) => str_starts_with(strtolower($t), 'v=spf1')));
        $hasInclude = $include ? (bool) array_filter($spf, fn ($t) => str_contains(strtolower($t), 'include:'.$include)) : (bool) $spf;
        $suggest = $include ? 'v=spf1 include:'.$include.' ~all' : 'v=spf1 a mx ~all';
        if (count($spf) === 1 && ! $hasInclude && $include) {
            $suggest = preg_replace('/\s+([~\-?+]all)\s*$/i', ' include:'.$include.' $1', $spf[0]) ?: $suggest;
        }
        $rows[] = ['key' => 'spf', 'label' => 'SPF', 'ok' => count($spf) === 1 && $hasInclude, 'warn' => count($spf) > 1, 'found' => implode(' | ', $spf) ?: null,
            'add' => count($spf) === 1 && $hasInclude ? null : ['TXT', '@', $suggest],
            'note' => count($spf) > 1 ? 'There is more than one SPF record. Keep only one: merge them into the record shown.' : 'Tells inboxes your mail server may send for '.$domain.'.'];

        // DKIM: a signature on every e-mail. Hostinger signs automatically once these records exist.
        $selectors = array_values(array_unique(array_filter([trim((string) setting('mail.dkim_selector', '')), ...($hostinger ? self::HOSTINGER['dkim'] : ['default', 'mail', 'dkim'])])));
        $found = null;
        foreach ($selectors as $sel) {
            $name = $sel.'._domainkey.'.$domain;
            $txt = implode('', array_map(fn ($r) => $r['txt'] ?? '', $this->dns($name, DNS_TXT)));
            $cname = $this->dns($name, DNS_CNAME)[0]['target'] ?? null;
            if (str_contains(strtolower($txt), 'p=') || $cname) {
                $found = $sel.': '.($cname ? 'CNAME → '.$cname : 'key found');
                break;
            }
        }
        $rows[] = ['key' => 'dkim', 'label' => 'DKIM', 'ok' => (bool) $found, 'warn' => false, 'found' => $found,
            'add' => $found ? null : ($hostinger
                ? ['CNAME', 'hostingermail1._domainkey (and 2, 3)', 'Copy the three DKIM records from hPanel → Emails → '.$domain.' → DNS settings / Authenticate domain']
                : ['TXT', 'selector._domainkey', 'Copy the DKIM key from your e-mail provider and type its selector below']),
            'note' => 'Signs each e-mail so inboxes know it was not changed and really comes from '.$domain.'.'];

        // DMARC: what inboxes do when SPF or DKIM fail, and where reports go.
        $dmarc = array_values(array_filter(array_map(fn ($r) => $r['txt'] ?? '', $this->dns('_dmarc.'.$domain, DNS_TXT)), fn ($t) => str_starts_with(strtolower($t), 'v=dmarc1')));
        $report = setting('mail.admin_email') ?: 'postmaster@'.$domain;
        $rows[] = ['key' => 'dmarc', 'label' => 'DMARC', 'ok' => (bool) $dmarc, 'warn' => $dmarc && str_contains(strtolower($dmarc[0]), 'p=none'), 'found' => $dmarc[0] ?? null,
            'add' => $dmarc ? null : ['TXT', '_dmarc', 'v=DMARC1; p=quarantine; adkim=r; aspf=r; rua=mailto:'.$report],
            'note' => $dmarc && str_contains(strtolower($dmarc[0]), 'p=none')
                ? 'Works, but p=none only watches. Once SPF and DKIM pass for a couple of weeks, change it to p=quarantine.'
                : 'Gmail and Yahoo require DMARC for bulk senders. Without it, more mail goes to spam.'];

        // Alignment: the From address must be the mailbox that logs in (or its alias) on the same domain.
        $user = strtolower(trim((string) setting('mail.smtp_username', '')));
        $from = strtolower(trim((string) (setting('mail.from_address') ?: $user)));
        if ($user !== '') {
            $same = $from === $user;
            $sameDomain = str_ends_with($from, '@'.$domain) && str_ends_with($user, '@'.$domain);
            $rows[] = ['key' => 'from', 'label' => 'From address', 'ok' => $same, 'warn' => ! $same && $sameDomain, 'found' => $from,
                'add' => null,
                'note' => $same ? 'Sent from the same mailbox that logs in, so SPF and DKIM line up.'
                    : ($sameDomain ? 'Different from the login mailbox. Make it an alias of '.$user.' in hPanel, or use '.$user.'.'
                        : 'Must be on '.$domain.' and match the login mailbox, or inboxes see it as spoofed.')];
        }

        return $rows;
    }

    protected function mxIsHostinger(string $domain): bool
    {
        foreach ($this->dns($domain, DNS_MX) as $r) {
            if (str_contains(strtolower($r['target'] ?? ''), 'hostinger')) {
                return true;
            }
        }

        return false;
    }

    protected function dns(string $name, int $type): array
    {
        try {
            return (array) ($this->lookup)($name, $type);
        } catch (Throwable) {
            return [];
        }
    }
}
