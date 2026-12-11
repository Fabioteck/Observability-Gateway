<?php
namespace App\Domain\Metrics\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class CollectMetricsCommand extends Command {
    protected $signature = 'metrics:collect {--store : Forza lo storico immediato}';
    protected $description = 'Raccoglie telemetria Bare Metal RPi e aggiorna Redis/PostgreSQL';

    public function handle(): int {
        $temp = @file_get_contents('/sys/class/thermal/thermal_zone0/temp');
        $temperature = $temp ? (float)$temp / 1000 : 0.0;

        $cpuData = $this->getMemoryAndCpuStats();
        $ramStats = $this->getRamStats();

        $diskTotal = disk_total_space('/');
        $diskFree = disk_free_space('/');
        $diskUsage = $diskTotal > 0 ? round((($diskTotal - $diskFree) / $diskTotal) * 100, 2) : 0.0;

        $payload = [
            'cpu_temperature' => $temperature,
            'cpu_usage_total' => $cpuData['total'],
            'cpu_cores_usage' => $cpuData['cores'],
            'ram_total' => $ramStats['total'],
            'ram_used' => $ramStats['used'],
            'disk_usage_percentage' => $diskUsage,
            'updated_at' => now()->toIso8601String(),
        ];

        Redis::set('metrics:live', json_encode($payload));

        if ($this->option('store') || now()->minute % 5 === 0) {
            DB::table('host_metrics')->insert([
                'cpu_temperature' => $payload['cpu_temperature'],
                'cpu_usage_total' => $payload['cpu_usage_total'],
                'cpu_cores_usage' => json_encode($payload['cpu_cores_usage']),
                'ram_total' => $payload['ram_total'],
                'ram_used' => $payload['ram_used'],
                'disk_usage_percentage' => $payload['disk_usage_percentage'],
                'created_at' => now(),
            ]);
        }
        return Command::SUCCESS;
    }

    private function getMemoryAndCpuStats(): array {
        $s1 = $this->parseProcStat(); usleep(100000); $s2 = $this->parseProcStat();
        $cores = []; $total = $this->calculateCpuDelta($s1['total'], $s2['total']);
        foreach ($s1['cores'] as $id => $met) {
            if (isset($s2['cores'][$id])) { $cores[$id] = $this->calculateCpuDelta($met, $s2['cores'][$id]); }
        }
        return ['total' => $total, 'cores' => $cores];
    }

    private function parseProcStat(): array {
        $lines = explode("\n", (string)@file_get_contents('/proc/stat'));
        $cores = []; $total = [];
        foreach ($lines as $l) {
            $l = trim($l);
            if (preg_match('/^cpu\s+/', $l)) {
                $total = array_values(array_filter(explode(' ', preg_replace('/\s+/', ' ', $l)))); array_shift($total);
            } elseif (preg_match('/^cpu([0-9]+)\s+/', $l, $m)) {
                $data = array_values(array_filter(explode(' ', preg_replace('/\s+/', ' ', $l)))); array_shift($data);
                $cores['core_' . $m[1]] = $data;
            }
        }
        return ['total' => $total, 'cores' => $cores];
    }

    private function calculateCpuDelta(array $s, array $e): float {
        if (empty($s) || empty($e)) return 0.0;
        $tDelta = array_sum($e) - array_sum($s);
        $iDelta = (float)($e[3] ?? 0.0) - (float)($s[3] ?? 0.0);
        return $tDelta > 0 ? round((($tDelta - $iDelta) / $tDelta) * 100, 2) : 0.0;
    }

    private function getRamStats(): array {
        $m = @file_get_contents('/proc/meminfo'); if (!$m) return ['total' => 0, 'used' => 0];
        preg_match('/MemTotal:\s+([0-9]+)/', $m, $t); preg_match('/MemAvailable:\s+([0-9]+)/', $m, $a);
        $tot = isset($t[1]) ? (int)$t[1] * 1024 : 0; $av = isset($a[1]) ? (int)$a[1] * 1024 : 0;
        return ['total' => $tot, 'used' => $tot - $av];
    }
}
