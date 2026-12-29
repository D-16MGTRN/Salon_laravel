<?php

namespace App\Models;

use Database\Factories\GcashAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The salon's GCash account that customers pay into. Only one row is used.
 */
#[Fillable(['name', 'number', 'qr_path'])]
class GcashAccount extends Model
{
    /** @use HasFactory<GcashAccountFactory> */
    use HasFactory;

    public function formattedNumber(): string
    {
        return substr($this->number, 0, 4).' '.substr($this->number, 4, 3).' '.substr($this->number, 7);
    }
}
