<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunicationFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_creates_an_in_app_notification(): void
    {
        $user = User::factory()->create(['email' => 'login@example.com', 'password' => 'password']);
        $this->postJson('/api/v1/auth/login', ['email'=>'login@example.com','password'=>'password'])->assertOk();
        $this->assertDatabaseHas('notifications', ['notifiable_id'=>$user->id]);
    }

    public function test_designer_and_linked_customer_can_exchange_messages(): void
    {
        $designer=User::factory()->create(['role'=>'designer']); $account=User::factory()->create(['role'=>'customer']);
        $customer=Customer::create(['user_id'=>$designer->id,'customer_user_id'=>$account->id,'name'=>'Client']);
        $this->actingAs($designer,'sanctum')->postJson("/api/v1/messages/{$customer->id}",['body'=>'Your fitting is ready'])->assertCreated();
        $this->actingAs($account,'sanctum')->getJson('/api/v1/messages')->assertOk()->assertJsonPath('data.0.body','Your fitting is ready');
        $this->actingAs($account,'sanctum')->postJson('/api/v1/messages',['body'=>'Thank you'])->assertCreated();
        $this->assertDatabaseCount('messages',2);
    }

    public function test_status_change_notifies_designer_and_customer(): void
    {
        $designer=User::factory()->create(['role'=>'designer']); $account=User::factory()->create(['role'=>'customer']);
        $customer=Customer::create(['user_id'=>$designer->id,'customer_user_id'=>$account->id,'name'=>'Client']);
        $order=Order::create(['user_id'=>$designer->id,'customer_id'=>$customer->id,'title'=>'Dress','price'=>100,'status'=>'sewing']);
        $this->actingAs($designer,'sanctum')->patchJson("/api/v1/orders/{$order->id}/status",['status'=>'ready'])->assertOk();
        $this->assertDatabaseCount('notifications',2);
    }
}
