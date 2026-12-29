<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\GcashAccount;
use App\Models\Service;
use App\Models\SlotHold;
use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BackToBackAndHoldTest extends TestCase
{
    use RefreshDatabase;

    private Service $haircut;

    private Service $spa;

    private User $stylist;

    private User $customer;

    private User $rival;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        GcashAccount::factory()->create();
        Carbon::setTestNow('2027-01-03 08:00:00');
        $this->haircut = Service::create(['name' => 'Haircut', 'category' => 'Hair', 'duration_minutes' => 60, 'price' => 500, 'is_active' => true]);
        $this->spa = Service::create(['name' => 'Hair Spa', 'category' => 'Hair', 'duration_minutes' => 90, 'price' => 900, 'is_active' => true]);
        $this->stylist = User::factory()->create(['role' => 'staff']);
        $this->stylist->staffSpecs()->create(['role_id' => StaffRole::firstOrCreate(['role_name' => 'Hair Specialist'])->id]);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->rival = User::factory()->create(['role' => 'customer']);
    }

    /**
     * @param  array<int, Service>  $services
     */
    private function book(User $customer, array $services, string $time, string $reference = '1234567890123'): TestResponse
    {
        return $this->actingAs($customer)->post(route('customer.booking.store'), [
            'service_id' => array_map(fn (Service $service): int => $service->id, $services),
            'staff_id' => [$this->stylist->id],
            'start_at' => "2027-01-04T{$time}",
            'payment_option' => 'full',
            'payment_reference' => $reference,
            'payment_proof' => $this->fakeReceipt(),
        ]);
    }

    private function hold(User $customer, string $time): TestResponse
    {
        return $this->actingAs($customer)->postJson(route('customer.booking.hold'), [
            'start_at' => "2027-01-04T{$time}",
            'service_ids' => [$this->haircut->id],
            'staff_ids' => [$this->stylist->id],
        ]);
    }

    /**
     * @param  array<int, Service>  $services
     * @return array<int, string>
     */
    private function freeTimes(User $customer, array $services): array
    {
        $response = $this->actingAs($customer)->postJson(route('customer.booking.slots'), [
            'date' => '2027-01-04',
            'service_ids' => array_map(fn (Service $service): int => $service->id, $services),
            'staff_ids' => array_fill(0, count($services), $this->stylist->id),
        ])->assertOk();

        return collect($response->json('slots'))->where('available', true)->pluck('starts_at')->all();
    }

    public function test_services_run_one_after_another_and_block_the_whole_time(): void
    {
        $this->book($this->customer, [$this->haircut, $this->spa], '13:00')->assertSessionHasNoErrors();

        $appointment = Appointment::with('services')->sole();
        $this->assertSame([0, 60], $appointment->services->pluck('pivot.starts_after_minutes')->map(fn ($minutes): int => (int) $minutes)->all());
        $this->assertSame('2:00 PM – 3:30 PM', $appointment->timeRangeFor($appointment->services[1]));

        $free = $this->freeTimes($this->rival, [$this->haircut]);
        $this->assertContains('12:00', $free);
        $this->assertContains('15:30', $free);
        $this->assertNotContains('14:30', $free);
        $this->assertNotContains('15:00', $free);
    }

    public function test_a_time_must_leave_room_for_every_service_before_closing(): void
    {
        $free = $this->freeTimes($this->customer, [$this->haircut, $this->spa]);

        $this->assertSame('15:30', end($free));
        $this->book($this->customer, [$this->haircut, $this->spa], '16:00')->assertSessionHasErrors('start_at');
    }

    public function test_a_held_time_is_kept_from_others_until_it_expires(): void
    {
        $this->hold($this->customer, '10:00')->assertOk()->assertJsonPath('expires_in', 900);

        $this->assertNotContains('10:00', $this->freeTimes($this->rival, [$this->haircut]));
        $this->assertContains('10:00', $this->freeTimes($this->customer, [$this->haircut]), 'Their own hold does not block them');
        $this->hold($this->rival, '10:30')->assertUnprocessable();
        $this->book($this->rival, [$this->haircut], '10:00')->assertSessionHasErrors('start_at');

        Carbon::setTestNow('2027-01-03 08:16:00');
        $this->book($this->rival, [$this->haircut], '10:00')->assertSessionHasNoErrors();
        $this->book($this->customer, [$this->haircut], '10:00', '9999999999999')->assertSessionHasErrors('start_at');
    }

    public function test_each_customer_holds_one_time_and_booking_releases_it(): void
    {
        $this->hold($this->customer, '10:00')->assertOk();
        $this->hold($this->customer, '14:00')->assertOk();
        $this->assertSame(1, SlotHold::count());
        $this->assertContains('10:00', $this->freeTimes($this->rival, [$this->haircut]));

        $this->book($this->customer, [$this->haircut], '14:00')->assertSessionHasNoErrors();
        $this->assertSame(0, SlotHold::count());
    }
}
