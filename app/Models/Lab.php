<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lab extends Model
{
    protected $fillable = [
        'kode_lab',
        'nama_lab',
        'lokasi',
        'kapasitas',
        'status',
    ];

    public function computers(): HasMany
    {
        return $this->hasMany(LabComputer::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(LabSchedule::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
