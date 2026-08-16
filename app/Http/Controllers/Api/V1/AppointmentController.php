<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Appointment\StoreAppointmentRequest;
use App\Http\Requests\Appointment\UpdateAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    /**
     * List the authenticated designer's appointments, soonest first.
     */
    public function index(Request $request)
    {
        $appointments = $request->user()->appointments()
            ->with('customer')
            ->orderBy('starts_at')
            ->paginate($request->integer('per_page', 15));

        return AppointmentResource::collection($appointments);
    }

    /**
     * Create a new appointment for one of the designer's customers.
     */
    public function store(StoreAppointmentRequest $request)
    {
        $appointment = $request->user()->appointments()->create($request->validated());

        return new AppointmentResource($appointment->load('customer'));
    }

    /**
     * Show a single appointment (must belong to the authenticated designer).
     */
    public function show(Request $request, Appointment $appointment)
    {
        $this->authorize('view', $appointment);

        return new AppointmentResource($appointment->load('customer'));
    }

    /**
     * Update an appointment.
     */
    public function update(UpdateAppointmentRequest $request, Appointment $appointment)
    {
        $this->authorize('update', $appointment);

        $appointment->update($request->validated());

        return new AppointmentResource($appointment->load('customer'));
    }

    /**
     * Delete an appointment.
     */
    public function destroy(Request $request, Appointment $appointment)
    {
        $this->authorize('delete', $appointment);

        $appointment->delete();

        return response()->json(status: 204);
    }
}
