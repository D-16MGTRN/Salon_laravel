<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\RecurringSchedule;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StaffScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-01-04 08:00:00'); // Monday
        $this->staff = User::factory()->create(['role' => 'staff', 'name' => 'Mia']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, mixed>
     */
    private function mondayOnly(array $overrides = []): array
    {
        return ['days' => ['monday' => ['working' => '1', 'starts_at' => '10:00', 'ends_at' => '16:00', 'break_start' => '12:00', 'break_end' => '13:00', ...$overrides]]];
    }

    public function test_weekly_hours_store_days_off_and_replace_the_previous_week(): void
    {
        $this->put(route('admin.schedules.weekly', $this->staff), $this->mondayOnly(['starts_at' => '08:00']))->assertSessionHasNoErrors();
        $this->put(route('admin.schedules.weekly', $this->staff), $this->mondayOnly())->assertSessionHas('success');

        $this->assertSame(7, $this->staff->recurringSchedules()->count());
        $this->assertSame(6, $this->staff->recurringSchedules()->where('schedule_status', 'day_off')->count());
        $this->get(route('admin.schedules'))->assertOk()->assertSeeInOrder(['Mia', '10:00 AM – 4:00 PM', 'Break 12:00 – 1:00 PM', 'Day off']);
        $this->actingAs($this->staff)->get(route('staff.schedule'))->assertOk()->assertSeeInOrder(['Monday', '10:00 AM – 4:00 PM', 'Tuesday', 'Day off']);
    }

    public function test_invalid_weekly_hours_keep_the_existing_schedule(): void
    {
        $this->put(route('admin.schedules.weekly', $this->staff), $this->mondayOnly());

        $this->put(route('admin.schedules.weekly', $this->staff), $this->mondayOnly(['ends_at' => '09:00', 'break_start' => '', 'break_end' => '']))->assertSessionHasErrors('days.monday.ends_at');
        $this->put(route('admin.schedules.weekly', $this->staff), $this->mondayOnly(['break_end' => '17:00']))->assertSessionHasErrors('days.monday.break_end');

        $this->assertSame('16:00', $this->staff->recurringSchedules()->firstWhere('day_of_week', 'monday')->ends_at->format('H:i'));
    }

    public function test_special_hours_replace_weekly_hours_for_one_date(): void
    {
        $this->put(route('admin.schedules.weekly', $this->staff), $this->mondayOnly());
        $special = ['staff_id' => $this->staff->id, 'date' => '2027-01-11', 'schedule_status' => 'working', 'starts_at' => '11:00', 'ends_at' => '15:00'];

        $this->post(route('admin.schedules.special'), $special)->assertSessionHasNoErrors();
        $this->post(route('admin.schedules.special'), [...$special, 'ends_at' => '14:00'])->assertSessionHasNoErrors();

        $this->assertSame(1, RecurringSchedule::where('is_exception', true)->count());
        $this->get(route('admin.schedules', ['week' => '2027-01-11']))->assertSee('11:00 AM – 2:00 PM')->assertSee('Special day');
        $this->delete(route('admin.recurring-schedules.destroy', RecurringSchedule::firstWhere('is_exception', true)));
        $this->get(route('admin.schedules', ['week' => '2027-01-11']))->assertDontSee('Special day');
    }

    public function test_several_days_off_warn_about_existing_bookings(): void
    {
        $service = Service::create(['name' => 'Haircut', 'category' => 'Hair', 'duration_minutes' => 60, 'price' => 500, 'is_active' => true]);
        Appointment::create(['customer_id' => User::factory()->create()->id, 'service_id' => $service->id, 'staff_id' => $this->staff->id, 'start_at' => '2027-01-06 10:00', 'status' => 'confirmed']);

        $this->post(route('admin.schedules.special'), ['staff_id' => $this->staff->id, 'date' => '2027-01-05', 'date_to' => '2027-01-07', 'schedule_status' => 'day_off'])
            ->assertSessionHas('success')
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, '1 booking'));

        $this->assertSame(3, RecurringSchedule::where('is_exception', true)->count());
    }

    public function test_staff_cannot_change_schedules(): void
    {
        $this->actingAs($this->staff)->put(route('admin.schedules.weekly', $this->staff), $this->mondayOnly())->assertForbidden();
    }
}
