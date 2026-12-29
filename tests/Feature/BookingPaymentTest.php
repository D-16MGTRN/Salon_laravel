<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\GcashAccount;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $stylist;

    protected function setUp(): void
    {
        parent::setUp();

        GcashAccount::factory()->create();
        Storage::fake('local');
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->stylist = User::factory()->create(['role' => 'staff']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function bookingData(array $overrides = []): array
    {
        $service = Service::create(['name' => 'Makeup', 'category' => 'Makeup', 'duration_minutes' => 60, 'price' => 1250.50, 'is_active' => true]);

        return [
            'service_id' => [$service->id],
            'staff_id' => [$this->stylist->id],
            'start_at' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'payment_option' => 'half',
            'payment_reference' => '1234567890123',
            'payment_proof' => $this->fakeReceipt(),
            ...$overrides,
        ];
    }

    private function bookedAppointment(string $paymentStatus = 'pending'): Appointment
    {
        $this->actingAs($this->customer)->post(route('customer.booking.store'), $this->bookingData())->assertSessionHasNoErrors();
        $appointment = Appointment::sole();
        $appointment->update(['payment_status' => $paymentStatus]);

        return $appointment;
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function paymentOptions(): array
    {
        return ['half' => ['half', '625.25'], 'full' => ['full', '1250.50']];
    }

    #[DataProvider('paymentOptions')]
    public function test_customer_pays_half_or_full_with_a_server_calculated_amount(string $option, string $expectedAmount): void
    {
        $this->actingAs($this->customer)
            ->post(route('customer.booking.store'), $this->bookingData(['payment_option' => $option, 'payment_reference' => '1234 567 890123', 'payment_amount' => 1]))
            ->assertRedirect(route('customer.appointments'));

        $appointment = Appointment::sole();
        $this->assertSame($option, $appointment->payment_option);
        $this->assertSame($expectedAmount, $appointment->payment_amount);
        $this->assertSame('1234567890123', $appointment->payment_reference);
        $this->assertSame('pending', $appointment->payment_status);
        Storage::disk('local')->assertExists($appointment->payment_proof_path);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidPayments(): array
    {
        return [
            'missing option' => [['payment_option' => ''], 'payment_option'],
            'unknown option' => [['payment_option' => 'quarter'], 'payment_option'],
            'missing reference' => [['payment_reference' => ''], 'payment_reference'],
            'missing proof' => [['payment_proof' => null], 'payment_proof'],
            'short reference' => [['payment_reference' => '12345'], 'payment_reference'],
        ];
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidPayments')]
    public function test_booking_rejects_invalid_payment_details(array $overrides, string $field): void
    {
        $this->actingAs($this->customer)
            ->post(route('customer.booking.store'), $this->bookingData($overrides))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_a_reference_number_cannot_be_reused(): void
    {
        $this->bookedAppointment();

        $this->post(route('customer.booking.store'), $this->bookingData(['start_at' => now()->addDays(4)->setTime(10, 0)->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('payment_reference');
    }

    public function test_booking_is_closed_while_gcash_is_not_configured(): void
    {
        GcashAccount::query()->delete();
        $booking = $this->bookingData();

        $this->actingAs($this->customer)->get(route('customer.booking'))->assertOk()->assertSee('Online booking is closed for now');
        $this->post(route('customer.booking.store'), $booking)->assertSessionHas('error');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_admin_verifies_a_payment_and_everyone_sees_the_details(): void
    {
        $appointment = $this->bookedAppointment();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.appointments.payment', $appointment), ['payment_status' => 'verified'])->assertSessionHas('success');

        $this->assertSame('verified', $appointment->refresh()->payment_status);
        $this->assertSame(625.25, $appointment->balanceDue());
        $pages = [[$admin, 'admin.appointments'], [$this->stylist, 'staff.appointments'], [$this->customer, 'customer.appointments']];
        foreach ($pages as [$user, $route]) {
            $this->actingAs($user)->get(route($route))->assertOk()
                ->assertSeeInOrder(['Makeup', $this->stylist->name, '1234567890123', 'Received', 'Balance ₱625.25']);
        }
    }

    public function test_only_the_customer_and_admins_can_view_the_proof(): void
    {
        $url = route('appointments.payment-proof', $this->bookedAppointment());

        foreach ([$this->customer, User::factory()->create(['role' => 'admin'])] as $user) {
            $this->actingAs($user)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        }
        foreach ([User::factory()->create(['role' => 'customer']), $this->stylist] as $user) {
            $this->actingAs($user)->get($url)->assertNotFound();
        }
    }

    public function test_booking_rejects_a_proof_that_is_not_an_image(): void
    {
        $this->actingAs($this->customer)
            ->post(route('customer.booking.store'), $this->bookingData(['payment_proof' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('payment_proof');
    }

    public function test_admin_saves_the_gcash_details_customers_see(): void
    {
        Storage::fake('public');
        GcashAccount::query()->delete();
        $this->bookingData();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.gcash'))->assertOk()->assertSee('Online booking stays closed');
        $this->post(route('admin.gcash.update'), ['name' => 'Salon', 'number' => '12345'])->assertSessionHasErrors('number');
        $this->post(route('admin.gcash.update'), ['name' => 'Salon', 'number' => '0900 000-0000', 'qr' => $this->fakeReceipt('qr.png')])->assertSessionHasNoErrors();

        $account = GcashAccount::sole();
        $this->assertSame('09000000000', $account->number);
        Storage::disk('public')->assertExists($account->qr_path);
        $this->actingAs($this->customer)->get(route('customer.booking'))->assertSee('0900 000 0000')->assertSee($account->qr_path, false);
        $this->get(route('admin.gcash'))->assertForbidden();
    }

    public function test_customer_can_correct_only_their_own_rejected_payment(): void
    {
        $appointment = $this->bookedAppointment('rejected');
        $oldProof = $appointment->payment_proof_path;
        $payload = ['payment_reference' => '9999999999999', 'payment_proof' => $this->fakeReceipt('new.png')];

        $this->actingAs(User::factory()->create(['role' => 'customer']))->post(route('customer.appointments.payment', $appointment), $payload)->assertNotFound();
        $this->actingAs($this->customer)->post(route('customer.appointments.payment', $appointment), $payload)->assertSessionHasNoErrors();

        $this->assertSame('pending', $appointment->refresh()->payment_status);
        $this->assertSame('9999999999999', $appointment->payment_reference);
        Storage::disk('local')->assertMissing($oldProof);
        Storage::disk('local')->assertExists($appointment->payment_proof_path);
        $this->post(route('customer.appointments.payment', $appointment), $payload)->assertForbidden();
    }
}
