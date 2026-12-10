<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laboratory extends Model
{
    use HasFactory;

    protected $table = 'laboratorium';

    protected $fillable = [
        'kode_lab',
        'nama_laboratorium',
        'lokasi',
        'kapasitas',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
        ];
    }

    public function computers(): HasMany
    {
        return $this->hasMany(Computer::class, 'laboratorium_id');
    }

    public function usageSchedules(): HasMany
    {
        return $this->hasMany(UsageSchedule::class, 'laboratorium_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'lab_id');
    }

    public function weeklySchedules(): HasMany
    {
        return $this->hasMany(LabSchedule::class, 'lab_id');
    }

    public function toArray(): array
    {
        $attributes = parent::toArray();

        if (array_key_exists('nama_laboratorium', $attributes)) {
            $attributes['nama_lab'] = $attributes['nama_laboratorium'];
        }

        foreach ([
            'computers' => 'komputer',
            'usage_schedules' => 'jadwal_penggunaan',
        ] as $relation => $legacyName) {
            if (array_key_exists($relation, $attributes)) {
                $attributes[$legacyName] = $attributes[$relation];
                unset($attributes[$relation]);
            }
        }

        return $attributes;
    }
}
