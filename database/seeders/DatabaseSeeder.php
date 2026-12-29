<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Service;
use App\Models\StaffRole;
use App\Models\StaffSpec;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed staff roles catalog
        $roles = [
            ['role_name' => 'Hair Specialist'],
            ['role_name' => 'Nail Technician'],
            ['role_name' => 'Facial & Skin Care'],
            ['role_name' => 'Massage Therapist'],
            ['role_name' => 'Colorist'],
        ];

        foreach ($roles as $role) {
            StaffRole::updateOrCreate(
                ['role_name' => $role['role_name']],
                $role
            );
        }

        // Seed staff specs linking staff to their roles
        // Mia (staff@precyssalon.com) has Hair Specialist + Nail Technician
        // Liza has Facial & Skin Care + Hair Specialist
        // We'll create the users first, then link

        $admin = User::updateOrCreate(['email' => 'admin@precyssalon.com'], [
            'name' => 'Precy Admin',
            'role' => 'admin',
            'password' => 'password',
        ]);

        $staff = User::updateOrCreate(['email' => 'staff@precyssalon.com'], [
            'name' => 'Mia Santos',
            'role' => 'staff',
            'phone' => '0917 555 0142',
            'password' => 'password',
        ]);

        $adminUser = User::updateOrCreate(['email' => 'liza@example.com'], [
            'name' => 'Liza Ramos',
            'role' => 'staff',
            'password' => 'password',
        ]);

        // Seed staff_specs after users exist
        // Mia: Hair Specialist + Nail Technician
        StaffSpec::firstOrCreate(['staff_id' => $staff->id, 'role_id' => 1]);
        StaffSpec::firstOrCreate(['staff_id' => $staff->id, 'role_id' => 2]);
        // Liza: Facial & Skin Care + Hair Specialist
        StaffSpec::firstOrCreate(['staff_id' => $adminUser->id, 'role_id' => 3]);
        StaffSpec::firstOrCreate(['staff_id' => $adminUser->id, 'role_id' => 1]);

        // Seed services
        $services = collect([
            ['name' => 'Signature Haircut', 'category' => 'Hair', 'description' => 'A tailored cut and finish designed just for you.', 'duration_minutes' => 60, 'price' => 650],
            ['name' => 'Nourishing Hair Spa', 'category' => 'Hair', 'description' => 'A restorative treatment for soft, healthy-looking hair.', 'duration_minutes' => 90, 'price' => 1200],
            ['name' => 'Classic Manicure', 'category' => 'Nails', 'description' => 'A little polish, shaping, and care for your hands.', 'duration_minutes' => 45, 'price' => 450],
            ['name' => 'Glow Facial', 'category' => 'Skin', 'description' => 'A gentle facial treatment for a fresh, radiant glow.', 'duration_minutes' => 60, 'price' => 950],
        ])->map(fn (array $service) => Service::updateOrCreate(
            ['name' => $service['name']],
            [
                'category' => $service['category'],
                'description' => $service['description'],
                'duration_minutes' => $service['duration_minutes'],
                'price' => $service['price'],
                'is_active' => true,
            ]
        ));

        $customer = User::updateOrCreate(['email' => 'customer@example.com'], [
            'name' => 'Jamie Rivera',
            'role' => 'customer',
            'phone' => '0917 555 0198',
            'password' => 'password',
        ]);

        // Demo upcoming booking (single service)
        $upcomingAppointment = Appointment::firstOrCreate([
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'start_at' => now()->addDays(2)->setTime(10, 30),
        ], [
            'service_id' => $services->first()->id,
            'status' => 'pending',
            'notes' => 'Demo upcoming booking',
        ]);

        // Demo completed appointment (single service)
        $completed = Appointment::firstOrCreate([
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'start_at' => now()->subDays(3)->setTime(14, 0),
        ], [
            'service_id' => $services->get(2)->id,  // Classic Manicure
            'status' => 'completed',
            'completed_at' => now()->subDays(3)->setTime(14, 45),
        ]);
        $completed->refresh();  // Reload to get computed properties

        // Seed appointment_services pivot rows
        // For the upcoming single-service appointment: one pivot row
        $upcomingAptId = $upcomingAppointment->id;
        $firstSvc = $services->first();
        AppointmentService::firstOrCreate([
            'appointment_id' => $upcomingAptId,
            'service_id' => $firstSvc->id,
            'staff_id' => $staff->id,  // Mia covers Hair services
            'price_at_booking' => $firstSvc->price,
        ]);

        // For the completed Classic Manicure appointment: one pivot row
        $completedAptId = $completed->id;
        $manicureSvc = $services->get(2);
        AppointmentService::firstOrCreate([
            'appointment_id' => $completedAptId,
            'service_id' => $manicureSvc->id,
            'staff_id' => $staff->id,  // Mia covers Nails services
            'price_at_booking' => $manicureSvc->price,
        ]);

        // Add a multi-service demo: two appointments with multiple services each
        // Appointment with Haircut + Spa
        $multiApt = Appointment::firstOrCreate([
            'customer_id' => $admin->id,
            'staff_id' => $staff->id,
            'start_at' => now()->addDays(5)->setTime(11, 0),
        ], [
            'service_id' => $services->first()->id,  // Will be set to first service
            'status' => 'pending',
            'notes' => 'Multi-service booking demo',
        ]);

        // Add pivot rows for both services
        AppointmentService::firstOrCreate([
            'appointment_id' => $multiApt->id,
            'service_id' => $services->first()->id,  // Signature Haircut
            'staff_id' => $staff->id,
            'price_at_booking' => $services->first()->price,
        ]);

        AppointmentService::firstOrCreate([
            'appointment_id' => $multiApt->id,
            'service_id' => $services->get(1)->id,  // Nourishing Hair Spa
            'staff_id' => $staff->id,
            'price_at_booking' => $services->get(1)->price,
        ]);

        // Appointment with Manicure + Facial
        $multiApt2 = Appointment::firstOrCreate([
            'customer_id' => $admin->id,
            'staff_id' => $adminUser->id,
            'start_at' => now()->addDays(6)->setTime(14, 0),
        ], [
            'service_id' => $services->get(2)->id,  // Classic Manicure
            'status' => 'pending',
            'notes' => 'Multi-service booking demo 2',
        ]);

        AppointmentService::firstOrCreate([
            'appointment_id' => $multiApt2->id,
            'service_id' => $services->get(2)->id,  // Classic Manicure
            'staff_id' => $adminUser->id,  // Liza covers Skin/Nail
            'price_at_booking' => $services->get(2)->price,
        ]);

        AppointmentService::firstOrCreate([
            'appointment_id' => $multiApt2->id,
            'service_id' => $services->get(3)->id,  // Glow Facial
            'staff_id' => $adminUser->id,
            'price_at_booking' => $services->get(3)->price,
        ]);

        // Create a completed multi-service appointment with staff assignment per service
        $completedMulti = Appointment::firstOrCreate([
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'start_at' => now()->subDays(7)->setTime(16, 0),
        ], [
            'service_id' => $services->get(2)->id,  // Classic Manicure (lead service_id)
            'status' => 'completed',
            'completed_at' => now()->subDays(7)->setTime(17, 0),
        ]);

        AppointmentService::firstOrCreate([
            'appointment_id' => $completedMulti->id,
            'service_id' => $services->get(2)->id,  // Classic Manicure
            'staff_id' => $staff->id,
            'price_at_booking' => $services->get(2)->price,
        ]);

        AppointmentService::firstOrCreate([
            'appointment_id' => $completedMulti->id,
            'service_id' => $services->get(0)->id,  // Signature Haircut
            'staff_id' => $staff->id,  // Mia covers both Hair Specialist + Nail Technician
            'price_at_booking' => $services->get(0)->price,
        ]);

        // Model events are off while seeding, so start the price record here
        Service::doesntHave('prices')->get()->each->recordPrice();
    }
}
