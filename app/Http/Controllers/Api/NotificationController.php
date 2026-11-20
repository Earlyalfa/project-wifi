<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $unreadCount = Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
        $notifications = Notification::where('user_id', $userId)
            ->latest()
            ->take(20)
            ->get()
            ->map(fn (Notification $notification) => [
                'id' => $notification->id,
                'type' => $notification->type,
                'icon' => $notification->icon,
                'color' => $notification->color,
                'message' => $notification->message,
                'url' => $notification->url,
                'is_read' => $notification->is_read,
                'created_at' => $notification->created_at?->toIso8601String(),
                'time_ago' => $notification->created_at?->diffForHumans(),
            ])
            ->values();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
            'data' => [
                'unread_count' => $unreadCount,
                'notifications' => $notifications,
            ],
        ]);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(404);
        }

        $notification->update(['is_read' => true]);

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['message' => 'Semua notifikasi ditandai sudah dibaca.']);
    }
}
