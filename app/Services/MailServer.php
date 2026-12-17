<?php

namespace App\Services;

use App\Services\Mail\MailSetup;

/**
 * The old name of the mail setup (before 2026-12-16 the site only had its own SMTP mailbox). Kept so older code and
 * tests keep working: everything now lives in App\Services\Mail\MailSetup (SMTP, PHP mail, the five API providers
 * with failover, and the DNS spam check).
 */
class MailServer extends MailSetup {}
