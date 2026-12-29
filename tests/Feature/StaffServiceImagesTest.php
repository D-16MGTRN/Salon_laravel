<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffServiceImagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a fake uploaded image without relying on the GD extension.
     * A minimal 1x1 JPEG header is enough for Laravel's image validation.
     */
    private function fakeImage(string $name = 'photo.jpg'): UploadedFile
    {
        $jpeg = base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUg==');

        return UploadedFile::fake()->createWithContent($name, $jpeg);
    }

    public function test_admin_can_add_a_photo_when_creating_a_service(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.services.store'), [
            'name' => 'Balayage',
            'category' => 'Hair',
            'duration_minutes' => 120,
            'price' => 2500,
            'image' => $this->fakeImage('balayage.jpg'),
        ]);

        $response->assertRedirect();
        $service = Service::where('name', 'Balayage')->firstOrFail();
        $this->assertNotNull($service->image_path);
        Storage::disk('public')->assertExists($service->image_path);
    }

    public function test_admin_can_update_a_service_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $service = Service::factory()->create(['image_path' => 'services/old.jpg']);
        Storage::disk('public')->put('services/old.jpg', 'old');

        $response = $this->actingAs($admin)->post(route('admin.services.image', $service), [
            'image' => $this->fakeImage('new.jpg'),
        ]);

        $response->assertRedirect();
        $service->refresh();
        Storage::disk('public')->assertMissing('services/old.jpg');
        Storage::disk('public')->assertExists($service->image_path);
    }

    public function test_admin_can_remove_a_service_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $service = Service::factory()->create(['image_path' => 'services/pic.jpg']);
        Storage::disk('public')->put('services/pic.jpg', 'pic');

        $response = $this->actingAs($admin)->delete(route('admin.services.image.remove', $service));

        $response->assertRedirect();
        $this->assertNull($service->refresh()->image_path);
        Storage::disk('public')->assertMissing('services/pic.jpg');
    }

    public function test_admin_can_add_a_photo_when_creating_a_staff_member(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'password' => 'password123',
            'image' => $this->fakeImage('maria.jpg'),
        ]);

        $response->assertRedirect();
        $staff = User::where('email', 'maria@example.com')->firstOrFail();
        $this->assertSame('staff', $staff->role);
        $this->assertNotNull($staff->image_path);
        Storage::disk('public')->assertExists($staff->image_path);
    }

    public function test_admin_can_update_and_remove_a_staff_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff', 'image_path' => 'staff/old.jpg']);
        Storage::disk('public')->put('staff/old.jpg', 'old');

        $update = $this->actingAs($admin)->post(route('admin.staff.image', $staff), [
            'image' => $this->fakeImage('new.jpg'),
        ]);
        $update->assertRedirect();
        $staff->refresh();
        Storage::disk('public')->assertMissing('staff/old.jpg');
        Storage::disk('public')->assertExists($staff->image_path);

        $currentPath = $staff->image_path;
        $remove = $this->actingAs($admin)->delete(route('admin.staff.image.remove', $staff));
        $remove->assertRedirect();
        $this->assertNull($staff->refresh()->image_path);
        Storage::disk('public')->assertMissing($currentPath);
    }

    public function test_admin_cannot_change_a_non_staff_user_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($admin)->post(route('admin.staff.image', $customer), [
            'image' => $this->fakeImage('hacker.jpg'),
        ]);

        $response->assertNotFound();
    }

    public function test_customer_cannot_upload_staff_photos(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['role' => 'customer']);
        $staff = User::factory()->create(['role' => 'staff']);

        $response = $this->actingAs($customer)->post(route('admin.staff.image', $staff), [
            'image' => $this->fakeImage('sneaky.jpg'),
        ]);

        $response->assertForbidden();
    }
}
