<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_designer_can_invite_and_new_client_can_accept(): void
    {
        $designer = User::factory()->create(['role'=>UserRole::Designer,'business_name'=>'Ada Atelier']);
        $customer = Customer::create(['user_id'=>$designer->id,'name'=>'Chioma Client','email'=>'chioma@example.com']);
        $invite = $this->actingAs($designer,'sanctum')->postJson("/api/v1/customers/{$customer->id}/invitation", ['email'=>'chioma@example.com'])
            ->assertCreated()->json('data');

        $this->getJson('/api/v1/invitations/'.$invite['token'])->assertOk()->assertJsonPath('data.designer.business_name','Ada Atelier');
        $this->postJson('/api/v1/invitations/'.$invite['token'].'/accept', [
            'name'=>'Chioma Client','email'=>'chioma@example.com','password'=>'password123','password_confirmation'=>'password123',
        ])->assertOk()->assertJsonPath('user.role','customer')->assertJsonStructure(['user','token']);

        $this->assertNotNull($customer->fresh()->customer_user_id);
        $this->assertDatabaseHas('designer_rewards', ['designer_id'=>$designer->id,'type'=>'client_onboarded','amount_kobo'=>30000]);
        $this->getJson('/api/v1/invitations/'.$invite['token'])->assertGone();
    }

    public function test_existing_client_account_can_join_another_designer(): void
    {
        $account = User::factory()->create(['role'=>UserRole::Customer,'email'=>'client@example.com','password'=>Hash::make('secret123')]);
        $designer = User::factory()->create(['role'=>UserRole::Designer]);
        $customer = Customer::create(['user_id'=>$designer->id,'name'=>'Existing Client','email'=>'client@example.com']);
        $token = $this->actingAs($designer,'sanctum')->postJson("/api/v1/customers/{$customer->id}/invitation", ['email'=>'client@example.com'])->json('data.token');

        $this->postJson('/api/v1/invitations/'.$token.'/accept', [
            'name'=>'Existing Client','email'=>'client@example.com','password'=>'secret123','password_confirmation'=>'secret123',
        ])->assertOk()->assertJsonPath('user.id',$account->id);
        $this->assertSame($account->id, $customer->fresh()->customer_user_id);
    }

    public function test_wrong_invited_email_cannot_accept(): void
    {
        $designer=User::factory()->create(['role'=>UserRole::Designer]);
        $customer=Customer::create(['user_id'=>$designer->id,'name'=>'Client','email'=>'right@example.com']);
        $token=$this->actingAs($designer,'sanctum')->postJson("/api/v1/customers/{$customer->id}/invitation",['email'=>'right@example.com'])->json('data.token');
        $this->postJson('/api/v1/invitations/'.$token.'/accept',['name'=>'Client','email'=>'wrong@example.com','password'=>'password123','password_confirmation'=>'password123'])->assertUnprocessable();
    }
}
