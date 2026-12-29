<?php

namespace App\Models;

use Database\Factories\ServiceCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group of services. Services refer to it by name.
 */
#[Fillable(['name', 'staff_role_id'])]
class ServiceCategory extends Model
{
    /** @use HasFactory<ServiceCategoryFactory> */
    use HasFactory;

    /**
     * The specialty staff need for each category. Categories any staff member
     * can do are left out.
     *
     * @return array<string, string>
     */
    public static function requiredRoles(): array
    {
        return self::whereNotNull('staff_role_id')
            ->with('staffRole')
            ->get()
            ->mapWithKeys(fn (self $category): array => [$category->name => $category->staffRole->role_name])
            ->all();
    }

    public function staffRole(): BelongsTo
    {
        return $this->belongsTo(StaffRole::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'category', 'name');
    }
}
