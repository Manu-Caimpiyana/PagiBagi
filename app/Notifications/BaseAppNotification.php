<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

abstract class BaseAppNotification extends Notification
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    abstract public function eventKey(): string;

    /**
     * @return array{
     *     event_key: string,
     *     category: string,
     *     action: string,
     *     title: string,
     *     message: string,
     *     target_url: string,
     *     entity_type: string,
     *     entity_id: int
     * }
     */
    abstract public function toDatabase(object $notifiable): array;
}
