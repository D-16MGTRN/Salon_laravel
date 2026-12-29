<?php

namespace App\Models;

use Database\Factories\SlotHoldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A time kept for one customer while they pay.
 */
#[Fillable(['customer_id', 'start_at', 'segments', 'expires_at'])]
class SlotHold extends Model
{
    /** @use HasFactory<SlotHoldFactory> */
    use HasFactory;

    public const MINUTES = 15;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'segments' => 'array', 'expires_at' => 'datetime'];
    }

    /**
     * @param  Builder<SlotHold>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('expires_at', '>', now());
    }
}
