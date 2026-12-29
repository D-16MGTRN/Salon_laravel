<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\GcashAccount;
use App\Models\RecurringSchedule;
use App\Models\Service;
use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StylistAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private StaffRole $role;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        GcashAccount::factory()->create();
        Storage::fake('local');
        // A Sunday, so tomorrow is Monday
        Carbon::setTestNow('2027-01-03 08:00:00');
        $this->role = StaffRole::firstOrCreate(['role_name' => 'Hair Specialist']);
        $this->service = Service::create(['name' => 'Haircut', 'category' => 'Hair', 'duration_minutes' => 60, 'price' => 500, 'is_active' => true]);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($this->customer);
    }

    private function createStylist(string $name): User
    {
        $stylist = User::factory()->create(['role' => 'staff', 'name' => $name]);
        $stylist->staffSpecs()->create(['role_id' => $this->role->id]);

        return $stylist;
    }

    private function bookAppointment(User $stylist, string $startAt, string $status): void
    {
        $appointment = Appointment::create(['customer_id' => $this->customer->id, 'service_id' => $this->service->id, 'staff_id' => $stylist->id, 'start_at' => $startAt, 'status' => $status]);
        $appointment->services()->attach($this->service->id, ['staff_id' => $stylist->id, 'price_at_booking' => 500]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function schedule(User $stylist, array $attributes): void
    {
        RecurringSchedule::create(['staff_id' => $stylist->id, 'day_of_week' => 'monday', 'starts_at' => '09:00:00', 'ends_at' => '18:00:00', 'schedule_status' => 'working', 'is_exception' => false, ...$attributes]);
    }

    /**
     * @return array<int, string>
     */
    private function freeTimes(User $stylist, string $date): array
    {
        $response = $this->postJson(route('customer.booking.slots'), ['date' => $date, 'service_ids' => [$this->service->id], 'staff_ids' => [$stylist->id]])->assertOk();

        return collect($response->json('slots'))->where('available', true)->pluck('starts_at')->all();
    }

    public function test_recommends_the_most_experienced_available_stylist(): void
    {
        $newcomer = $this->createStylist('Ana');
        $expert = $this->createStylist('Bea');
        $unqualified = User::factory()->create(['role' => 'staff']);
        $this->bookAppointment($expert, '2026-12-20 10:00', 'completed');
        $this->bookAppointment($newcomer, '2026-12-20 10:00', 'cancelled');

        $this->postJson(route('customer.booking.stylists'), ['service_id' => $this->service->id])
            ->assertOk()
            ->assertJsonCount(2, 'stylists')
            ->assertJsonPath('stylists.0.id', $expert->id)
            ->assertJsonPath('stylists.0.is_recommended', true)
            ->assertJsonPath('stylists.0.completed_count', 1)
            ->assertJsonPath('stylists.0.next_free', '2027-01-04T09:00')
            ->assertJsonPath('stylists.1.id', $newcomer->id)
            ->assertJsonPath('stylists.1.is_recommended', false)
            ->assertJsonPath('stylists.1.completed_count', 0)
            ->assertJsonMissing(['id' => $unqualified->id]);
    }

    public function test_a_stylist_busy_at_the_chosen_time_is_not_recommended(): void
    {
        $free = $this->createStylist('Ana');
        $expert = $this->createStylist('Bea');
        $this->bookAppointment($expert, '2026-12-20 10:00', 'completed');
        $this->bookAppointment($expert, '2027-01-04 09:00', 'confirmed');

        $this->postJson(route('customer.booking.stylists'), ['service_id' => $this->service->id, 'start_at' => '2027-01-04T09:30'])
            ->assertOk()
            ->assertJsonPath('stylists.0.id', $free->id)
            ->assertJsonPath('stylists.0.is_recommended', true)
            ->assertJsonPath('stylists.1.free_at_chosen_time', false)
            ->assertJsonPath('stylists.1.is_recommended', false)
            ->assertJsonPath('stylists.1.next_free', '2027-01-04T10:00');
    }

    public function test_next_free_time_skips_days_off(): void
    {
        $stylist = $this->createStylist('Ana');
        $this->schedule($stylist, ['schedule_status' => 'day_off', 'starts_at' => null, 'ends_at' => null]);

        $this->postJson(route('customer.booking.stylists'), ['service_id' => $this->service->id])
            ->assertJsonPath('stylists.0.next_free', '2027-01-05T09:00');
    }

    public function test_slots_follow_shift_hours_and_breaks(): void
    {
        $stylist = $this->createStylist('Ana');
        $this->schedule($stylist, ['starts_at' => '10:00:00', 'ends_at' => '15:00:00', 'break_start' => '12:00:00', 'break_end' => '13:00:00']);

        $this->assertSame(['10:00', '10:30', '11:00', '13:00', '13:30', '14:00'], $this->freeTimes($stylist, '2027-01-04'));
        $this->assertSame([], $this->freeTimes($stylist, '2027-01-05'), 'A day missing from the weekly hours is a day off');
        $this->assertCount(17, $this->freeTimes($this->createStylist('No hours set'), '2027-01-05'));
    }

    public function test_an_exception_replaces_the_weekly_schedule_and_booking_enforces_it(): void
    {
        $stylist = $this->createStylist('Ana');
        $this->schedule($stylist, []);
        $this->schedule($stylist, ['schedule_status' => 'holiday', 'starts_at' => null, 'ends_at' => null, 'is_exception' => true, 'exception_date' => '2027-01-11']);
        $booking = ['service_id' => [$this->service->id], 'staff_id' => [$stylist->id], 'payment_option' => 'full', 'payment_reference' => '1234567890123', 'payment_proof' => $this->fakeReceipt()];

        $this->assertSame([], $this->freeTimes($stylist, '2027-01-11'));
        $this->post(route('customer.booking.store'), [...$booking, 'start_at' => '2027-01-11T10:00'])->assertSessionHasErrors('start_at');
        $this->post(route('customer.booking.store'), [...$booking, 'start_at' => '2027-01-04T10:00'])->assertSessionHasNoErrors();
    }
}
