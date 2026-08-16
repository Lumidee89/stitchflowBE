<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Measurement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderMeasurementSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_preserves_the_selected_customer_measurement_snapshot(): void
    {
        $designer=User::factory()->create(['role'=>'designer']);
        $customer=Customer::create(['user_id'=>$designer->id,'name'=>'Ada Client','measurement_consent'=>true,'measurement_consent_at'=>now()]);
        $measurement=Measurement::create(['customer_id'=>$customer->id,'type'=>'female','fields'=>['bust'=>38,'waist'=>30],'version'=>1]);

        $this->actingAs($designer,'sanctum')->postJson('/api/v1/orders',[
            'customer_id'=>$customer->id,'measurement_id'=>$measurement->id,
            'measurement_snapshot'=>['type'=>'female','fields'=>['bust'=>38,'waist'=>30]],
            'title'=>'Evening gown','price'=>150000,
        ])->assertCreated()->assertJsonPath('data.measurement_id',$measurement->id)
          ->assertJsonPath('data.measurement_snapshot.fields.waist',30);

        $this->assertDatabaseHas('orders',['customer_id'=>$customer->id,'measurement_id'=>$measurement->id]);
    }

    public function test_order_rejects_a_measurement_from_another_customer(): void
    {
        $designer=User::factory()->create(['role'=>'designer']);
        $first=Customer::create(['user_id'=>$designer->id,'name'=>'First']);
        $second=Customer::create(['user_id'=>$designer->id,'name'=>'Second']);
        $measurement=Measurement::create(['customer_id'=>$second->id,'type'=>'female','fields'=>['waist'=>30],'version'=>1]);
        $this->actingAs($designer,'sanctum')->postJson('/api/v1/orders',[
            'customer_id'=>$first->id,'measurement_id'=>$measurement->id,'title'=>'Dress','price'=>100,
        ])->assertUnprocessable()->assertJsonValidationErrors('measurement_id');
    }
}
