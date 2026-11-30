<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * php artisan share
 *
 * Gives the site a public https link (free Cloudflare quick tunnel) so customers can scan the
 * table QR codes from any phone, on mobile data too. The link is saved as the "QR code address",
 * so the QR codes in Admin → Tables point to it while this command is running.
 *
 * The link changes every time the command is started. For a real restaurant, host the site on
 * a domain and put that domain in Admin → Settings → QR code address instead.
 */
class SharePublic extends Command
{
    protected $signature = 'share {--port=8000 : Local port used for the tunnel}';

    protected $description = 'Open the site to the internet with a temporary public link and point the QR codes to it';

    /** @var Process[] */
    private array $processes = [];

    private ?string $previousUrl = null;

    public function handle(): int
    {
        $cloudflared = $this->findCloudflared();
        if (! $cloudflared) {
            $this->error('cloudflared is not installed. Install it: winget install Cloudflare.cloudflared');

            return self::FAILURE;
        }

        $port = (int) $this->option('port');
        $this->previousUrl = (string) Setting::get('public_url');

        // Clean up on Ctrl+C (Windows) so the QR address never points at a dead link.
        if (function_exists('sapi_windows_set_ctrl_handler')) {
            sapi_windows_set_ctrl_handler(function () {
                $this->shutdown();
                exit(0);
            });
        }

        // 1. Local web server, reachable only from this PC (127.0.0.1).
        $server = new Process([PHP_BINARY, 'artisan', 'serve', '--host=127.0.0.1', '--port='.$port], base_path());
        $server->setTimeout(null);
        $server->start();
        $this->processes[] = $server;

        // 2. Tunnel from the internet to that local server.
        $tunnel = new Process([$cloudflared, 'tunnel', '--no-autoupdate', '--url', 'http://127.0.0.1:'.$port]);
        $tunnel->setTimeout(null);
        $tunnel->start();
        $this->processes[] = $tunnel;

        $this->info('Starting the public link, please wait…');

        $url = null;
        $log = '';
        $deadline = time() + 60;
        while (time() < $deadline && $tunnel->isRunning() && ! $url) {
            $log .= $tunnel->getIncrementalErrorOutput().$tunnel->getIncrementalOutput();
            if (preg_match('#https://[a-z0-9-]+\.trycloudflare\.com#', $log, $m)) {
                $url = $m[0];
            }
            usleep(300000);
        }

        if (! $url) {
            $this->error('Could not get a public link. Check your internet connection.');
            $this->line(trim(substr($log, -800)));
            $this->shutdown();

            return self::FAILURE;
        }

        Setting::put(['public_url' => $url]);

        $this->newLine();
        $this->line('  <fg=green;options=bold>Your site is live on the internet:</>');
        $this->line('  <options=bold>'.$url.'</>');
        $this->newLine();
        $this->line('  Customer (Table 05):  '.$url.'/t/05');
        $this->line('  Owner dashboard:      '.$url.'/admin');
        $this->newLine();
        $this->line('  The table QR codes now point to this link. Open Admin → Tables & QR and scan again.');
        $this->line('  Works on WiFi and mobile data. It can take a minute before the link starts working.');
        $this->warn('  Anyone with this link can open the site. Change the demo staff passwords first.');
        $this->warn('  The link changes each time. Keep this window open; press Ctrl+C to stop.');
        $this->newLine();

        while ($tunnel->isRunning() && $server->isRunning()) {
            $tunnel->getIncrementalErrorOutput(); // drain buffers
            $server->getIncrementalOutput();
            $server->getIncrementalErrorOutput();
            sleep(1);
        }

        $this->error('The public link stopped.');
        $this->shutdown();

        return self::FAILURE;
    }

    private function shutdown(): void
    {
        foreach ($this->processes as $process) {
            if ($process->isRunning()) {
                $process->stop(2);
            }
        }

        // Put back the address that was set before (a real domain, or empty).
        $previous = str_contains((string) $this->previousUrl, 'trycloudflare.com') ? '' : (string) $this->previousUrl;
        Setting::put(['public_url' => $previous]);
    }

    private function findCloudflared(): ?string
    {
        $candidates = [
            'C:\\Program Files (x86)\\cloudflared\\cloudflared.exe',
            'C:\\Program Files\\cloudflared\\cloudflared.exe',
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $found = trim((string) shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where cloudflared 2>NUL' : 'command -v cloudflared'));

        return $found !== '' ? strtok($found, "\r\n") : null;
    }
}
