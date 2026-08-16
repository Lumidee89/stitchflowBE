<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use App\Models\DesignerReward;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_designer_can_initialize_checkout_with_a_separate_billing_email(): void
    {
        config(['services.paystack.secret_key' => 'sk_test_example']);
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => ['authorization_url' => 'https://checkout.paystack.com/example', 'access_code' => 'code', 'reference' => 'provider-reference'],
        ])]);
        $designer = User::factory()->create(['role' => UserRole::Designer, 'email' => 'legacy@stitchflow.test']);

        $response = $this->actingAs($designer, 'sanctum')->postJson('/api/v1/subscription/initialize', [
            'plan' => 'monthly', 'billing_email' => 'designer@gmail.com',
        ]);

        $response->assertOk()->assertJsonPath('data.authorization_url', 'https://checkout.paystack.com/example');
        Http::assertSent(fn ($request) => $request['email'] === 'designer@gmail.com' && $request['amount'] === 300000);
    }

    public function test_clients_cannot_initialize_designer_subscription(): void
    {
        config(['services.paystack.secret_key' => 'sk_test_example']);
        $client = User::factory()->create(['role' => UserRole::Customer]);
        $this->actingAs($client, 'sanctum')->postJson('/api/v1/subscription/initialize', [
            'plan' => 'monthly', 'billing_email' => 'client@example.com',
        ])->assertForbidden();
    }

    public function test_reward_credit_can_fully_activate_monthly_subscription(): void
    {
        config(['services.paystack.secret_key'=>'sk_test_example']);
        $designer=User::factory()->create(['role'=>UserRole::Designer]);
        DesignerReward::create(['designer_id'=>$designer->id,'type'=>'milestone_bonus','event_key'=>'test-full-credit','amount_kobo'=>300000,'description'=>'Free month']);
        $this->actingAs($designer,'sanctum')->postJson('/api/v1/subscription/initialize',['plan'=>'monthly','billing_email'=>'designer@example.com'])
            ->assertOk()->assertJsonPath('data.fully_credited',true)->assertJsonPath('data.credit_applied',3000);
        $this->assertDatabaseHas('subscriptions',['user_id'=>$designer->id,'status'=>'active']);
        $this->assertSame(0,app(\App\Services\DesignerRewardService::class)->balance($designer));
    }
}
