<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabSchedule extends Model
{
    protected $fillable = [
        'lab_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'kegiatan',
        'penanggung_jawab',
    ];

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }
}
