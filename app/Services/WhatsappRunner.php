<?php

namespace App\Services;

use App\Models\SmsDevice;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Runs the built-in WhatsApp server (whatsapp-server/dist/geckox-wa.mjs) on the website's own hosting.
 *
 * Shared hosting has no service manager, so the per-minute cron (geckox:whatsapp) is the watchdog: it starts the
 * Node process when it is not running or stopped answering, and stops it when the server is switched off. The
 * WhatsApp session is saved in storage/app/whatsapp/<id>/auth, so a restart reconnects without a new scan.
 */
class WhatsappRunner
{
    public const NODE_VERSION = 'v22.23.5';

    public function dir(SmsDevice $device): string
    {
        return storage_path('app/whatsapp/'.$device->id);
    }

    public function script(): string
    {
        return base_path('whatsapp-server/dist/geckox-wa.mjs');
    }

    /** The Node.js binary: the admin's path, then the hosting's own installs, then one installed by geckox:whatsapp --install-node. */
    public function node(): ?string
    {
        $candidates = array_filter([
            setting('sms.whatsapp_node_path'),
            storage_path('app/node/bin/node'),
            // CloudLinux hosting (Hostinger): the LTS line Baileys is tested on first.
            '/opt/alt/alt-nodejs22/root/usr/bin/node', '/opt/alt/alt-nodejs24/root/usr/bin/node', '/opt/alt/alt-nodejs20/root/usr/bin/node',
            ...glob((getenv('HOME') ?: '/nonexistent').'/.nvm/versions/node/v2[0-9]*/bin/node') ?: [],
            '/usr/local/bin/node',
            '/usr/bin/node',
        ]);
        foreach ($candidates as $path) {
            if (is_file($path) && is_executable($path) && $this->nodeMajor($path) >= 20) {
                return $path;
            }
        }

        return null;
    }

    public function nodeMajor(string $path): int
    {
        $out = @shell_exec(escapeshellarg($path).' -v 2>/dev/null');

        return preg_match('/^v(\d+)\./', trim((string) $out), $m) ? (int) $m[1] : 0;
    }

    /** Writes the server's config (address + its own token) the first time, or when the token was revoked. */
    public function provision(SmsDevice $device): void
    {
        $dir = $this->dir($device);
        File::ensureDirectoryExists($dir, 0700);
        $file = $dir.'/config.json';
        $config = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if ($device->token_hash && is_array($config) && hash_equals($device->token_hash, SmsDevice::hashToken((string) ($config['token'] ?? '')))) {
            return;
        }
        $token = 'gxsms_'.Str::random(48);
        $device->forceFill(['token_hash' => SmsDevice::hashToken($token), 'pairing_code_hash' => null, 'pairing_expires_at' => null])->save();
        file_put_contents($file, json_encode(['server' => rtrim((string) config('app.url'), '/'), 'token' => $token], JSON_UNESCAPED_SLASHES));
        @chmod($file, 0600);
    }

    public function pid(SmsDevice $device): ?int
    {
        $pid = (int) @file_get_contents($this->dir($device).'/worker.pid');

        return $pid > 0 && $this->processAlive($pid) ? $pid : null;
    }

    public function isRunning(SmsDevice $device): bool
    {
        $alive = (int) @file_get_contents($this->dir($device).'/alive');

        return $this->pid($device) !== null && $alive > time() - 180;
    }

    protected function processAlive(int $pid): bool
    {
        if (is_dir('/proc/'.$pid)) {
            return str_contains((string) @file_get_contents('/proc/'.$pid.'/cmdline'), 'geckox-wa');
        }

        return function_exists('posix_kill') && @posix_kill($pid, 0);
    }

    public function start(SmsDevice $device): string
    {
        $node = $this->node();
        if (! $node) {
            $device->forceFill(['link_state' => 'no_node', 'link_error' => 'Node.js 20 or newer was not found on this hosting.', 'link_updated_at' => now()])->save();

            return 'no_node';
        }
        $this->provision($device);
        $dir = $this->dir($device);
        $log = $dir.'/worker.log';
        if (is_file($log) && filesize($log) > 2_000_000) {
            @rename($log, $log.'.1');
        }
        // Detached, so it keeps running after this cron run ends; low memory cap for shared hosting.
        // Only the node command goes to the background, with every stream redirected, so this call returns at once.
        $cmd = sprintf('nohup %s --max-old-space-size=200 %s %s >> %s 2>&1 < /dev/null & echo $!',
            escapeshellarg($node), escapeshellarg($this->script()), escapeshellarg($dir), escapeshellarg($log));
        $pid = (int) trim((string) shell_exec($cmd));
        if ($device->link_state === 'no_node') {
            $device->forceFill(['link_state' => null, 'link_error' => null])->save();
        }

        return $pid > 0 ? 'started '.$pid : 'failed';
    }

    public function stop(SmsDevice $device): bool
    {
        $pid = $this->pid($device);
        if ($pid && function_exists('posix_kill')) {
            return @posix_kill($pid, 15);
        }
        if ($pid) {
            @shell_exec('kill '.(int) $pid);

            return true;
        }

        return false;
    }

    /** One watchdog round for every built-in WhatsApp server. */
    public function tick(): array
    {
        $out = [];
        foreach (SmsDevice::where('channel', 'whatsapp')->where('runs_here', true)->get() as $device) {
            $running = $this->isRunning($device);
            if (! $device->is_active) {
                $out[$device->id] = $running && $this->stop($device) ? 'stopped' : 'off';

                continue;
            }
            if ($running) {
                $out[$device->id] = 'running';

                continue;
            }
            if ($this->pid($device)) {
                $this->stop($device); // hung: no heartbeat for 3 minutes
            }
            $out[$device->id] = $this->start($device);
        }

        return $out;
    }

    /** Downloads the official Node.js build into storage/app/node (for hosting without Node.js), checking its SHA-256. */
    public function installNode(): string
    {
        $arch = php_uname('m') === 'aarch64' ? 'arm64' : 'x64';
        $name = 'node-'.self::NODE_VERSION.'-linux-'.$arch;
        $base = 'https://nodejs.org/dist/'.self::NODE_VERSION.'/';
        $sums = (string) @file_get_contents($base.'SHASUMS256.txt');
        if (! preg_match('/^([a-f0-9]{64})\s+'.preg_quote($name, '/').'\.tar\.xz$/m', $sums, $m)) {
            throw new \RuntimeException('Could not read the Node.js checksums from nodejs.org.');
        }
        $tmp = storage_path('app/'.$name.'.tar.xz');
        if (! @copy($base.$name.'.tar.xz', $tmp) || hash_file('sha256', $tmp) !== $m[1]) {
            @unlink($tmp);
            throw new \RuntimeException('The Node.js download failed or did not match its checksum.');
        }
        $target = storage_path('app/node');
        File::deleteDirectory($target);
        File::ensureDirectoryExists($target);
        $res = shell_exec(sprintf('tar -xJf %s -C %s --strip-components=1 2>&1 && echo OK', escapeshellarg($tmp), escapeshellarg($target)));
        @unlink($tmp);
        if (! str_contains((string) $res, 'OK') || $this->nodeMajor($target.'/bin/node') < 20) {
            throw new \RuntimeException('Node.js was unpacked but does not run on this hosting: '.trim((string) $res));
        }

        return $target.'/bin/node';
    }
}
