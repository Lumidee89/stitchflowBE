<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_designer_sees_correct_summary_numbers(): void
    {
        $designer = User::factory()->create(['role' => 'designer']);
        $customer = Customer::create([
            'user_id' => $designer->id,
            'name' => 'Demo Client',
        ]);

        // One order in production with an outstanding balance.
        $order = Order::create([
            'user_id' => $designer->id,
            'customer_id' => $customer->id,
            'title' => 'Wedding gown',
            'status' => 'sewing',
            'price' => 500,
            'deposit_paid' => 200,
            'balance_due' => 300,
            'due_date' => now()->toDateString(),
        ]);

        // A delivered order shouldn't count towards "in production".
        Order::create([
            'user_id' => $designer->id,
            'customer_id' => $customer->id,
            'title' => 'Past order',
            'status' => 'delivered',
            'price' => 200,
            'deposit_paid' => 200,
            'balance_due' => 0,
            'due_date' => now()->subMonth(),
        ]);

        Payment::create([
            'order_id' => $order->id,
            'amount' => 200,
            'method' => 'cash',
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($designer, 'sanctum')
            ->getJson('/api/v1/dashboard/summary');

        $response->assertOk()
            ->assertJsonPath('today_revenue', 200)
            ->assertJsonPath('outstanding_balances.total', 300)
            ->assertJsonPath('outstanding_balances.clients_pending', 1)
            ->assertJsonPath('orders_in_production.count', 1)
            ->assertJsonPath('orders_in_production.due_this_week', 1)
            ->assertJsonStructure([
                'today_revenue',
                'outstanding_balances' => ['total', 'clients_pending'],
                'orders_in_production' => ['count', 'due_this_week'],
                'todays_deliveries',
                'upcoming_appointments',
                'recent_clients',
            ]);
    }

    public function test_customer_role_cannot_access_dashboard(): void
    {
        $customerUser = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customerUser, 'sanctum')
            ->getJson('/api/v1/dashboard/summary')
            ->assertForbidden();
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->getJson('/api/v1/dashboard/summary')->assertUnauthorized();
    }
}
