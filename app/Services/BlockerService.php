<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;

class BlockerService
{
    /**
     * Create a block request file and send a best-effort Telegram notification.
     *
     * @param string $ip
     * @param string $reason
     * @param int $score
     * @return array
     */
    public static function requestBlock(string $ip, string $reason = 'auto', int $score = 0): array
    {
        $dir = storage_path('blocks');
        File::ensureDirectoryExists($dir, 0750, true);

        $ts = time();
        $payload = [
            'ip'        => $ip,
            'reason'    => $reason,
            'score'     => $score,
            'timestamp' => date(DATE_ISO8601),
        ];

        $file = $dir . DIRECTORY_SEPARATOR . preg_replace('/[^A-Za-z0-9\._-]/', '_', $ip) . "_{$ts}.json";
        $written = @file_put_contents($file, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if ($written === false) {
            Log::error('Failed to write block request file', ['file' => $file, 'ip' => $ip]);
            return ['ok' => false, 'error' => 'write_failed'];
        }

        Log::info('Wrote block request file for agent', ['file' => $file, 'ip' => $ip, 'score' => $score]);

        // best-effort Telegram notify
        try {
            $token = env('TELEGRAM_BOT_TOKEN');
            $chat  = env('TELEGRAM_CHAT_ID');
            if (!empty($token) && !empty($chat)) {
                $text = "NIDS ALERT: {$ip}\nReason: {$reason}\nScore: {$score}\nTime: " . date('c');
                $res = Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chat,
                    'text'    => $text,
                ]);
                if ($res->ok()) {
                    Log::info('Telegram notification sent', ['ip' => $ip]);
                } else {
                    Log::warning('Telegram API returned non-ok', ['ip' => $ip, 'status' => $res->status(), 'body' => $res->body()]);
                }
            } else {
                Log::warning('Telegram not configured, skipping notify', ['ip' => $ip]);
            }
        } catch (\Throwable $e) {
            Log::error('Failed to send Telegram notification', ['ip' => $ip, 'error' => $e->getMessage()]);
        }

        return ['ok' => true, 'file' => $file];
    }
}