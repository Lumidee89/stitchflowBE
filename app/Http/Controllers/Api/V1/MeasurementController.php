<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Measurement\StoreMeasurementRequest;
use App\Http\Requests\Measurement\UpdateMeasurementRequest;
use App\Http\Resources\MeasurementResource;
use App\Models\Customer;
use App\Models\Measurement;
use Illuminate\Http\Request;

class MeasurementController extends Controller
{
    /**
     * List measurement versions for a customer (newest first).
     */
    public function index(Request $request, Customer $customer)
    {
        $this->authorize('view', $customer);

        return MeasurementResource::collection(
            $customer->measurements()->orderByDesc('version')->get()
        );
    }

    /**
     * Record a new measurement version for a customer. Version auto-increments.
     */
    public function store(StoreMeasurementRequest $request, Customer $customer)
    {
        $this->authorize('update', $customer);
        abort_unless($customer->measurement_consent,422,'Record the client’s measurement consent before storing measurements.');

        $nextVersion = $customer->measurements()->max('version') + 1;

        $measurement = $customer->measurements()->create([
            ...$request->validated(),
            'version' => $nextVersion,
        ]);

        return new MeasurementResource($measurement);
    }

    /**
     * Show a single measurement record.
     */
    public function show(Request $request, Measurement $measurement)
    {
        $this->authorize('view', $measurement->customer);

        return new MeasurementResource($measurement);
    }

    /**
     * Update a measurement record.
     */
    public function update(UpdateMeasurementRequest $request, Measurement $measurement)
    {
        $this->authorize('update', $measurement->customer);

        $measurement->update($request->validated());

        return new MeasurementResource($measurement);
    }

    /**
     * Delete a measurement record.
     */
    public function destroy(Request $request, Measurement $measurement)
    {
        $this->authorize('update', $measurement->customer);

        $measurement->delete();

        return response()->json(status: 204);
    }
}
