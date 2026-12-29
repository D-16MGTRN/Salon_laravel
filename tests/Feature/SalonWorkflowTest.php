<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\GcashAccount;
use App\Models\RecurringSchedule;
use App\Models\Service;
use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SalonWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        GcashAccount::factory()->create();
        Storage::fake('local');
    }

    /**
     * Seed the staff role catalog used by the booking qualification check.
     *
     * @return array<string, StaffRole>
     */
    private function seedRoles(): array
    {
        $roles = [];
        foreach (['Hair Specialist', 'Nail Technician', 'Facial & Skin Care'] as $roleName) {
            $roles[$roleName] = StaffRole::firstOrCreate(['role_name' => $roleName]);
        }

        return $roles;
    }

    private function createHairService(): Service
    {
        return Service::create([
            'name' => 'Test Haircut',
            'category' => 'Hair',
            'duration_minutes' => 60,
            'price' => 500,
            'is_active' => true,
        ]);
    }

    private function createNailService(): Service
    {
        return Service::create([
            'name' => 'Test Manicure',
            'category' => 'Nails',
            'duration_minutes' => 30,
            'price' => 350,
            'is_active' => true,
        ]);
    }

    public function test_customer_can_book_multiple_services_with_one_staff_per_service()
    {
        $roles = $this->seedRoles();
        $customer = User::factory()->create(['role' => 'customer']);

        $hairStylist = User::factory()->create(['role' => 'staff']);
        $hairStylist->staffSpecs()->create(['role_id' => $roles['Hair Specialist']->id]);

        $nailTech = User::factory()->create(['role' => 'staff']);
        $nailTech->staffSpecs()->create(['role_id' => $roles['Nail Technician']->id]);

        $haircut = $this->createHairService();
        $manicure = $this->createNailService();

        $start = now()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i:s');

        $response = $this->actingAs($customer)->post(route('customer.booking.store'), [
            'payment_option' => 'half',
            'payment_reference' => '1234567890123',
            'payment_proof' => $this->fakeReceipt(),
            'service_id' => [$haircut->id, $manicure->id],
            'staff_id' => [$hairStylist->id, $nailTech->id],
            'start_at' => $start,
            'notes' => 'Two stylists, please',
        ]);

        $response->assertRedirect(route('customer.appointments'));
        $response->assertSessionHas('success');

        $appointment = Appointment::where('customer_id', $customer->id)->sole();
        $this->assertEquals($haircut->id, $appointment->service_id);
        $this->assertEquals($hairStylist->id, $appointment->staff_id);
        $this->assertSame(['Test Haircut', 'Test Manicure'], $appointment->services->pluck('name')->all());
        $this->assertSame([$hairStylist->id, $nailTech->id], $appointment->services->pluck('pivot.staff_id')->all());
        $this->assertSame([500, 350], $appointment->services->pluck('pivot.price_at_booking')->all());
    }

    public function test_customer_can_book_multiple_services_with_one_staff_for_all()
    {
        $roles = $this->seedRoles();
        $customer = User::factory()->create(['role' => 'customer']);

        // One staff member qualified for both Hair and Nails
        $versatileStylist = User::factory()->create(['role' => 'staff']);
        $versatileStylist->staffSpecs()->create(['role_id' => $roles['Hair Specialist']->id]);
        $versatileStylist->staffSpecs()->create(['role_id' => $roles['Nail Technician']->id]);

        $haircut = $this->createHairService();
        $manicure = $this->createNailService();

        $start = now()->addDays(3)->setTime(14, 0)->format('Y-m-d H:i:s');

        // A single-element staff_id array means "one staff for all services"
        $response = $this->actingAs($customer)->post(route('customer.booking.store'), [
            'payment_option' => 'half',
            'payment_reference' => '1234567890123',
            'payment_proof' => $this->fakeReceipt(),
            'service_id' => [$haircut->id, $manicure->id],
            'staff_id' => [$versatileStylist->id],
            'start_at' => $start,
        ]);

        $response->assertRedirect(route('customer.appointments'));

        $appointment = Appointment::where('customer_id', $customer->id)->sole();
        $this->assertSame(
            [$versatileStylist->id, $versatileStylist->id],
            $appointment->services->pluck('pivot.staff_id')->all()
        );
    }

    public function test_booking_rejects_staff_not_qualified_for_a_service()
    {
        $roles = $this->seedRoles();
        $customer = User::factory()->create(['role' => 'customer']);

        // Staff qualified only for Nails, assigned to a Hair service
        $nailTech = User::factory()->create(['role' => 'staff']);
        $nailTech->staffSpecs()->create(['role_id' => $roles['Nail Technician']->id]);

        $haircut = $this->createHairService();

        $response = $this->actingAs($customer)->post(route('customer.booking.store'), [
            'payment_option' => 'half',
            'payment_reference' => '1234567890123',
            'payment_proof' => $this->fakeReceipt(),
            'service_id' => [$haircut->id],
            'staff_id' => [$nailTech->id],
            'start_at' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i:s'),
        ]);

        $response->assertSessionHasErrors('staff_id');
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_booking_rejects_overlapping_times_for_the_same_staff()
    {
        $roles = $this->seedRoles();
        $customer = User::factory()->create(['role' => 'customer']);
        $stylist = User::factory()->create(['role' => 'staff']);
        $stylist->staffSpecs()->create(['role_id' => $roles['Hair Specialist']->id]);

        $haircut = $this->createHairService();

        // Existing appointment from 10:00 to 11:00
        $existing = Appointment::create([
            'customer_id' => $customer->id,
            'service_id' => $haircut->id,
            'staff_id' => $stylist->id,
            'start_at' => now()->addDays(3)->setTime(10, 0),
            'status' => 'confirmed',
        ]);
        $existing->services()->attach([$haircut->id => [
            'staff_id' => $stylist->id,
            'price_at_booking' => $haircut->price,
        ]]);

        // Overlapping request at 10:30
        $response = $this->actingAs($customer)->post(route('customer.booking.store'), [
            'payment_option' => 'half',
            'payment_reference' => '1234567890123',
            'payment_proof' => $this->fakeReceipt(),
            'service_id' => [$haircut->id],
            'staff_id' => [$stylist->id],
            'start_at' => now()->addDays(3)->setTime(10, 30)->format('Y-m-d H:i:s'),
        ]);

        $response->assertSessionHasErrors('start_at');
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_booking_rejects_times_outside_salon_hours()
    {
        $roles = $this->seedRoles();
        $customer = User::factory()->create(['role' => 'customer']);
        $stylist = User::factory()->create(['role' => 'staff']);
        $stylist->staffSpecs()->create(['role_id' => $roles['Hair Specialist']->id]);

        $haircut = $this->createHairService();

        // 17:30 + 60 min finishes after the 18:00 closing time
        $response = $this->actingAs($customer)->post(route('customer.booking.store'), [
            'payment_option' => 'half',
            'payment_reference' => '1234567890123',
            'payment_proof' => $this->fakeReceipt(),
            'service_id' => [$haircut->id],
            'staff_id' => [$stylist->id],
            'start_at' => now()->addDays(3)->setTime(17, 30)->format('Y-m-d H:i:s'),
        ]);

        $response->assertSessionHasErrors('start_at');
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_completing_a_multi_service_appointment_records_the_total_sale()
    {
        $roles = $this->seedRoles();
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $stylist = User::factory()->create(['role' => 'staff']);
        $stylist->staffSpecs()->create(['role_id' => $roles['Hair Specialist']->id]);
        $stylist->staffSpecs()->create(['role_id' => $roles['Nail Technician']->id]);

        $haircut = $this->createHairService();
        $manicure = $this->createNailService();

        $appointment = Appointment::create([
            'customer_id' => $customer->id,
            'service_id' => $haircut->id,
            'staff_id' => $stylist->id,
            'start_at' => now()->subDays(2)->setTime(10, 0),
            'status' => 'confirmed',
        ]);
        $appointment->services()->attach([
            $haircut->id => ['staff_id' => $stylist->id, 'price_at_booking' => $haircut->price],
            $manicure->id => ['staff_id' => $stylist->id, 'price_at_booking' => $manicure->price],
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.appointments.status', $appointment),
            ['status' => 'completed']
        );

        $response->assertRedirect();
        $sales = AppointmentService::sales()->get();
        $this->assertCount(1, $sales);
        $this->assertSame('850.00', $sales->first()->amount);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('850.00');
        $this->actingAs($stylist)->get(route('staff.dashboard'))->assertOk()->assertSee('850.00');
    }

    public function test_admin_can_schedule_staff_shifts_without_overlaps()
    {
        // Create admin and staff users
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);

        // Acting as admin
        $this->actingAs($admin);

        // Prepare valid schedule data for recurring schedule
        $scheduleData = [
            'staff_id' => $staff->id,
            'period_start' => now()->format('Y-m-d'),
            'period_end' => now()->addWeek()->format('Y-m-d'),
            'days_selected' => [1, 2, 3], // Mon, Tue, Wed
            'starts_at' => '09:00',
            'ends_at' => '17:00',
            'schedule_status' => 'working',
        ];

        // Post to store route
        $response = $this->post(route('admin.schedules.store'), $scheduleData);

        // Assert response is successful
        $response->assertRedirect();

        // Retrieve the created recurring schedules
        $schedules = RecurringSchedule::where('staff_id', $staff->id)
            ->where('is_exception', false)
            ->get();

        // Assert schedules exist and have correct data
        $this->assertCount(3, $schedules);
        foreach ($schedules as $schedule) {
            $this->assertEquals($staff->id, $schedule->staff_id);
            // Cast returns Carbon object, compare time part
            $this->assertEquals('09:00:00', $schedule->starts_at->format('H:i:s'));
            $this->assertEquals('17:00:00', $schedule->ends_at->format('H:i:s'));
            $this->assertEquals('working', $schedule->schedule_status);
            $this->assertFalse($schedule->is_exception);
        }
    }

    public function test_booking_page_renders_its_form_inside_the_main_panel(): void
    {
        $this->createHairService();
        User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('customer.booking'))
            ->assertOk()
            ->assertSeeInOrder(['<main class="main-panel">', 'id="booking-form"', '</main>'], false);
    }

    public function test_available_slots_cover_opening_hours_in_half_hour_ranges(): void
    {
        User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->postJson(route('customer.booking.slots'), ['date' => now()->addDays(3)->toDateString()])
            ->assertOk()
            ->assertJsonCount(18, 'slots')
            ->assertJsonPath('slots.0.starts_at', '09:00')
            ->assertJsonPath('slots.0.ends_at', '09:30')
            ->assertJsonPath('slots.17.starts_at', '17:30')
            ->assertJsonPath('slots.17.ends_at', '18:00');
    }

    public function test_booking_page_preselects_the_service_chosen_on_the_services_page(): void
    {
        $this->createHairService();
        $manicure = $this->createNailService();
        User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);
        $bookingUrl = route('customer.booking', ['service_id' => $manicure->id]);

        $this->actingAs($customer)->get(route('customer.services'))->assertSee($bookingUrl, false);
        $this->get($bookingUrl)->assertOk()->assertSee("var oldServices = [{$manicure->id}];", false);
        $this->get(route('customer.booking'))->assertOk()->assertSee('var oldServices = [];', false);
    }

    public function test_booking_page_does_not_preselect_an_inactive_service(): void
    {
        $this->createHairService();
        $manicure = $this->createNailService();
        $manicure->update(['is_active' => false]);
        User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('customer.booking', ['service_id' => $manicure->id]))
            ->assertOk()
            ->assertSee('var oldServices = [];', false);
    }

    public function test_booking_page_restores_selections_after_a_validation_failure(): void
    {
        $haircut = $this->createHairService();
        $stylist = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->from(route('customer.booking'))
            ->followingRedirects()
            ->post(route('customer.booking.store'), [
                'payment_option' => 'half',
                'payment_reference' => '1234567890123',
                'payment_proof' => $this->fakeReceipt(),
                'service_id' => [(string) $haircut->id],
                'staff_id' => [(string) $stylist->id],
                'start_at' => '',
            ])
            ->assertOk()
            ->assertSee("var oldServices = [\"{$haircut->id}\"];", false)
            ->assertSee("var oldStaff = [\"{$stylist->id}\"];", false);
    }

    /**
     * @param  array<int, int>  $serviceIds
     * @param  array<int, int|null>  $staffIds
     * @return array<int, string>
     */
    private function freeTimes(array $serviceIds, array $staffIds): array
    {
        $response = $this->postJson(route('customer.booking.slots'), [
            'date' => now()->addDays(3)->toDateString(),
            'service_ids' => $serviceIds,
            'staff_ids' => $staffIds,
        ])->assertOk();

        return collect($response->json('slots'))->where('available', true)->pluck('starts_at')->all();
    }

    public function test_slots_support_a_different_stylist_for_each_service(): void
    {
        $roles = $this->seedRoles();
        $hairStylist = User::factory()->create(['role' => 'staff']);
        $hairStylist->staffSpecs()->create(['role_id' => $roles['Hair Specialist']->id]);
        $nailTech = User::factory()->create(['role' => 'staff']);
        $nailTech->staffSpecs()->create(['role_id' => $roles['Nail Technician']->id]);
        $services = [$this->createHairService()->id, $this->createNailService()->id];
        $this->actingAs(User::factory()->create(['role' => 'customer']));

        $this->assertContains('09:00', $this->freeTimes($services, [$hairStylist->id, $nailTech->id]));
        $this->assertContains('09:00', $this->freeTimes($services, [null, null]));
        $this->assertSame([], $this->freeTimes($services, [$hairStylist->id, $hairStylist->id]));
    }

    public function test_slots_leave_room_for_the_whole_service_and_match_what_booking_accepts(): void
    {
        $roles = $this->seedRoles();
        $stylist = User::factory()->create(['role' => 'staff']);
        $stylist->staffSpecs()->create(['role_id' => $roles['Hair Specialist']->id]);
        $otherStylist = User::factory()->create(['role' => 'staff']);
        $otherStylist->staffSpecs()->create(['role_id' => $roles['Hair Specialist']->id]);
        $service = $this->createHairService();
        $service->update(['duration_minutes' => 90]);
        $day = now()->addDays(3);
        $customer = User::factory()->create(['role' => 'customer']);
        Appointment::create(['customer_id' => $customer->id, 'service_id' => $service->id, 'staff_id' => $stylist->id, 'start_at' => $day->copy()->setTime(12, 0), 'status' => 'confirmed']);
        $this->actingAs($customer);

        $free = $this->freeTimes([$service->id], [$stylist->id]);

        // Busy 12:00-13:30, so 90 minutes fits up to 10:30, then 13:30 to 16:30
        $this->assertSame(['09:00', '09:30', '10:00', '10:30', '13:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'], $free);
        $this->assertContains('12:00', $this->freeTimes([$service->id], [$otherStylist->id]));
        $this->assertContains('12:00', $this->freeTimes([$service->id], [null]));

        foreach (['11:00' => false, '17:00' => false, '16:30' => true] as $time => $accepted) {
            $response = $this->post(route('customer.booking.store'), [
                'payment_option' => 'half',
                'payment_reference' => '1234567890123',
                'payment_proof' => $this->fakeReceipt(),
                'service_id' => [$service->id],
                'staff_id' => [$stylist->id],
                'start_at' => $day->toDateString().'T'.$time,
            ]);
            $accepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('start_at');
        }
    }
}
