<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_dashboard_with_recent_orders(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Designer, 'is_admin' => true]);
        $designer = User::factory()->create(['role' => UserRole::Designer, 'business_name' => 'Needle House']);
        $customer = Customer::create(['user_id' => $designer->id, 'name' => 'Ada Client']);
        Order::create(['user_id' => $designer->id, 'customer_id' => $customer->id, 'title' => 'Evening Gown']);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Needle House');
    }
}
