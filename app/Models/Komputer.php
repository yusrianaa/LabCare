<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Komputer extends Model
{
    use HasFactory;

    protected $table = 'komputer';

    protected $fillable = [
        'laboratorium_id',
        'kode_komputer',
        'nama_komputer',
        'merk',
        'spesifikasi',
        'kondisi',
    ];

    protected function casts(): array
    {
        return [
            'laboratorium_id' => 'integer',
        ];
    }

    public function laboratorium(): BelongsTo
    {
        return $this->belongsTo(Laboratorium::class, 'laboratorium_id');
    }
}
