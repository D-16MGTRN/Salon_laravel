<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminAcceptsBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hairStylist;

    private User $nailTech;

    private Appointment $appointment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->hairStylist = User::factory()->create(['role' => 'staff', 'name' => 'Hana Hair']);
        $this->nailTech = User::factory()->create(['role' => 'staff', 'name' => 'Nina Nails']);
        $haircut = Service::create(['name' => 'Haircut', 'category' => 'Hair', 'duration_minutes' => 60, 'price' => 650, 'is_active' => true]);
        $manicure = Service::create(['name' => 'Manicure', 'category' => 'Nails', 'duration_minutes' => 45, 'price' => 450, 'is_active' => true]);
        $this->appointment = Appointment::create([
            'customer_id' => User::factory()->create(['role' => 'customer', 'name' => 'Cara Client'])->id,
            'service_id' => $haircut->id,
            'staff_id' => $this->hairStylist->id,
            'start_at' => now()->addDays(3)->setTime(10, 0),
            'status' => 'pending',
            'payment_option' => 'half',
            'payment_amount' => 550,
            'payment_reference' => '1234567890123',
            'payment_status' => 'pending',
        ]);
        $this->appointment->services()->attach([
            $haircut->id => ['staff_id' => $this->hairStylist->id, 'price_at_booking' => 650],
            $manicure->id => ['staff_id' => $this->nailTech->id, 'price_at_booking' => 450],
        ]);
    }

    private function setStatus(string $status): TestResponse
    {
        return $this->actingAs($this->admin)->post(route('admin.appointments.status', $this->appointment), ['status' => $status]);
    }

    public function test_admin_confirms_payment_then_accepts_and_both_staff_are_notified(): void
    {
        $this->actingAs($this->admin)->get(route('admin.appointments'))->assertSee('Confirm payment')->assertDontSee('>Accept<', false);
        $this->setStatus('confirmed')->assertSessionHas('error');
        $this->assertSame('pending', $this->appointment->refresh()->status);
        $this->assertSame(0, Appointment::unreadBy($this->nailTech->id)->count());

        $this->post(route('admin.appointments.payment', $this->appointment), ['payment_status' => 'verified'])->assertSessionHas('success');
        $this->get(route('admin.appointments'))->assertSee('>Accept<', false);
        $this->setStatus('confirmed')->assertSessionHas('success');

        $this->assertSame('confirmed', $this->appointment->refresh()->status);
        foreach ([[$this->hairStylist, 'Haircut'], [$this->nailTech, 'Manicure']] as [$staff, $service]) {
            $this->assertSame(1, Appointment::unreadBy($staff->id)->count());
            $this->actingAs($staff)->get(route('staff.appointments'))->assertSeeInOrder(['Notifications, 1 unread', 'New booking', "{$service} for Cara Client on "], false)->assertDontSee('>Accept<', false);
        }
    }

    public function test_staff_are_told_only_when_an_accepted_booking_is_cancelled(): void
    {
        $this->setStatus('cancelled');
        $this->assertNull($this->appointment->refresh()->staff_notified_at);

        $this->appointment->update(['status' => 'confirmed']);
        $this->setStatus('cancelled');

        $this->actingAs($this->nailTech)->get(route('staff.dashboard'))->assertSeeInOrder(['Notifications, 1 unread', 'Booking cancelled', 'Manicure for Cara Client']);
    }

    public function test_completing_a_booking_credits_each_staff_member_for_their_own_service(): void
    {
        $this->appointment->update(['status' => 'confirmed', 'payment_status' => 'verified']);

        $this->assertCount(0, AppointmentService::sales()->get());
        $this->setStatus('completed')->assertSessionHas('success');

        $this->assertNotNull($this->appointment->refresh()->completed_at);
        $this->assertEquals([$this->hairStylist->id => '650.00', $this->nailTech->id => '450.00'], AppointmentService::sales()->get()->pluck('amount', 'staff_id')->all());
        $this->get(route('admin.sales'))->assertOk()->assertSee('1,100.00');
        $this->actingAs($this->nailTech)->get(route('staff.sales'))->assertOk()->assertSee('Manicure')->assertSee('450.00')->assertDontSee('Haircut');
    }

    public function test_completed_appointments_leave_the_appointment_list(): void
    {
        $this->actingAs($this->admin)->get(route('admin.appointments'))->assertSee('Cara Client');

        $this->appointment->update(['status' => 'completed']);

        $this->get(route('admin.appointments'))->assertDontSee('Cara Client')->assertSee('No open appointments');
        $this->get(route('admin.sales'))->assertSee('Cara Client');
    }

    public function test_every_role_can_open_appointment_details(): void
    {
        $this->appointment->update(['notes' => 'Allergic to latex']);
        $modal = 'id="appointment-'.$this->appointment->id.'"';
        $customer = $this->appointment->customer;

        foreach ([[$this->admin, 'admin.appointments'], [$this->admin, 'admin.dashboard'], [$this->nailTech, 'staff.appointments'], [$this->nailTech, 'staff.dashboard'], [$customer, 'customer.appointments'], [$customer, 'customer.dashboard']] as [$user, $route]) {
            $this->actingAs($user)->get(route($route))->assertOk()->assertSee($modal, false)->assertSee('Allergic to latex');
        }

        $this->appointment->update(['status' => 'completed']);

        foreach ([[$this->admin, 'admin.sales'], [$this->admin, 'admin.dashboard'], [$this->nailTech, 'staff.sales']] as [$user, $route]) {
            $response = $this->actingAs($user)->get(route($route))->assertOk()->assertSee('Allergic to latex');
            $this->assertSame(1, substr_count($response->getContent(), $modal), "One details modal on {$route}");
        }
    }

    public function test_staff_cannot_accept_bookings_or_confirm_payments(): void
    {
        $this->actingAs($this->hairStylist);

        $this->post(route('admin.appointments.status', $this->appointment), ['status' => 'cancelled'])->assertForbidden();
        $this->post(route('admin.appointments.payment', $this->appointment), ['payment_status' => 'verified'])->assertForbidden();
    }

    public function test_staff_can_mark_only_their_own_notifications_as_read(): void
    {
        $this->appointment->update(['payment_status' => 'verified']);
        $this->setStatus('confirmed');

        $this->actingAs($this->hairStylist)->post(route('staff.notifications.read', $this->appointment))->assertRedirect(route('staff.appointments'));
        $this->assertSame(0, Appointment::unreadBy($this->hairStylist->id)->count());
        $this->assertSame(1, Appointment::unreadBy($this->nailTech->id)->count());

        $this->actingAs($this->nailTech)->post(route('staff.notifications.read'));
        $this->assertSame(0, Appointment::unreadBy($this->nailTech->id)->count());

        $this->setStatus('cancelled');
        $this->assertSame(1, Appointment::unreadBy($this->nailTech->id)->count(), 'A cancelled booking is unread again');
    }
}
