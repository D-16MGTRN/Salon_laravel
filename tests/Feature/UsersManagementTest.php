<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\RecurringSchedule;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsersManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create(['role' => 'staff', 'name' => 'Mia', 'password' => 'oldpass123']);
        $this->actingAs($this->admin);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function details(array $overrides = []): array
    {
        return ['name' => 'Mia Cruz', 'email' => 'mia@example.com', 'phone' => '0917 000 0000', 'password' => '', ...$overrides];
    }

    private function createAppointment(): Appointment
    {
        return Appointment::create([
            'service_id' => Service::factory()->create()->id,
            'customer_id' => User::factory()->create(['role' => 'customer'])->id,
            'staff_id' => $this->staff->id,
            'start_at' => now()->addDay(),
            'status' => 'pending',
        ]);
    }

    public function test_the_users_page_is_gone_and_staff_page_lists_only_staff(): void
    {
        User::factory()->create(['role' => 'customer', 'name' => 'Private Customer']);

        $this->get('/admin/users')->assertNotFound();
        $this->get(route('admin.staff'))->assertOk()->assertSee('Mia')->assertDontSee('Private Customer')->assertDontSee('/admin/users');
    }

    public function test_new_staff_get_a_default_schedule(): void
    {
        $this->post(route('admin.staff.store'), $this->details(['password' => 'secret1234']))->assertSessionHasNoErrors();

        $created = User::firstWhere('email', 'mia@example.com');
        $this->assertSame('staff', $created->role);
        $this->assertSame(
            ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
            RecurringSchedule::where('staff_id', $created->id)->orderBy('id')->pluck('day_of_week')->all(),
        );
    }

    public function test_admin_can_edit_staff_and_optionally_the_password(): void
    {
        $this->put(route('admin.staff.update', $this->staff), $this->details(['role' => 'admin']))->assertSessionHas('success');

        $this->staff->refresh();
        $this->assertSame(['Mia Cruz', 'mia@example.com', '0917 000 0000', 'staff'], [$this->staff->name, $this->staff->email, $this->staff->phone, $this->staff->role]);
        $this->assertTrue(Hash::check('oldpass123', $this->staff->password));

        $this->put(route('admin.staff.update', $this->staff), $this->details(['password' => 'newpass1234']))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpass1234', $this->staff->refresh()->password));
    }

    public function test_staff_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->put(route('admin.staff.update', $this->staff), $this->details(['email' => 'taken@example.com']))->assertSessionHasErrors('email');
        $this->post(route('admin.staff.store'), $this->details(['email' => 'taken@example.com', 'password' => 'secret1234']))->assertSessionHasErrors('email');
        $this->put(route('admin.staff.update', $this->staff), $this->details(['email' => $this->staff->email]))->assertSessionHasNoErrors();
    }

    public function test_archiving_staff_keeps_their_records_and_can_be_undone(): void
    {
        $appointment = $this->createAppointment();

        $this->post(route('admin.staff.archive', $this->staff))->assertSessionHas('success');

        $this->assertNotNull($this->staff->refresh()->archived_at);
        $this->assertModelExists($appointment);
        $this->get(route('admin.staff'))->assertDontSee('staff-person', false);
        $this->get(route('admin.staff', ['tab' => 'archived']))->assertSee('Mia')->assertSee('Restore');

        $this->post(route('admin.staff.restore', $this->staff))->assertSessionHas('success');
        $this->assertNull($this->staff->refresh()->archived_at);
    }

    public function test_archived_staff_cannot_sign_in_or_stay_signed_in(): void
    {
        $archived = User::factory()->archived()->create(['role' => 'staff', 'password' => 'secret1234']);

        $this->actingAs($archived)->get(route('staff.dashboard'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => $archived->email, 'password' => 'secret1234'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_archived_staff_cannot_be_booked_or_scheduled(): void
    {
        $this->post(route('admin.staff.archive', $this->staff));

        $this->post(route('admin.schedules.special'), ['staff_id' => $this->staff->id, 'date' => today()->addDay()->toDateString(), 'schedule_status' => 'day_off'])->assertSessionHasErrors('staff_id');
        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->postJson(route('customer.booking.slots'), ['date' => today()->addDay()->toDateString(), 'service_ids' => [Service::factory()->create()->id], 'staff_ids' => [$this->staff->id]])
            ->assertUnprocessable();
    }

    public function test_customer_and_admin_accounts_cannot_be_managed(): void
    {
        foreach ([User::factory()->create(['role' => 'customer']), $this->admin] as $account) {
            $this->put(route('admin.staff.update', $account), $this->details())->assertNotFound();
            $this->post(route('admin.staff.archive', $account))->assertNotFound();
            $this->assertModelExists($account);
        }
    }

    public function test_only_admins_can_manage_staff(): void
    {
        foreach ([$this->staff, User::factory()->create(['role' => 'customer'])] as $account) {
            $this->actingAs($account)->put(route('admin.staff.update', $this->staff), $this->details())->assertForbidden();
            $this->actingAs($account)->post(route('admin.staff.archive', $this->staff))->assertForbidden();
        }
    }
}
