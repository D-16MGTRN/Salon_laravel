<?php

namespace App\Http\Controllers;

use App\Models\SalonHour;
use App\Models\ServiceCategory;
use App\Models\StaffRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalonSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'days' => SalonHour::DAYS,
            'hours' => SalonHour::all()->keyBy('day_of_week'),
            'categories' => ServiceCategory::withCount('services')->orderBy('name')->get(),
            'specialties' => StaffRole::withCount(['staffSpecs', 'serviceCategories'])->orderBy('role_name')->get(),
        ]);
    }

    public function updateHours(Request $request): RedirectResponse
    {
        $rules = [];
        $names = [];
        foreach (SalonHour::DAYS as $day) {
            $rules["days.{$day}.opens_at"] = ["required_with:days.{$day}.open", 'nullable', 'date_format:H:i'];
            $rules["days.{$day}.closes_at"] = ["required_with:days.{$day}.open", 'nullable', 'date_format:H:i', "after:days.{$day}.opens_at"];
            $names["days.{$day}.opens_at"] = ucfirst($day).' opening time';
            $names["days.{$day}.closes_at"] = ucfirst($day).' closing time';
        }
        $data = $request->validate($rules, [
            'required_with' => 'Please enter the :attribute.',
            'after' => 'The :attribute must be after the opening time.',
        ], $names);

        DB::transaction(function () use ($request, $data): void {
            foreach (SalonHour::DAYS as $day) {
                $open = $request->boolean("days.{$day}.open");
                SalonHour::updateOrCreate(['day_of_week' => $day], [
                    'opens_at' => $open ? $data['days'][$day]['opens_at'] : null,
                    'closes_at' => $open ? $data['days'][$day]['closes_at'] : null,
                ]);
            }
        });

        return back()->with('success', 'Salon hours saved. Customers can now book during these hours.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('service_categories', 'name')],
            'staff_role_id' => ['nullable', 'integer', Rule::exists('staff_roles', 'id')],
        ], [], ['name' => 'category name', 'staff_role_id' => 'specialty']);
        ServiceCategory::create($data);

        return back()->with('success', 'Category added.');
    }

    public function updateCategory(Request $request, ServiceCategory $serviceCategory): RedirectResponse
    {
        $data = $request->validate([
            'staff_role_id' => ['nullable', 'integer', Rule::exists('staff_roles', 'id')],
        ], [], ['staff_role_id' => 'specialty']);
        $serviceCategory->update(['staff_role_id' => $data['staff_role_id'] ?? null]);

        return back()->with('success', "{$serviceCategory->name} is updated.");
    }

    public function destroyCategory(ServiceCategory $serviceCategory): RedirectResponse
    {
        if ($serviceCategory->services()->exists()) {
            return back()->with('error', 'This category still has services, so it cannot be removed.');
        }
        $serviceCategory->delete();

        return back()->with('success', 'Category removed.');
    }

    public function storeSpecialty(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role_name' => ['required', 'string', 'max:80', Rule::unique('staff_roles', 'role_name')],
        ], [], ['role_name' => 'specialty']);
        StaffRole::create($data);

        return back()->with('success', 'Specialty added. You can now give it to staff on the Staff page.');
    }

    public function destroySpecialty(StaffRole $staffRole): RedirectResponse
    {
        if ($staffRole->staffSpecs()->exists() || $staffRole->serviceCategories()->exists()) {
            return back()->with('error', 'This specialty is still used by staff or a category, so it cannot be removed.');
        }
        $staffRole->delete();

        return back()->with('success', 'Specialty removed.');
    }
}
