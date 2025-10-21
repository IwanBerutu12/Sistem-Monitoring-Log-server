<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Notification;
use App\Notifications\ThreatDetectedNotification;
use App\Models\ThreatScore;

$chatId = env('TELEGRAM_CHAT_ID');
if (empty($chatId)) {
    echo "TELEGRAM_CHAT_ID is not set in environment.\n";
    exit(1);
}

$ts = new ThreatScore();
$ts->ip_address = '198.51.100.250';
$ts->score = 999;
$ts->status = 'alerted';

try {
    Notification::route('telegram', $chatId)->notify(new ThreatDetectedNotification($ts));
    echo "Notification dispatched (check Telegram chat).\n";
} catch (\Throwable $e) {
    echo "Failed to send notification: " . $e->getMessage() . "\n";
}
