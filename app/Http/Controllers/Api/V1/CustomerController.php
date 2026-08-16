<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * List the authenticated designer's CRM customers.
     */
    public function index(Request $request)
    {
        $customers = $request->user()->customers()
            ->with('latestInvitation')
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return CustomerResource::collection($customers);
    }

    /**
     * Create a new CRM customer owned by the authenticated designer.
     */
    public function store(StoreCustomerRequest $request)
    {
        $data=$request->validated(); if(!empty($data['measurement_consent']))$data['measurement_consent_at']=now(); if(!empty($data['photograph_consent']))$data['photograph_consent_at']=now();
        $customer = $request->user()->customers()->create($data);

        return new CustomerResource($customer->load('latestInvitation'));
    }

    /**
     * Show a single CRM customer (must belong to the authenticated designer).
     */
    public function show(Request $request, Customer $customer)
    {
        $this->authorize('view', $customer);

        return new CustomerResource($customer->load('latestInvitation'));
    }

    /**
     * Update a CRM customer (must belong to the authenticated designer).
     */
    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        $this->authorize('update', $customer);

        $data=$request->validated(); if(array_key_exists('measurement_consent',$data))$data['measurement_consent_at']=$data['measurement_consent']?now():null; if(array_key_exists('photograph_consent',$data))$data['photograph_consent_at']=$data['photograph_consent']?now():null; $customer->update($data);

        return new CustomerResource($customer->load('latestInvitation'));
    }

    /**
     * Delete a CRM customer (must belong to the authenticated designer).
     */
    public function destroy(Request $request, Customer $customer)
    {
        $this->authorize('delete', $customer);

        $customer->delete();

        return response()->json(status: 204);
    }
}
