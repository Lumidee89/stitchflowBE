<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\DeliveryDueSoon;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * List the authenticated user's notifications (designer or customer),
     * newest first, with an unread_count so the app can badge the bell icon.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $orders = $user->isDesigner()
            ? $user->orders()
            : Order::whereHas('customer', fn ($q) => $q->where('customer_user_id', $user->id));
        $orders->where('status', '!=', 'delivered')->whereBetween('due_date', [now()->toDateString(), now()->addDays(2)->toDateString()])
            ->get()->each(function ($order) use ($user) {
                $alreadySent = $user->notifications()->where('type', DeliveryDueSoon::class)
                    ->where('created_at', '>=', now()->startOfDay())->get()
                    ->contains(fn ($n) => ($n->data['order_id'] ?? null) === $order->id);
                if (! $alreadySent) $user->notify(new DeliveryDueSoon($order));
            });
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->limit($request->integer('per_page', 30))
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->data['type'] ?? null,
                'title' => $n->data['title'] ?? null,
                'body' => $n->data['body'] ?? null,
                'data' => $n->data,
                'read_at' => $n->read_at,
                'created_at' => $n->created_at,
            ]);

        // Nested under "data" (rather than top-level alongside it) so it
        // matches every other endpoint's { data: ... } envelope that the
        // mobile client auto-unwraps.
        return response()->json([
            'data' => [
                'notifications' => $notifications,
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json(status: 204);
    }

    /**
     * Mark every notification for this user as read (e.g. on opening the list).
     */
    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(status: 204);
    }
}
