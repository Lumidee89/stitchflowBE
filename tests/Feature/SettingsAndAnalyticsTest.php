<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($user, 'sanctum')->patchJson('/api/v1/settings', [
            'current_password' => 'old-password', 'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_dashboard_analytics_and_progress_come_from_persisted_records(): void
    {
        $designer=User::factory()->create(['role'=>'designer']);
        $customer=Customer::create(['user_id'=>$designer->id,'name'=>'Client']);
        $order=Order::create(['user_id'=>$designer->id,'customer_id'=>$customer->id,'title'=>'Dress','status'=>'sewing','price'=>500,'balance_due'=>300]);
        Payment::create(['order_id'=>$order->id,'amount'=>200,'method'=>'cash','paid_at'=>now()]);
        Payment::create(['order_id'=>$order->id,'amount'=>75,'method'=>'cash','paid_at'=>now()->subMonths(2)]);
        $response=$this->actingAs($designer,'sanctum')->getJson('/api/v1/dashboard/summary?range=month')->assertOk();
        $response->assertJsonPath('today_revenue',200)
            ->assertJsonPath('all_time_revenue',275)
            ->assertJsonPath('orders_in_production.average_progress_pct',50);
        $this->assertSame(200.0, (float) collect($response->json('analytics'))->sum('value'));
        $this->assertCount(30, $response->json('analytics'));
    }
}
