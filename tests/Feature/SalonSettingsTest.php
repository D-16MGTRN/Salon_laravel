<?php

namespace Tests\Feature;

use App\Models\GcashAccount;
use App\Models\SalonHour;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SalonSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow('2027-01-03 08:00:00'); // Sunday, so tomorrow is Monday
        GcashAccount::factory()->create();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($this->admin);
    }

    /**
     * @param  array<string, array<string, string>>  $overrides
     * @return array<string, mixed>
     */
    private function hours(array $overrides = []): array
    {
        $days = array_fill_keys(SalonHour::DAYS, ['open' => '1', 'opens_at' => '09:00', 'closes_at' => '18:00']);

        return ['days' => [...$days, ...$overrides]];
    }

    /**
     * @return array<int, string>
     */
    private function freeTimes(Service $service, string $date): array
    {
        $response = $this->actingAs($this->customer)->postJson(route('customer.booking.slots'), ['date' => $date, 'service_ids' => [$service->id]])->assertOk();

        return collect($response->json('slots'))->where('available', true)->pluck('starts_at')->values()->all();
    }

    public function test_migrations_keep_the_previous_hours_and_category_rules(): void
    {
        $this->assertSame([['days' => 'Daily', 'hours' => '9:00 AM – 6:00 PM']], SalonHour::summary());
        $this->assertEquals(['Hair' => 'Hair Specialist', 'Nails' => 'Nail Technician', 'Skin' => 'Facial & Skin Care'], ServiceCategory::requiredRoles());
        $this->assertDatabaseHas('service_categories', ['name' => 'Makeup', 'staff_role_id' => null]);
    }

    public function test_booking_follows_the_saved_salon_hours(): void
    {
        $service = Service::factory()->create(['category' => 'Makeup', 'duration_minutes' => 60]);
        $stylist = User::factory()->create(['role' => 'staff']);

        $this->put(route('admin.settings.hours'), $this->hours(['monday' => ['open' => '1', 'opens_at' => '13:00', 'closes_at' => '15:00'], 'tuesday' => []]))->assertSessionHas('success');

        $this->assertSame(['13:00', '13:30', '14:00'], $this->freeTimes($service, '2027-01-04'));
        $this->assertSame([], $this->freeTimes($service, '2027-01-05'));
        $this->postJson(route('customer.booking.stylists'), ['service_id' => $service->id])->assertJsonPath('stylists.0.next_free', '2027-01-04T13:00');
        $booking = ['service_id' => [$service->id], 'staff_id' => [$stylist->id], 'payment_option' => 'full', 'payment_reference' => '1234567890123', 'payment_proof' => $this->fakeReceipt()];
        $this->post(route('customer.booking.store'), [...$booking, 'start_at' => '2027-01-05T10:00'])->assertSessionHasErrors(['start_at' => 'The salon is closed on that day. Please choose another date.']);
        $this->post(route('customer.booking.store'), [...$booking, 'start_at' => '2027-01-04T10:00'])->assertSessionHasErrors(['start_at' => 'Appointments must start and finish between 1:00 PM and 3:00 PM.']);
        $this->assertDatabaseCount('appointments', 0);
        $this->get(route('customer.booking'))->assertSee('Mon: 1:00 PM – 3:00 PM')->assertSee('Tue: Closed')->assertSee('Wed – Sun: 9:00 AM – 6:00 PM');
        $this->get('/')->assertSee('Tue: Closed');
    }

    public function test_invalid_salon_hours_are_rejected(): void
    {
        $this->put(route('admin.settings.hours'), $this->hours(['monday' => ['open' => '1', 'opens_at' => '18:00', 'closes_at' => '09:00']]))->assertSessionHasErrors('days.monday.closes_at');

        $this->assertCount(1, SalonHour::summary());
    }

    public function test_a_new_category_and_specialty_control_who_can_be_booked(): void
    {
        $this->post(route('admin.settings.specialties.store'), ['role_name' => 'Lash Artist'])->assertSessionHasNoErrors();
        $specialty = StaffRole::firstWhere('role_name', 'Lash Artist');
        $this->post(route('admin.settings.categories.store'), ['name' => 'Lashes', 'staff_role_id' => $specialty->id])->assertSessionHasNoErrors();
        $this->post(route('admin.services.store'), ['name' => 'Lash lift', 'category' => 'Lashes', 'duration_minutes' => 60, 'price' => 800])->assertSessionHasNoErrors();
        $this->post(route('admin.staff.store'), ['name' => 'Lea', 'email' => 'lea@example.com', 'password' => 'secret1234', 'specialties' => [$specialty->id]])->assertSessionHasNoErrors();
        $lea = User::firstWhere('email', 'lea@example.com');
        $service = Service::firstWhere('name', 'Lash lift');

        $this->actingAs($this->customer)->postJson(route('customer.booking.stylists'), ['service_id' => $service->id])->assertJsonCount(1, 'stylists')->assertJsonPath('stylists.0.id', $lea->id);

        $this->actingAs($this->admin)->put(route('admin.staff.update', $lea), ['name' => 'Lea', 'email' => 'lea@example.com'])->assertSessionHasNoErrors();
        $this->assertCount(0, $lea->staffRoles()->get());
        $this->actingAs($this->customer)->postJson(route('customer.booking.stylists'), ['service_id' => $service->id])->assertJsonCount(0, 'stylists');

        $this->actingAs($this->admin)->put(route('admin.settings.categories.update', ServiceCategory::firstWhere('name', 'Lashes')), ['staff_role_id' => ''])->assertSessionHasNoErrors();
        $this->actingAs($this->customer)->postJson(route('customer.booking.stylists'), ['service_id' => $service->id])->assertJsonCount(1, 'stylists');
    }

    public function test_categories_and_specialties_in_use_cannot_be_removed(): void
    {
        Service::factory()->create(['category' => 'Hair']);
        $hair = ServiceCategory::firstWhere('name', 'Hair');

        $this->delete(route('admin.settings.categories.destroy', $hair))->assertSessionHas('error');
        $this->delete(route('admin.settings.specialties.destroy', $hair->staffRole))->assertSessionHas('error');
        $this->delete(route('admin.settings.categories.destroy', ServiceCategory::firstWhere('name', 'Other')))->assertSessionHas('success');
        $this->delete(route('admin.settings.specialties.destroy', StaffRole::firstWhere('role_name', 'Colorist')))->assertSessionHas('success');

        $this->assertModelExists($hair);
        $this->assertDatabaseMissing('service_categories', ['name' => 'Other']);
    }

    public function test_services_need_an_existing_category(): void
    {
        $this->post(route('admin.services.store'), ['name' => 'Mystery', 'category' => 'Unknown', 'duration_minutes' => 60, 'price' => 100])->assertSessionHasErrors('category');
    }

    public function test_only_admins_can_change_settings(): void
    {
        $this->get(route('admin.settings'))->assertOk()->assertSee('Salon hours');

        $this->actingAs($this->customer)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($this->customer)->put(route('admin.settings.hours'), $this->hours())->assertForbidden();
    }
}
