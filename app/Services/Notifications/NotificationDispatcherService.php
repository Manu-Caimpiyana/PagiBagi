<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\BaseAppNotification;
use Illuminate\Support\Facades\Cache;

class NotificationDispatcherService
{
    /**
     * @param  iterable<int, User>  $recipients
     */
    public function dispatchUnique(iterable $recipients, BaseAppNotification $notification): void
    {
        $eventKey = $notification->eventKey();

        foreach ($recipients as $recipient) {
            Cache::lock("notify:{$eventKey}:{$recipient->id}", 10)->block(3, function () use ($recipient, $notification, $eventKey): void {
                $alreadySent = $recipient->notifications()
                    ->where('data->event_key', $eventKey)
                    ->exists();

                if (! $alreadySent) {
                    $recipient->notify($notification);
                }
            });
        }
    }

    /**
     * @param  string|array<int, string>  $entityType
     */
    public function markEntityNotificationsAsRead(User $user, string|array $entityType, int $entityId): int
    {
        return $user->unreadNotifications()
            ->whereIn('data->entity_type', (array) $entityType)
            ->where('data->entity_id', $entityId)
            ->update(['read_at' => now()]);
    }
}
