<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StaffNotificationController extends Controller
{
    /**
     * Mark one booking, or all of them when none is given, as read by the
     * signed-in staff member.
     */
    public function read(Request $request, ?Appointment $appointment = null): RedirectResponse
    {
        AppointmentService::performedBy($request->user()->id)
            ->whereNull('staff_read_at')
            ->when($appointment !== null, fn ($query) => $query->where('appointment_id', $appointment->id))
            ->update(['staff_read_at' => now()]);

        return $appointment === null ? back() : redirect()->route('staff.appointments');
    }
}
