<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'category', 'description', 'image_path', 'duration_minutes', 'price', 'is_active'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function (Service $service): void {
            if ($service->wasRecentlyCreated && ! $service->prices()->exists() || $service->wasChanged('price')) {
                $service->recordPrice();
            }
        });
    }

    /**
     * Keep the current price in the service's price record.
     */
    public function recordPrice(): void
    {
        $this->prices()->create(['price' => $this->price, 'changed_by' => auth()->id()]);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ServicePrice::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
