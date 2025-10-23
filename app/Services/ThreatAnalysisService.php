<?php

namespace App\Services;

use App\Models\ZeekLog;
use App\Models\ThreatScore;
use App\Notifications\ThreatDetectedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use App\Services\BlockerService;

class ThreatAnalysisService
{
    /**
     * Ambang batas skor di mana notifikasi akan dipicu.
     */
    const THREAT_THRESHOLD = 100;

    /**
     * Menganalisis log yang masuk untuk potensi ancaman.
     *
     * @param ZeekLog $log
     * @return void
     */
    public function analyze(ZeekLog $log): void
    {
        // Cari skor ancaman untuk IP sumber, atau buat baru jika tidak ada.
        $threatScore = ThreatScore::firstOrCreate(
            ['ip_address' => $log->source_ip],
            ['details' => json_encode([])]
        );

        // Jika IP sudah pernah ditandai, abaikan analisis lebih lanjut untuk efisiensi.
        if ($threatScore->status !== 'monitoring') {
            return;
        }

        $newPoints = 0;
        $reason = null;

        // ===============================================
        // == MESIN ATURAN PENILAIAN ANCAMAN (SEDERHANA) ==
        // ===============================================

        // Aturan 1: Deteksi percobaan koneksi gagal ke port sensitif (SSH/RDP).
        // Setiap percobaan gagal menambah 10 poin.
        if (in_array($log->destination_port, [22, 3389]) && $log->conn_state === 'REJ') {
            $newPoints = 10;
            $reason = "Failed connection attempt to sensitive port {$log->destination_port}";
        }

        // (Anda bisa menambahkan aturan lain di sini di masa depan)
        // Contoh:
        // if (str_contains($log->service, 'http') && str_contains($log->some_other_field, 'sqlmap')) {
        //     $newPoints = 50;
        //     $reason = "Potential SQL Injection attempt detected.";
        // }

        // ===============================================

        // Jika ada penambahan skor dari aturan di atas
        if ($newPoints > 0) {
            $threatScore->score += $newPoints;

            $details = json_decode($threatScore->details, true) ?? [];
            $details[] = [
                'timestamp' => now()->toDateTimeString(),
                'reason' => $reason,
                'points' => $newPoints
            ];
            $threatScore->details = json_encode($details);
            
            $threatScore->save();
        }
        
        // Periksa apakah skor total sudah melewati ambang batas.
        if ($threatScore->score >= self::THREAT_THRESHOLD) {
            $this->triggerAlert($threatScore);
        }
    }

    /**
     * Memicu pengiriman notifikasi dan mengubah status IP.
     *
     * @param ThreatScore $threatScore
     * @return void
     */
    protected function triggerAlert($threatScore)
    {
        // Ambil Chat ID dari file .env
        $chatId = env('TELEGRAM_CHAT_ID');

        if (empty($chatId)) {
            Log::warning('ThreatAnalysisService: TELEGRAM_CHAT_ID is not configured; skipping notification', ['ip' => $threatScore->ip_address]);
        } else {
            try {
                Notification::route('telegram', $chatId)
                    ->notify(new ThreatDetectedNotification($threatScore));
            } catch (\Throwable $e) {
                Log::error('Failed to send Telegram notification', ['error' => $e->getMessage(), 'ip' => $threatScore->ip_address]);
            }
        }

        // Update status agar tidak mengirim notifikasi berulang kali
        $threatScore->status = 'alerted';
        $threatScore->save();

        // Optional: blokir IP
        if (env('THREAT_BLOCK_ENABLE', false)) {
            $ip = $threatScore->ip_address;

            // Jika THREAT_BLOCK_USE_AGENT = true, tulis file permintaan blok ke folder storage/blocks/
            // agar agen terpisah (running as root) dapat memprosesnya. Ini lebih aman daripada menjalankan iptables dari PHP.
            if (env('THREAT_BLOCK_USE_AGENT', true)) {
                try {
                    $blocksDir = storage_path('blocks');
                    if (!is_dir($blocksDir)) {
                        mkdir($blocksDir, 0750, true);
                    }

                    $payload = [
                        'ip' => $ip,
                        'reason' => 'Threat score threshold reached',
                        'score' => $threatScore->score,
                        'timestamp' => now()->toDateTimeString(),
                    ];

                    $filename = $blocksDir . DIRECTORY_SEPARATOR . $ip . '_' . time() . '.json';
                    file_put_contents($filename, json_encode($payload, JSON_PRETTY_PRINT));

                    Log::info('Wrote block request file for agent', ['file' => $filename, 'ip' => $ip]);
                } catch (\Throwable $e) {
                    Log::error('Failed to write block request file', ['error' => $e->getMessage(), 'ip' => $ip]);
                }
            } else {
                // Fallback: langsung jalankan perintah (masih membutuhkan privilege)
                $cmd = sprintf("/sbin/iptables -I INPUT -s %s -j DROP", escapeshellarg($ip));
                try {
                    Log::info('Attempting to block IP (direct)', ['ip' => $ip, 'cmd' => $cmd]);

                    $output = [];
                    $returnVar = -1;
                    exec($cmd . ' 2>&1', $output, $returnVar);

                    Log::info('Block command output', ['ip' => $ip, 'return' => $returnVar, 'output' => $output]);

                    if ($returnVar === 0) {
                        $threatScore->status = 'blocked';
                        $threatScore->save();
                    } else {
                        Log::warning('Block command did not succeed (non-zero exit)', ['ip' => $ip, 'return' => $returnVar]);
                    }
                } catch (\Throwable $e) {
                    Log::error('Failed to block IP (direct)', ['error' => $e->getMessage(), 'ip' => $ip]);
                }
            }
        }

        try {
            $res = BlockerService::requestBlock($threatScore->ip_address, 'threshold', $threatScore->score);
            // set model status to blocked so future logs are rejected immediately
            $threatScore->status = 'blocked';
            $threatScore->save();
            Log::info('ThreatScore marked blocked after blocker request', ['ip' => $threatScore->ip_address, 'file' => $res['file'] ?? null]);
        } catch (\Throwable $e) {
            Log::error('BlockerService failed in triggerAlert', ['ip' => $threatScore->ip_address, 'err' => $e->getMessage()]);
        }
    }
}

// in DashboardController@index (example)
$logs = ZeekLog::query()
    ->whereNotIn('source_ip', function($q){
        $q->select('ip_address')->from('threat_scores')->where('status','blocked');
    })
    ->orderBy('ts','desc')->limit(100)->get();
