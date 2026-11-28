<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laboratorium extends Model
{
    use HasFactory;

    protected $table = 'laboratorium';

    protected $fillable = [
        'nama_laboratorium',
        'lokasi',
        'kapasitas',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
        ];
    }

    public function komputer(): HasMany
    {
        return $this->hasMany(Komputer::class, 'laboratorium_id');
    }


    public function jadwalPenggunaan(): HasMany
    {
        return $this->hasMany(JadwalPenggunaan::class, 'laboratorium_id');
    }

}
