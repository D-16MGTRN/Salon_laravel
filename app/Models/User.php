<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'image_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Staff who can still be booked and scheduled.
     *
     * @param  Builder<User>  $query
     */
    public function scopeActiveStaff(Builder $query): void
    {
        $query->where('role', 'staff')->whereNull('archived_at');
    }

    public function appointmentsAsCustomer(): HasMany
    {
        return $this->hasMany(Appointment::class, 'customer_id');
    }

    public function appointmentsAsStaff(): HasMany
    {
        return $this->hasMany(Appointment::class, 'staff_id');
    }

    public function recurringSchedules(): HasMany
    {
        return $this->hasMany(RecurringSchedule::class, 'staff_id');
    }

    public function staffSpecs(): HasMany
    {
        return $this->hasMany(StaffSpec::class, 'staff_id');
    }

    public function staffRoles(): BelongsToMany
    {
        return $this->belongsToMany(StaffRole::class, 'staff_specs', 'staff_id', 'role_id');
    }
}
