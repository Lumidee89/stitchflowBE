<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Notifications\OrderStatusUpdated;
use App\Services\DeliveryPromiseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * List orders, optionally filtered by status.
     *
     * Designers see every order they own. Customers see only the orders
     * tied to their linked CRM record (via customers.customer_user_id) - if
     * a customer login isn't linked to a CRM record yet, they see none.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = $user->isDesigner()
            ? $user->orders()
            : Order::whereHas('customer', fn (Builder $q) => $q->where('customer_user_id', $user->id));

        $orders = $query
            ->with(['customer'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return OrderResource::collection($orders);
    }

    /**
     * Create a new order for one of the designer's customers.
     */
    public function store(StoreOrderRequest $request, DeliveryPromiseService $promises)
    {
        $data = $request->validated();
        if (!empty($data['measurement_id']) || !empty($data['measurement_snapshot'])) {
            abort_unless($request->user()->customers()->whereKey($data['customer_id'])->where('measurement_consent',true)->exists(),422,'Client measurement consent is required for this order.');
        }
        $data['balance_due'] = $data['balance_due'] ?? ($data['price'] - ($data['deposit_paid'] ?? 0));
        // Set explicitly (rather than relying on the DB column default) so the
        // in-memory model has a value to write into statusHistory() below -
        // Eloquent doesn't pull DB-applied defaults back after an insert.
        $data['status'] = $data['status'] ?? OrderStatus::Pending->value;
        $prediction = $promises->predict($request->user(), $data['complexity'] ?? 'standard');
        $data['due_date'] = $data['due_date'] ?? $prediction['suggested_date'];
        $data['delivery_risk'] = $prediction['risk'];
        $data['delivery_prediction'] = $prediction;

        $order = $request->user()->orders()->create($data);

        // Seed the status history with the order's initial status.
        $order->statusHistory()->create([
            'status' => $order->status,
            'changed_at' => now(),
        ]);

        return new OrderResource($order->load(['customer', 'statusHistory', 'expenses']));
    }

    /**
     * Show a single order (must belong to the authenticated designer).
     */
    public function show(Request $request, Order $order)
    {
        $this->authorize('view', $order);

        return new OrderResource($order->load(['customer', 'statusHistory', 'payments', 'expenses', 'fitFeedback', 'wardrobeItem']));
    }

    /**
     * Update order details (not status - see updateStatus()).
     */
    public function update(UpdateOrderRequest $request, Order $order)
    {
        $this->authorize('update', $order);

        $order->update($request->validated());

        return new OrderResource($order->load(['customer']));
    }

    /**
     * Move an order to a new production-pipeline status and log it to the
     * order's status history so the app can render a timeline.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order)
    {
        $this->authorize('update', $order);

        $order->update(['status' => $request->validated('status')]);

        $order->statusHistory()->create([
            'status' => $order->status,
            'changed_at' => now(),
        ]);

        // "Every update automatically notifies the customer" - only fires if
        // this CRM record is linked to an actual StitchFlow login.
        $order->loadMissing('customer.account');
        $order->customer?->account?->notify(new OrderStatusUpdated($order));
        // Keep the designer's own activity feed complete as well.
        $request->user()->notify(new OrderStatusUpdated($order));

        if ($order->status === OrderStatus::Delivered) {
            $order->wardrobeItem()->updateOrCreate([], [
                'customer_id' => $order->customer_id, 'title' => $order->title,
                'delivered_at' => now()->toDateString(), 'occasion' => $order->group?->occasion,
            ]);
        }

        return new OrderResource($order->load(['customer', 'statusHistory']));
    }

    /**
     * Delete an order (must belong to the authenticated designer).
     */
    public function destroy(Request $request, Order $order)
    {
        $this->authorize('delete', $order);

        $order->delete();

        return response()->json(status: 204);
    }
}
