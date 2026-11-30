<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationDetail extends Model
{
    protected $fillable = [
        'reservation_id',
        'lab_computer_id',
        'catatan_kondisi',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function computer(): BelongsTo
    {
        return $this->belongsTo(LabComputer::class, 'lab_computer_id');
    }
}
