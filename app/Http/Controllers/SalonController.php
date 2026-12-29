<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\GcashAccount;
use App\Models\RecurringSchedule;
use App\Models\SalonHour;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SlotHold;
use App\Models\StaffRole;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalonController extends Controller
{
    public function services(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['archived', 'prices'], true) ? $request->query('tab') : 'active';
        $query = $tab === 'prices'
            ? Service::with(['prices' => fn ($prices) => $prices->with('editor')->oldest('id')])
                ->when($request->integer('service'), fn ($services, int $id) => $services->whereKey($id))
                ->orderBy('name')
            : Service::where('is_active', $tab === 'active')->latest();

        return view('admin.services', [
            'tab' => $tab,
            'services' => $query->paginate(10)->withQueryString(),
            'serviceOptions' => Service::orderBy('name')->pluck('name', 'id'),
            'categories' => ServiceCategory::orderBy('name')->pluck('name'),
        ]);
    }

    public function storeService(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...$this->serviceRules(),
            'image' => ['nullable', 'image', 'max:4096'],
        ]);
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('services', 'public');
        }
        $data['is_active'] = true;
        Service::create($data);

        return back()->with('success', 'Service added successfully.');
    }

    /**
     * Bookings already made keep the price they were booked at.
     */
    public function updateService(Request $request, Service $service): RedirectResponse
    {
        $service->update($request->validate($this->serviceRules()));

        return back()->with('success', "{$service->name} is saved.");
    }

    public function archiveService(Service $service): RedirectResponse
    {
        $service->update(['is_active' => false]);

        return back()->with('success', "{$service->name} is archived.");
    }

    public function restoreService(Service $service): RedirectResponse
    {
        $service->update(['is_active' => true]);

        return back()->with('success', "{$service->name} is available again.");
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function serviceRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', Rule::exists('service_categories', 'name')],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:480'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    public function staff(Request $request): View
    {
        $showArchived = $request->query('tab') === 'archived';
        $staff = User::where('role', 'staff')
            ->when($showArchived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->with('staffRoles')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.staff', [
            'showArchived' => $showArchived,
            'staff' => $staff,
            'upcomingCounts' => $staff->getCollection()->mapWithKeys(fn (User $member): array => [
                $member->id => Appointment::forStaff($member->id)->whereIn('status', ['pending', 'confirmed'])->where('start_at', '>=', now())->count(),
            ]),
            'specialties' => StaffRole::orderBy('role_name')->get(),
        ]);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'image' => ['nullable', 'image', 'max:4096'],
            'specialties' => ['nullable', 'array'],
            'specialties.*' => ['integer', Rule::exists('staff_roles', 'id')],
        ]);
        $specialties = $data['specialties'] ?? [];
        unset($data['specialties']);
        $data['role'] = 'staff';
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('staff', 'public');
        }
        $staff = User::create($data);

        $staff->staffRoles()->sync($specialties);

        // Start with Monday to Friday during salon hours, with a 1 PM break
        $salonHours = SalonHour::all()->keyBy('day_of_week');
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
            $opens = $salonHours->get($day)?->opens_at?->format('H:i:s');
            $closes = $salonHours->get($day)?->closes_at?->format('H:i:s');
            $isOpen = $opens !== null && $closes !== null;
            $hasBreak = $isOpen && $opens < '13:00:00' && $closes > '14:00:00';
            RecurringSchedule::create([
                'staff_id' => $staff->id,
                'day_of_week' => $day,
                'schedule_status' => $isOpen ? 'working' : 'day_off',
                'starts_at' => $isOpen ? $opens : null,
                'ends_at' => $isOpen ? $closes : null,
                'break_start' => $hasBreak ? '13:00:00' : null,
                'break_end' => $hasBreak ? '14:00:00' : null,
            ]);
        }

        return back()->with('success', 'Staff account created. They work Monday to Friday during salon hours for now. You can change this on the Staff schedules page.');
    }

    public function adminAppointments(): View
    {
        return view('admin.appointments', [
            'staffNames' => User::where('role', 'staff')->pluck('name', 'id'),
            'appointments' => Appointment::with(['service', 'services', 'customer', 'staff'])->whereNot('status', 'completed')->latest('start_at')->paginate(12),
        ]);
    }

    public function sales(): View
    {
        return view('admin.sales', [
            'sales' => AppointmentService::sales()->with(['appointment.service', 'appointment.services', 'appointment.customer', 'appointment.staff', 'staff'])->paginate(12),
            'staffNames' => User::where('role', 'staff')->pluck('name', 'id'),
            'salesTotal' => AppointmentService::completed()->sum('price_at_booking'),
        ]);
    }

    public function browseServices(): View
    {
        return view('customer.services', ['services' => Service::where('is_active', true)->orderBy('category')->get()]);
    }

    public function bookingForm(Request $request, $service_id = null): View
    {
        $services = Service::where('is_active', true)->orderBy('category')->get();
        $selectedService = $service_id ? $services->firstWhere('id', (int) $service_id) : null;
        $staff = User::activeStaff()->with('staffRoles')->orderBy('name')->get();

        return view('customer.booking', [
            'services' => $services,
            'selectedService' => $selectedService,
            'staff' => $staff,
            'categoryRoles' => ServiceCategory::requiredRoles(),
            'salonHours' => SalonHour::summary(),
            'gcash' => GcashAccount::first(),
        ]);
    }

    /**
     * Store a new appointment with one staff member assigned per service.
     *
     * The client submits parallel arrays: service_id[] and staff_id[]. When a
     * single staff member covers every selected service, staff_id may be sent
     * once and is applied to all services.
     */
    public function book(Request $request): RedirectResponse
    {
        if (! GcashAccount::exists()) {
            return back()->with('error', 'Online booking is closed because GCash payment is not available yet. Please contact the salon.')->withInput();
        }

        $this->normalizePaymentReference($request);
        $data = $request->validate([
            'payment_option' => ['required', Rule::in(['half', 'full'])],
            'payment_reference' => $this->paymentReferenceRules(),
            'payment_proof' => $this->paymentProofRules(),
            'service_id' => ['required', 'array', 'min:1'],
            'service_id.*' => ['required', 'integer', 'distinct', 'exists:services,id'],
            'staff_id' => ['required', 'array', 'min:1'],
            'staff_id.*' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'staff')->whereNull('archived_at')],
            'start_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], $this->paymentMessages());

        // Get services and validate they are all active
        $services = Service::whereIn('id', $data['service_id'])->where('is_active', true)->get();
        if ($services->count() !== count(array_unique($data['service_id']))) {
            return back()->withErrors(['service_id' => 'One or more selected services are not available.'])->withInput();
        }

        // Resolve per-service staff: one id covers all services, otherwise the
        // arrays must line up (service_id[i] is handled by staff_id[i])
        $staffIds = $data['staff_id'];
        if (count($staffIds) === 1) {
            $staffIds = array_fill(0, count($data['service_id']), $staffIds[0]);
        }
        if (count($staffIds) !== count($data['service_id'])) {
            return back()->withErrors(['staff_id' => 'Please choose a staff member for each selected service.'])->withInput();
        }

        $assigned = [];
        foreach ($data['service_id'] as $index => $serviceId) {
            $assigned[$serviceId] = (int) $staffIds[$index];
        }

        // Verify each staff member is qualified for their assigned services
        $staffRoleNames = User::whereIn('id', array_unique(array_values($assigned)))
            ->with('staffRoles')
            ->get()
            ->mapWithKeys(fn (User $user): array => [$user->id => $user->staffRoles->pluck('role_name')->all()]);
        $categoryRoles = ServiceCategory::requiredRoles();
        foreach ($services as $service) {
            $requiredRole = $categoryRoles[$service->category] ?? null;
            if ($requiredRole === null) {
                continue;
            }
            $staffId = $assigned[$service->id];
            if (! in_array($requiredRole, $staffRoleNames[$staffId] ?? [], true)) {
                return back()->withErrors([
                    'staff_id' => "The chosen staff member is not qualified for {$service->name}.",
                ])->withInput();
            }
        }

        // Services are done one after another, in the order they were chosen
        $segments = [];
        $offset = 0;
        foreach ($data['service_id'] as $serviceId) {
            $service = $services->firstWhere('id', $serviceId);
            $segments[] = ['service_id' => $service->id, 'staff_id' => $assigned[$service->id], 'offset' => $offset, 'minutes' => $service->duration_minutes];
            $offset += $service->duration_minutes;
        }

        $start = Carbon::parse($data['start_at']);
        $salonWindow = SalonHour::windowOn($start);
        if ($salonWindow === null) {
            return back()->withErrors(['start_at' => 'The salon is closed on that day. Please choose another date.'])->withInput();
        }

        if ($start->lt($salonWindow['opens']) || $start->copy()->addMinutes($offset)->gt($salonWindow['closes'])) {
            return back()->withErrors(['start_at' => "Appointments must start and finish between {$salonWindow['opens']->format('g:i A')} and {$salonWindow['closes']->format('g:i A')}."])->withInput();
        }

        // Checking and saving happen under one lock, so two people cannot both get a time
        return $this->whileBookingLocked(function () use ($request, $data, $services, $segments, $start): RedirectResponse {
            if (! $this->segmentsAreFree($segments, $start, $this->busyWindows($start, $request->user()->id))) {
                return back()->withErrors(['start_at' => 'That time is no longer available. Please choose another slot.'])->withInput();
            }

            // Create appointment and per-service pivot records
            $total = (float) $services->sum('price');
            $paymentAmount = $data['payment_option'] === 'half' ? round($total / 2, 2) : $total;
            $proofPath = $request->file('payment_proof')->store('payment-proofs', 'local');

            DB::transaction(function () use ($request, $data, $services, $segments, $paymentAmount, $proofPath): void {
                $lead = $segments[0];

                $appointment = Appointment::create([
                    'customer_id' => $request->user()->id,
                    'service_id' => $lead['service_id'],
                    'staff_id' => $lead['staff_id'],
                    'start_at' => $data['start_at'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'pending',
                    'payment_option' => $data['payment_option'],
                    'payment_amount' => $paymentAmount,
                    'payment_reference' => $data['payment_reference'],
                    'payment_proof_path' => $proofPath,
                    'payment_status' => 'pending',
                ]);

                foreach ($segments as $segment) {
                    $appointment->services()->attach($segment['service_id'], [
                        'staff_id' => $segment['staff_id'],
                        'price_at_booking' => $services->firstWhere('id', $segment['service_id'])->price,
                        'starts_after_minutes' => $segment['offset'],
                        'duration_minutes' => $segment['minutes'],
                    ]);
                }

                SlotHold::where('customer_id', $request->user()->id)->delete();
            });

            return redirect()->route('customer.appointments')->with('success', 'Your appointment request has been sent.');
        });
    }

    /**
     * Keep the chosen time for this customer while they pay. Sending no time
     * releases whatever they were holding.
     */
    public function holdSlot(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start_at' => ['nullable', 'date', 'after:now'],
            'service_ids' => ['required_with:start_at', 'array'],
            'service_ids.*' => ['required', 'integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)],
            'staff_ids' => ['required_with:start_at', 'array'],
            'staff_ids.*' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'staff')->whereNull('archived_at')],
        ]);
        $customerId = $request->user()->id;

        return $this->whileBookingLocked(function () use ($data, $customerId): JsonResponse {
            SlotHold::where('customer_id', $customerId)->delete();
            if (empty($data['start_at'])) {
                return response()->json(['expires_in' => 0]);
            }

            $start = Carbon::parse($data['start_at']);
            $window = SalonHour::windowOn($start);
            $segments = [];
            $offset = 0;
            $qualified = true;
            foreach ($this->requirementsFor($data['service_ids'], $data['staff_ids']) as $index => $requirement) {
                $qualified = $qualified && $requirement['staff_ids'] !== [];
                $segments[] = ['staff_id' => (int) ($data['staff_ids'][$index] ?? 0), 'offset' => $offset, 'minutes' => $requirement['duration']];
                $offset += $requirement['duration'];
            }

            if (! $qualified || $window === null || $start->lt($window['opens']) || $start->copy()->addMinutes($offset)->gt($window['closes'])
                || ! $this->segmentsAreFree($segments, $start, $this->busyWindows($start, $customerId))) {
                return response()->json(['message' => 'That time is no longer available.'], 422);
            }

            SlotHold::create(['customer_id' => $customerId, 'start_at' => $start, 'segments' => $segments, 'expires_at' => now()->addMinutes(SlotHold::MINUTES)]);

            return response()->json(['expires_in' => SlotHold::MINUTES * 60]);
        });
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    private function whileBookingLocked(Closure $callback): mixed
    {
        return Cache::lock('booking-slots', 30)->block(10, $callback);
    }

    /**
     * What each chosen service needs, in order. A null staff id means any
     * qualified staff member may take that service.
     *
     * @param  array<int, int|string>  $serviceIds
     * @param  array<int, int|string|null>  $staffIds
     * @return array<int, array{duration: int, staff_ids: array<int, int>}>
     */
    private function requirementsFor(array $serviceIds, array $staffIds): array
    {
        $categoryRoles = ServiceCategory::requiredRoles();
        $allStaff = User::activeStaff()->with('staffRoles')->get();
        $services = Service::whereIn('id', $serviceIds)->get()->keyBy('id');

        $requirements = [];
        foreach ($serviceIds as $index => $serviceId) {
            $service = $services[$serviceId];
            $requiredRole = $categoryRoles[$service->category] ?? null;
            $chosenStaffId = $staffIds[$index] ?? null;
            $requirements[$index] = [
                'duration' => (int) $service->duration_minutes,
                'staff_ids' => $allStaff
                    ->when($chosenStaffId !== null, fn ($staff) => $staff->where('id', $chosenStaffId))
                    ->when($requiredRole !== null, fn ($staff) => $staff->filter(fn (User $user): bool => $user->staffRoles->contains('role_name', $requiredRole)))
                    ->pluck('id')
                    ->all(),
            ];
        }

        return $requirements;
    }

    /**
     * @param  array<int, array{staff_id: int, offset: int, minutes: int}>  $segments
     * @param  array<int, array<int, array{start: Carbon, end: Carbon}>>  $busyWindows
     */
    private function segmentsAreFree(array $segments, Carbon $start, array $busyWindows): bool
    {
        foreach ($segments as $segment) {
            if (! $this->isStaffFree($busyWindows[$segment['staff_id']] ?? [], $start->copy()->addMinutes($segment['offset']), $segment['minutes'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * List the half-hour start times of a day and whether the requested
     * booking fits each one. staff_ids lines up with service_ids; a null entry
     * means any qualified staff member may take that service.
     */
    public function availableSlots(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'after:today'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['required', 'integer', 'exists:services,id'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'staff')->whereNull('archived_at')],
        ]);

        $date = Carbon::parse($data['date']);
        $salonWindow = SalonHour::windowOn($date);
        if ($salonWindow === null) {
            return response()->json(['slots' => []]);
        }

        $closingTime = $salonWindow['closes'];
        $busyWindows = $this->busyWindows($date, $request->user()->id);
        $requirements = $this->requirementsFor($data['service_ids'] ?? [], $data['staff_ids'] ?? []);
        if ($requirements === []) {
            $requirements[] = ['duration' => 30, 'staff_ids' => User::activeStaff()->pluck('id')->all()];
        }

        $slots = [];
        for ($start = $salonWindow['opens']->copy(); $start->lt($closingTime); $start->addMinutes(30)) {
            $available = true;
            $segmentStart = $start->copy();
            foreach ($requirements as $requirement) {
                $segmentEnd = $segmentStart->copy()->addMinutes($requirement['duration']);
                $hasFreeStaff = collect($requirement['staff_ids'])->contains(
                    fn (int $staffId): bool => $this->isStaffFree($busyWindows[$staffId] ?? [], $segmentStart, $requirement['duration'])
                );
                if ($segmentEnd->gt($closingTime) || ! $hasFreeStaff) {
                    $available = false;
                    break;
                }
                $segmentStart = $segmentEnd;
            }

            $slots[] = [
                'starts_at' => $start->format('H:i'),
                'ends_at' => $start->copy()->addMinutes(30)->format('H:i'),
                'available' => $available,
            ];
        }

        return response()->json(['slots' => $slots]);
    }

    /**
     * Rank the staff qualified for a service: free ones first, then the most
     * experienced with that service, then whoever is free soonest.
     */
    public function recommendedStylists(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            'start_at' => ['nullable', 'date', 'after:now'],
            'offset' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ]);

        $service = Service::findOrFail($data['service_id']);
        $duration = $service->duration_minutes;
        $requiredRole = ServiceCategory::requiredRoles()[$service->category] ?? null;
        $staff = User::activeStaff()
            ->when($requiredRole !== null, fn ($query) => $query->whereRelation('staffRoles', 'role_name', $requiredRole))
            ->orderBy('name')
            ->get();

        $completedCounts = DB::table('appointment_services')
            ->join('appointments', 'appointments.id', '=', 'appointment_services.appointment_id')
            ->where('appointments.status', 'completed')
            ->where('appointment_services.service_id', $service->id)
            ->groupBy('appointment_services.staff_id')
            ->selectRaw('appointment_services.staff_id, count(*) as total')
            ->pluck('total', 'staff_id');

        // Online booking opens tomorrow; look up to two weeks ahead
        $nextFree = [];
        for ($day = 1; $day <= 14 && count($nextFree) < $staff->count(); $day++) {
            $date = Carbon::today()->addDays($day);
            $busyWindows = $this->busyWindows($date, $request->user()->id);
            foreach ($staff as $member) {
                $firstFree = isset($nextFree[$member->id]) ? null : $this->firstFreeStart($busyWindows[$member->id] ?? [], $date, $duration);
                if ($firstFree !== null) {
                    $nextFree[$member->id] = $firstFree;
                }
            }
        }

        $chosenStart = isset($data['start_at']) ? Carbon::parse($data['start_at'])->addMinutes((int) ($data['offset'] ?? 0)) : null;
        $chosenDayHours = $chosenStart ? SalonHour::windowOn($chosenStart) : null;
        $chosenDayWindows = $chosenStart ? $this->busyWindows($chosenStart, $request->user()->id) : [];

        $stylists = $staff->map(function (User $member) use ($nextFree, $chosenStart, $chosenDayHours, $chosenDayWindows, $duration, $completedCounts): array {
            $freeAtChosenTime = $chosenStart
                ? $chosenDayHours !== null
                    && $chosenStart->gte($chosenDayHours['opens'])
                    && $chosenStart->copy()->addMinutes($duration)->lte($chosenDayHours['closes'])
                    && $this->isStaffFree($chosenDayWindows[$member->id] ?? [], $chosenStart, $duration)
                : null;

            return [
                'id' => $member->id,
                'next_free' => isset($nextFree[$member->id]) ? $nextFree[$member->id]->format('Y-m-d\TH:i') : null,
                'free_at_chosen_time' => $freeAtChosenTime,
                'completed_count' => (int) ($completedCounts[$member->id] ?? 0),
                'is_available' => $freeAtChosenTime ?? isset($nextFree[$member->id]),
            ];
        })->sortBy([
            ['is_available', 'desc'],
            ['completed_count', 'desc'],
            fn (array $a, array $b): int => ($a['next_free'] ?? '9999') <=> ($b['next_free'] ?? '9999'),
        ])->values()->map(fn (array $stylist, int $index): array => [
            ...$stylist,
            'is_recommended' => $index === 0 && $stylist['is_available'],
        ]);

        return response()->json(['stylists' => $stylists]);
    }

    /**
     * @param  array<int, array{start: Carbon, end: Carbon}>  $busyWindows
     */
    private function firstFreeStart(array $busyWindows, Carbon $date, int $duration): ?Carbon
    {
        $salonWindow = SalonHour::windowOn($date);
        if ($salonWindow === null) {
            return null;
        }

        $closingTime = $salonWindow['closes'];
        for ($start = $salonWindow['opens']->copy(); $start->copy()->addMinutes($duration)->lte($closingTime); $start->addMinutes(30)) {
            if ($this->isStaffFree($busyWindows, $start, $duration)) {
                return $start;
            }
        }

        return null;
    }

    /**
     * Times each staff member cannot take a booking on the given day, because
     * they are booked, held for another customer or not on shift.
     *
     * @return array<int, array<int, array{start: Carbon, end: Carbon}>>
     */
    private function busyWindows(Carbon $date, ?int $exceptCustomerId = null): array
    {
        $appointments = Appointment::with(['service', 'services'])
            ->whereDate('start_at', $date->toDateString())
            ->where('status', '!=', 'cancelled')
            ->get();

        $windows = $this->offShiftWindows($date);
        $block = function (int $staffId, Carbon $start, int $offset, int $minutes) use (&$windows): void {
            $from = $start->copy()->addMinutes($offset);
            $windows[$staffId][] = ['start' => $from, 'end' => $from->copy()->addMinutes($minutes)];
        };

        foreach ($appointments as $appointment) {
            $start = Carbon::instance($appointment->start_at);
            if ($appointment->services->isEmpty()) {
                $block($appointment->staff_id, $start, 0, $appointment->service->duration_minutes);
            }
            foreach ($appointment->services as $service) {
                $block($service->pivot->staff_id ?? $appointment->staff_id, $start, (int) $service->pivot->starts_after_minutes, $appointment->minutesFor($service));
            }
        }

        $holds = SlotHold::active()
            ->whereDate('start_at', $date->toDateString())
            ->when($exceptCustomerId !== null, fn ($query) => $query->where('customer_id', '!=', $exceptCustomerId))
            ->get();
        foreach ($holds as $hold) {
            foreach ($hold->segments as $segment) {
                $block($segment['staff_id'], Carbon::instance($hold->start_at), $segment['offset'], $segment['minutes']);
            }
        }

        return $windows;
    }

    /**
     * Times outside each staff member's shift on the given day. Staff without
     * any weekly hours are treated as working salon hours.
     *
     * @return array<int, array<int, array{start: Carbon, end: Carbon}>>
     */
    private function offShiftWindows(Carbon $date): array
    {
        $schedules = RecurringSchedule::query()
            ->where('is_exception', false)
            ->orWhereDate('exception_date', $date->toDateString())
            ->get()
            ->groupBy('staff_id');

        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $dayStart->copy()->addDay();
        $windows = [];
        foreach ($schedules as $staffId => $entries) {
            $entries = RecurringSchedule::effectiveOn($entries, $date);
            if ($entries === null) {
                continue;
            }

            if ($entries->isEmpty() || $entries->contains(fn (RecurringSchedule $entry): bool => $entry->schedule_status !== 'working')) {
                $windows[$staffId][] = ['start' => $dayStart, 'end' => $dayEnd];

                continue;
            }

            $offFrom = $dayStart;
            foreach ($entries as $entry) {
                if ($entry->starts_at === null || $entry->ends_at === null) {
                    continue 2;
                }
                $windows[$staffId][] = ['start' => $offFrom, 'end' => $date->copy()->setTimeFrom($entry->starts_at)];
                if ($entry->break_start !== null && $entry->break_end !== null) {
                    $windows[$staffId][] = ['start' => $date->copy()->setTimeFrom($entry->break_start), 'end' => $date->copy()->setTimeFrom($entry->break_end)];
                }
                $offFrom = $date->copy()->setTimeFrom($entry->ends_at);
            }
            $windows[$staffId][] = ['start' => $offFrom, 'end' => $dayEnd];
        }

        return $windows;
    }

    /**
     * @param  array<int, array{start: Carbon, end: Carbon}>  $busyWindows
     */
    private function isStaffFree(array $busyWindows, Carbon $start, int $duration): bool
    {
        $end = $start->copy()->addMinutes($duration);
        foreach ($busyWindows as $window) {
            if ($start->lt($window['end']) && $end->gt($window['start'])) {
                return false;
            }
        }

        return true;
    }

    public function customerAppointments(Request $request): View
    {
        return view('customer.appointments', [
            'staffNames' => User::where('role', 'staff')->pluck('name', 'id'),
            'appointments' => Appointment::with(['service', 'services', 'staff'])->where('customer_id', $request->user()->id)->latest('start_at')->paginate(12),
        ]);
    }

    public function cancelCustomerAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($appointment->customer_id === $request->user()->id, 404);
        abort_unless($appointment->status === 'pending', 403, 'Only pending appointments can be cancelled.');

        $appointment->update(['status' => 'cancelled']);

        return back()->with('success', 'Appointment cancelled.');
    }

    /**
     * Let a customer correct the reference number and proof of a payment the
     * salon could not find.
     */
    public function resubmitPayment(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($appointment->customer_id === $request->user()->id, 404);
        abort_unless($appointment->payment_status === 'rejected' && in_array($appointment->status, ['pending', 'confirmed'], true), 403, 'This payment cannot be changed.');

        $this->normalizePaymentReference($request);
        $data = $request->validate([
            'payment_reference' => $this->paymentReferenceRules($appointment),
            'payment_proof' => $this->paymentProofRules(),
        ], $this->paymentMessages());

        $oldProofPath = $appointment->payment_proof_path;
        $appointment->update([
            'payment_reference' => $data['payment_reference'],
            'payment_proof_path' => $request->file('payment_proof')->store('payment-proofs', 'local'),
            'payment_status' => 'pending',
        ]);
        if ($oldProofPath) {
            Storage::disk('local')->delete($oldProofPath);
        }

        return back()->with('success', 'Payment details sent. The salon will check them again.');
    }

    /**
     * Proofs are kept on the private disk because they show personal details.
     */
    public function paymentProof(Request $request, Appointment $appointment): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'admin' || $user->id === $appointment->customer_id, 404);
        abort_unless($appointment->payment_proof_path && Storage::disk('local')->exists($appointment->payment_proof_path), 404);

        return Storage::disk('local')->response($appointment->payment_proof_path, headers: ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function verifyPayment(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate(['payment_status' => ['required', Rule::in(['verified', 'rejected'])]]);
        abort_unless($appointment->payment_status === 'pending', 422, 'This payment has already been checked.');

        $appointment->update($data);

        return back()->with('success', $data['payment_status'] === 'verified' ? 'Payment marked as received.' : 'Payment marked as not received.');
    }

    /**
     * GCash displays reference numbers in groups, so drop pasted whitespace.
     */
    private function normalizePaymentReference(Request $request): void
    {
        if (is_string($request->input('payment_reference'))) {
            $request->merge(['payment_reference' => preg_replace('/\s+/', '', $request->input('payment_reference'))]);
        }
    }

    /**
     * @return array<int, mixed>
     */
    private function paymentReferenceRules(?Appointment $appointment = null): array
    {
        return ['required', 'string', 'digits:13', Rule::unique('appointments', 'payment_reference')->ignore($appointment)];
    }

    /**
     * @return array<int, string>
     */
    private function paymentProofRules(): array
    {
        return ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
    }

    /**
     * @return array<string, string>
     */
    private function paymentMessages(): array
    {
        return [
            'payment_option.required' => 'Please choose half or full payment.',
            'payment_reference.required' => 'Please enter your GCash reference number.',
            'payment_reference.digits' => 'The GCash reference number must be 13 digits.',
            'payment_reference.unique' => 'This GCash reference number has already been used.',
            'payment_proof.required' => 'Please attach a screenshot of your GCash receipt.',
            'payment_proof.image' => 'The proof of payment must be an image.',
            'payment_proof.mimes' => 'The proof of payment must be a JPG, PNG or WebP image.',
            'payment_proof.max' => 'The proof of payment must be smaller than 5 MB.',
        ];
    }

    public function staffAppointments(Request $request): View
    {
        return view('staff.appointments', [
            'staffNames' => User::where('role', 'staff')->pluck('name', 'id'),
            'appointments' => Appointment::with(['service', 'services', 'customer'])->forStaff($request->user()->id)->latest('start_at')->paginate(12),
        ]);
    }

    public function staffSales(Request $request): View
    {
        return view('staff.sales', [
            'sales' => AppointmentService::sales($request->user()->id)->with(['appointment.service', 'appointment.services', 'appointment.customer'])->paginate(12),
            'salesTotal' => AppointmentService::completed($request->user()->id)->sum('price_at_booking'),
        ]);
    }

    public function updateServiceImage(Request $request, Service $service): RedirectResponse
    {
        $request->validate(['image' => ['required', 'image', 'max:4096']]);

        if ($service->image_path) {
            Storage::disk('public')->delete($service->image_path);
        }
        $service->update(['image_path' => $request->file('image')->store('services', 'public')]);

        return back()->with('success', 'Service photo updated.');
    }

    public function removeServiceImage(Service $service): RedirectResponse
    {
        if ($service->image_path) {
            Storage::disk('public')->delete($service->image_path);
            $service->update(['image_path' => null]);
        }

        return back()->with('success', 'Service photo removed.');
    }

    public function updateStaffImage(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'staff', 404);

        $request->validate(['image' => ['required', 'image', 'max:4096']]);

        if ($user->image_path) {
            Storage::disk('public')->delete($user->image_path);
        }
        $user->update(['image_path' => $request->file('image')->store('staff', 'public')]);

        return back()->with('success', 'Staff photo updated.');
    }

    public function removeStaffImage(User $user): RedirectResponse
    {
        abort_unless($user->role === 'staff', 404);

        if ($user->image_path) {
            Storage::disk('public')->delete($user->image_path);
            $user->update(['image_path' => null]);
        }

        return back()->with('success', 'Staff photo removed.');
    }

    /**
     * Accept, complete or cancel a booking, and tell its staff when it is
     * accepted or an accepted booking is cancelled.
     */
    public function updateAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['confirmed', 'completed', 'cancelled'])]]);
        $allowedTransitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['completed', 'cancelled'],
        ];
        abort_unless(in_array($data['status'], $allowedTransitions[$appointment->status] ?? [], true), 422, 'This status change is not allowed.');

        if ($data['status'] === 'confirmed' && $appointment->payment_status !== null && $appointment->payment_status !== 'verified') {
            return back()->with('error', 'Confirm the GCash payment before accepting this appointment.');
        }

        $tellStaff = $data['status'] === 'confirmed' || ($data['status'] === 'cancelled' && $appointment->status === 'confirmed');
        DB::transaction(function () use ($appointment, $data, $tellStaff): void {
            $appointment->update([
                'status' => $data['status'],
                'completed_at' => $data['status'] === 'completed' ? now() : null,
                'staff_notified_at' => $tellStaff ? now() : $appointment->staff_notified_at,
            ]);
            if ($tellStaff) {
                AppointmentService::where('appointment_id', $appointment->id)->update(['staff_read_at' => null]);
            }
        });

        if ($tellStaff) {
            $staff = User::whereIn('id', $appointment->amountsByStaff()->keys())->get();

            return back()->with('success', ($data['status'] === 'confirmed' ? 'Booking accepted. ' : 'Booking cancelled. ').$staff->pluck('name')->join(', ', ' and ').' notified.');
        }

        return back()->with('success', 'Appointment status updated.');
    }
}
