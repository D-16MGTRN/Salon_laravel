<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceArchiveAndPriceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Ada Admin']);
        $this->service = Service::factory()->create(['name' => 'Keratin Treatment', 'price' => 500, 'category' => ServiceCategory::firstOrCreate(['name' => 'Hair'])->name]);
        $this->actingAs($this->admin);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function details(array $overrides = []): array
    {
        return [...$this->service->only(['name', 'category', 'description', 'duration_minutes', 'price']), ...$overrides];
    }

    public function test_changing_the_price_adds_to_the_price_record(): void
    {
        $this->put(route('admin.services.update', $this->service), $this->details(['price' => 650]))->assertSessionHas('success');
        $this->put(route('admin.services.update', $this->service), $this->details(['price' => 650, 'name' => 'Keratin Care']));

        $this->assertSame(['500.00', '650.00'], $this->service->prices()->oldest('id')->pluck('price')->all());
        $this->get(route('admin.services', ['tab' => 'prices']))->assertOk()->assertSeeInOrder(['Keratin Care', '650.00', '150.00', 'Current', 'Ada Admin', '500.00', 'First price']);
    }

    public function test_archived_services_are_hidden_from_customers_and_can_be_restored(): void
    {
        $this->post(route('admin.services.archive', $this->service))->assertSessionHas('success');

        $this->assertFalse((bool) $this->service->refresh()->is_active);
        $this->get(route('admin.services', ['tab' => 'archived']))->assertSee('Keratin Treatment');
        $this->actingAs(User::factory()->create(['role' => 'customer']))->get(route('customer.services'))->assertDontSee('Keratin Treatment');

        $this->actingAs($this->admin)->post(route('admin.services.restore', $this->service));
        $this->assertTrue((bool) $this->service->refresh()->is_active);
    }

    public function test_only_admins_can_edit_or_archive_services(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->put(route('admin.services.update', $this->service), $this->details(['price' => 1]))->assertForbidden();
        $this->post(route('admin.services.archive', $this->service))->assertForbidden();
        $this->assertSame(1, $this->service->prices()->count());
    }
}
