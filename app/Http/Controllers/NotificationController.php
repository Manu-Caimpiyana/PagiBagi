<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tab' => ['nullable', 'in:unread,all'],
        ]);

        $activeTab = $validated['tab'] ?? 'unread';
        $user = $request->user();

        $query = $user->notifications()->latest();
        if ($activeTab === 'unread') {
            $query->whereNull('read_at');
        }

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = $user->unreadNotifications()->count();
        $totalCount = $user->notifications()->count();

        return view('notifikasi.index', compact(
            'notifications',
            'activeTab',
            'unreadCount',
            'totalCount',
        ));
    }

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $unreadCount = $user->unreadNotifications()->count();

        $items = $user->notifications()
            ->latest()
            ->take(10)
            ->get()
            ->map(function (DatabaseNotification $notification): array {
                $data = is_array($notification->data) ? $notification->data : [];

                return [
                    'id' => $notification->id,
                    'category' => (string) ($data['category'] ?? 'system'),
                    'title' => (string) ($data['title'] ?? 'Notifikasi'),
                    'message' => (string) ($data['message'] ?? ''),
                    'is_unread' => is_null($notification->read_at),
                    'time_ago' => $notification->created_at?->diffForHumans() ?? '',
                    'open_url' => route('notifikasi.open', $notification->id, false),
                ];
            })
            ->values();

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $items,
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $record = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        if (is_null($record->read_at)) {
            $record->markAsRead();
        }

        $targetUrl = (string) ($record->data['target_url'] ?? '');
        $isSafeInternalPath = str_starts_with($targetUrl, '/') && ! str_starts_with($targetUrl, '//');

        if (! $isSafeInternalPath) {
            return redirect()->route($request->user()->dashboardRouteName());
        }

        return redirect()->to($targetUrl);
    }

    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => 0]);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
}
