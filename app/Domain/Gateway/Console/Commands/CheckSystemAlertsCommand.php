<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class CheckSystemAlertsCommand extends Command
{
    protected $signature = 'gateway:check-alerts';
    protected $description = 'Controlla scadenze SSL, soglia disco, picchi errori 500/Fatal e ban Fail2Ban';

    public function handle(): int
    {
        $alerts = [];

        // 1. Controllo Certificati SSL Let's Encrypt
        foreach (glob('/etc/apache2/sites-enabled/*le-ssl*.conf') ?: [] as $conf) {
            $content = @file_get_contents($conf) ?: '';
            if (preg_match('/SSLCertificateFile\s+(\S+)/i', $content, $m) && is_readable($m[1])) {
                $certData = @openssl_x509_parse(@file_get_contents($m[1]) ?: '');
                if (!empty($certData['validTo_time_t'])) {
                    $daysLeft = (int)floor(($certData['validTo_time_t'] - time()) / 86400);
                    $vhost = basename($conf, '.conf');
                    if ($daysLeft < 5) {
                        $alerts[] = ['level' => 'critical', 'type' => 'SSL', 'msg' => "Certificato {$vhost} in scadenza tra {$daysLeft} giorni!"];
                    } elseif ($daysLeft < 14) {
                        $alerts[] = ['level' => 'warning', 'type' => 'SSL', 'msg' => "Certificato {$vhost} scade tra {$daysLeft} giorni."];
                    }
                }
            }
        }

        // 2. Soglia Disco Root
        $tot = @disk_total_space('/') ?: 0;
        $free = @disk_free_space('/') ?: 0;
        if ($tot > 0) {
            $usedPct = round((($tot - $free) / $tot) * 100, 1);
            if ($usedPct >= 92.0) {
                $alerts[] = ['level' => 'critical', 'type' => 'DISCO', 'msg' => "Spazio disco critico: {$usedPct}% occupato!"];
            } elseif ($usedPct >= 85.0) {
                $alerts[] = ['level' => 'warning', 'type' => 'DISCO', 'msg' => "Spazio disco elevato: {$usedPct}% occupato."];
            }
        }

        // 3. Picco Errori 500 / Fatal recenti (ultimi 64KB)
        if (is_readable('/var/log/apache2/error.log')) {
            $size = filesize('/var/log/apache2/error.log');
            $tail = file_get_contents('/var/log/apache2/error.log', false, null, max(0, $size - 65536)) ?: '';
            $fatalCount = preg_match_all('/(Fatal error|HTTP\/1\.[01]" 500|Uncaught)/i', $tail);
            if ($fatalCount >= 10) {
                $alerts[] = ['level' => 'critical', 'type' => 'ERRORI 500', 'msg' => "Rilevati {$fatalCount} errori critici/500 nei log recenti Apache."];
            }
        }

        // 4. Picco Ban Fail2Ban
        if (is_readable('/var/log/fail2ban.log')) {
            $size = filesize('/var/log/fail2ban.log');
            $tail = file_get_contents('/var/log/fail2ban.log', false, null, max(0, $size - 32768)) ?: '';
            $bans = preg_match_all('/\bBan\s+\d+\.\d+\.\d+\.\d+/', $tail);
            if ($bans >= 15) {
                $alerts[] = ['level' => 'warning', 'type' => 'FAIL2BAN', 'msg' => "Attività intrusione elevata: {$bans} IP bannati negli ultimi log."];
            }
        }

        Cache::put('gateway:alerts:active', [
            'checked_at' => now()->format('H:i:s'),
            'items' => $alerts,
        ], 3600);

        $this->info('Check alerts completato. Allarmi attivi: ' . count($alerts));
        return self::SUCCESS;
    }
}
