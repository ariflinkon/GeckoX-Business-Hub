<?php

namespace App\Services;

use App\Models\ToolAudit;
use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * The administrator's side of an online tool: signed calls to its site/admin addresses. Numbers are read live and never kept.
 * A change needs a reason, is written down here with the person who made it, and the tool writes it down too.
 */
class ToolAdmin
{
    public const SILENT = 'The tool does not answer right now, so there is nothing to show. Try again in a minute.';

    public function __construct(protected OnlineTools $tools) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws RuntimeException with a message for the administrator
     */
    public function read(string $code, string $path, array $data = [], int $seconds = 10): array
    {
        if (! $this->tools->ready($code)) {
            throw new RuntimeException('The shared secret of this tool is not set on this website yet (see docs/online-tools.md).');
        }
        try {
            return $this->tools->call($code, "site/admin/$path", $data, $seconds);
        } catch (RequestException $e) {
            throw $e->response->serverError() ? $this->silent($code, $path, $e) : new RuntimeException(self::refusal($e), 1);
        } catch (Throwable $e) {
            throw $this->silent($code, $path, $e);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $details  what the audit log keeps when $data holds a file or a key
     * @return array<string, mixed>
     *
     * @throws RuntimeException with a message for the administrator
     */
    public function change(User $by, string $code, string $path, array $data, string $reason, ?string $subject = null, int $seconds = 20, ?array $details = null): array
    {
        abort_unless($by->isAdmin(), 403);
        $audit = self::note($by, $code, $path, $reason, $subject, $details ?? $data, 'sent');
        try {
            $answer = $this->read($code, $path, $data + ['admin' => $by->id, 'reason' => $reason, 'request' => (string) Str::uuid()], $seconds);
        } catch (RuntimeException $e) {
            // Code 1: the tool answered and said no.
            $e->getCode() === 1 && $audit->update(['result' => 'refused']);
            throw $e;
        }
        $audit->update(['result' => 'ok']);

        return $answer;
    }

    /** @param array<string, mixed> $details */
    public static function note(User $by, string $code, string $action, string $reason, ?string $subject = null, array $details = [], string $result = 'ok'): ToolAudit
    {
        return ToolAudit::create(['product_code' => $code, 'user_id' => $by->id, 'action' => $action, 'subject' => $subject === null ? null : Str::limit($subject, 110), 'reason' => $reason, 'details' => $details ?: null, 'result' => $result]);
    }

    protected function silent(string $code, string $path, Throwable $e): RuntimeException
    {
        Log::warning("Online tool $code did not answer site/admin/$path: ".Str::limit($e->getMessage(), 200));

        return new RuntimeException(self::SILENT);
    }

    protected static function refusal(RequestException $e): string
    {
        $fields = $e->response->json('error.details.fields') ?? $e->response->json('errors');
        if (is_array($fields) && $fields !== []) {
            return implode(' ', array_map(fn ($one) => implode(' ', (array) $one), $fields));
        }

        return match ($e->response->status()) {
            401 => 'The tool does not accept the shared secret of this website. Both .env files must have the same one.',
            404 => 'The tool does not know this address or record. It may be an older version.',
            default => (string) ($e->response->json('error.message') ?? $e->response->json('message') ?? 'The tool refused the request.'),
        };
    }
}
