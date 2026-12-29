<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->role.'.dashboard');
    }

    public function admin(): View
    {
        return view('dashboards.admin', [
            'serviceCount' => Service::where('is_active', true)->count(),
            'staffCount' => User::activeStaff()->count(),
            'appointmentCount' => Appointment::count(),
            'salesTotal' => AppointmentService::completed()->sum('price_at_booking'),
            'appointments' => Appointment::with(['service', 'services', 'customer', 'staff'])->latest('start_at')->limit(6)->get(),
            'staffNames' => $this->staffNames(),
            'sales' => AppointmentService::sales()->with(['appointment.service', 'appointment.services', 'appointment.customer', 'staff'])->limit(5)->get(),
        ]);
    }

    public function staff(Request $request): View
    {
        $appointments = Appointment::with(['service', 'services', 'customer'])
            ->forStaff($request->user()->id)
            ->where('start_at', '>=', now())
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->orderBy('start_at')
            ->limit(6)
            ->get();

        return view('dashboards.staff', [
            'todayCount' => Appointment::forStaff($request->user()->id)->whereDate('start_at', today())->whereNot('status', 'cancelled')->count(),
            'pendingCount' => Appointment::forStaff($request->user()->id)->where('status', 'pending')->count(),
            'completedCount' => Appointment::forStaff($request->user()->id)->where('status', 'completed')->count(),
            'salesTotal' => AppointmentService::completed($request->user()->id)->sum('price_at_booking'),
            'appointments' => $appointments,
            'staffNames' => $this->staffNames(),
        ]);
    }

    public function customer(Request $request): View
    {
        $appointments = Appointment::with(['service', 'services', 'staff'])
            ->where('customer_id', $request->user()->id)
            ->latest('start_at')
            ->limit(5)
            ->get();

        return view('dashboards.customer', [
            'serviceCount' => Service::where('is_active', true)->count(),
            'upcomingCount' => Appointment::where('customer_id', $request->user()->id)->where('start_at', '>=', now())->whereIn('status', ['pending', 'confirmed'])->count(),
            'pendingCount' => Appointment::where('customer_id', $request->user()->id)->where('status', 'pending')->count(),
            'appointments' => $appointments,
            'staffNames' => $this->staffNames(),
        ]);
    }

    /**
     * @return Collection<int, string>
     */
    private function staffNames(): Collection
    {
        return User::where('role', 'staff')->pluck('name', 'id');
    }
}
