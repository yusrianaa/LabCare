<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Computer extends Model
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

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class, 'laboratorium_id');
    }

    public function reservationDetails(): HasMany
    {
        return $this->hasMany(ReservationDetail::class, 'lab_computer_id');
    }

    public function toArray(): array
    {
        $attributes = parent::toArray();

        if (array_key_exists('kode_komputer', $attributes)) {
            $attributes['nomor_unit'] = $attributes['kode_komputer'];
        }

        if (array_key_exists('laboratorium_id', $attributes)) {
            $attributes['lab_id'] = $attributes['laboratorium_id'];
        }

        if (array_key_exists('laboratory', $attributes)) {
            $attributes['laboratorium'] = $attributes['laboratory'];
            unset($attributes['laboratory']);
        }

        return $attributes;
    }
}
