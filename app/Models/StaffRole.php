<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['role_name'])]
class StaffRole extends Model
{
    /** @use HasFactory<StaffRoleFactory> */
    use HasFactory;

    public function staffSpecs(): HasMany
    {
        return $this->hasMany(StaffSpec::class, 'role_id');
    }

    public function staffSpecsForStaff($staffId): HasMany
    {
        return $this->staffSpecs()->where('staff_id', $staffId);
    }

    public function serviceCategories(): HasMany
    {
        return $this->hasMany(ServiceCategory::class);
    }
}
