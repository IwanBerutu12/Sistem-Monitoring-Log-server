<?php

namespace App\Notifications;

use App\Models\ThreatScore;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class ThreatDetectedNotification extends Notification
{
    use Queueable;

    public $threatScore;

    public function __construct(ThreatScore $threatScore)
    {
        $this->threatScore = $threatScore;
    }

    public function via($notifiable)
    {
        return ['telegram'];
    }

    public function toTelegram($notifiable)
    {
        $ipAddress = $this->threatScore->ip_address;
        $score = $this->threatScore->score;

        return TelegramMessage::create()
            ->content("🔴 *Security Alert!* 🔴\n\nA high threat score has been detected.")
            ->line('')
            ->line("*IP Address:* `" . $ipAddress . "`")
            ->line("*Final Score:* " . $score)
            ->line("*Status:* " . $this->threatScore->status)
            ->line("*Time:* " . now()->toDateTimeString());
    }
}
