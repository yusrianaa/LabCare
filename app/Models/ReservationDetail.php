<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory; 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationDetail extends Model
{

    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'lab_computer_id',
        'catatan_kondisi',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function LabComputer(): BelongsTo
    {
        return $this->belongsTo(LabComputer::class, 'lab_computer_id');
    }
}
