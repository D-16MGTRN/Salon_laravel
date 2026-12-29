<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['staff_id', 'role_id'])]
class StaffSpec extends Model
{
    /** @use HasFactory<StaffSpecFactory> */
    use HasFactory;

    public $timestamps = false;

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(StaffRole::class, 'role_id');
    }

    public function appointmentServices(): HasMany
    {
        return $this->hasMany(AppointmentService::class, 'staff_id');
    }
}
