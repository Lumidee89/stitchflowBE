<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\OrderResource;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Services\DesignerRewardService;

class DashboardController extends Controller
{
    /**
     * GET /api/v1/dashboard/summary (designer-only)
     *
     * Single call that powers the mobile dashboard screen end to end.
     * Response shape:
     * {
     *   "today_revenue": 2400.00,                 // sum of payments.amount for this designer's orders, paid_at = today
     *   "outstanding_balances": {
     *     "total": 850.00,                         // sum of orders.balance_due where balance_due > 0
     *     "clients_pending": 3                      // distinct customers with an order that has balance_due > 0
     *   },
     *   "orders_in_production": {
     *     "count": 14,                              // orders not yet delivered (pending..ready)
     *     "due_this_week": 4                        // of those, due_date falls within the current Mon-Sun week
     *   },
     *   "today_revenue_change_pct": 12.5,           // % change vs yesterday's revenue (null if yesterday was 0)
     *   "todays_deliveries": [ OrderResource, ... ], // orders whose due_date is today
     *   "upcoming_appointments": [ AppointmentResource, ... ], // next 5 appointments from now
     *   "recent_clients": [ CustomerResource, ... ], // last 5 customers added
     *   "analytics_week": [120.0, 340.0, 210.0, ...] // revenue total per day, Mon..today (for the trend chart)
     * }
     */
    public function summary(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today();
        $range = $request->string('range')->value() === 'month' ? 'month' : 'week';
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();

        $todayRevenue = Payment::whereHas('order', fn ($q) => $q->where('user_id', $user->id))
            ->whereDate('paid_at', $today)
            ->sum('amount');

        $allTimeRevenue = Payment::whereHas('order', fn ($q) => $q->where('user_id', $user->id))
            ->sum('amount');

        $yesterdayRevenue = Payment::whereHas('order', fn ($q) => $q->where('user_id', $user->id))
            ->whereDate('paid_at', $today->copy()->subDay())
            ->sum('amount');

        $revenueChangePct = $yesterdayRevenue > 0
            ? round((($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1)
            : null;

        $analyticsStart = $range === 'month' ? $today->copy()->subDays(29) : $startOfWeek;
        $analyticsDays = $analyticsStart->diffInDays($today);
        $analytics = collect(range(0, $analyticsDays))
            ->map(function (int $offset) use ($user, $analyticsStart, $range) {
                $day = $analyticsStart->copy()->addDays($offset);

                $value = (float) Payment::whereHas('order', fn ($q) => $q->where('user_id', $user->id))
                    ->whereDate('paid_at', $day)
                    ->sum('amount');

                return [
                    'label' => $day->format($range === 'month' ? 'j M' : 'D'),
                    'value' => $value,
                ];
            })
            ->values()
            ->all();

        $outstandingOrders = $user->orders()->where('balance_due', '>', 0);
        $outstandingTotal = (clone $outstandingOrders)->sum('balance_due');
        $outstandingClients = (clone $outstandingOrders)->distinct('customer_id')->count('customer_id');

        $inProductionStatuses = array_map(fn (OrderStatus $s) => $s->value, OrderStatus::inProductionStatuses());
        $inProductionOrders = $user->orders()->whereIn('status', $inProductionStatuses);
        $inProductionCount = (clone $inProductionOrders)->count();
        $pipeline = array_map(fn (OrderStatus $status) => $status->value, OrderStatus::inProductionStatuses());
        $productionProgress = $inProductionCount === 0 ? 0 : (int) round(
            (clone $inProductionOrders)->get()->avg(function ($order) use ($pipeline) {
                $index = array_search($order->status->value, $pipeline, true);
                return (($index === false ? 0 : $index) + 1) / count($pipeline) * 100;
            })
        );
        $dueThisWeekCount = (clone $inProductionOrders)
            ->whereDate('due_date', '>=', $startOfWeek->toDateString())
            ->whereDate('due_date', '<=', $endOfWeek->toDateString())
            ->count();

        $todaysDeliveries = $user->orders()
            ->with('customer')
            ->whereDate('due_date', $today)
            ->get();

        $upcomingAppointments = $user->appointments()
            ->with('customer')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        $recentClients = $user->customers()
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'today_revenue' => (float) $todayRevenue,
            'all_time_revenue' => (float) $allTimeRevenue,
            'today_revenue_change_pct' => $revenueChangePct,
            'outstanding_balances' => [
                'total' => (float) $outstandingTotal,
                'clients_pending' => $outstandingClients,
            ],
            'orders_in_production' => [
                'count' => $inProductionCount,
                'due_this_week' => $dueThisWeekCount,
                'average_progress_pct' => $productionProgress,
            ],
            'todays_deliveries' => OrderResource::collection($todaysDeliveries),
            'upcoming_appointments' => AppointmentResource::collection($upcomingAppointments),
            'recent_clients' => CustomerResource::collection($recentClients),
            'analytics' => $analytics,
            // Kept for backward compatibility with older mobile builds.
            'analytics_week' => collect($analytics)->pluck('value')->all(),
            'rewards' => app(DesignerRewardService::class)->summary($user),
        ]);
    }
}
