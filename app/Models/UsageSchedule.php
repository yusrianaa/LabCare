<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageSchedule extends Model
{
    use HasFactory;

    protected $table = 'jadwal_penggunaan';

    protected $attributes = [
        'status' => 'menunggu',
    ];

    protected $fillable = [
        'laboratorium_id',
        'user_id',
        'tanggal_penggunaan',
        'waktu_mulai',
        'waktu_selesai',
        'keperluan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'laboratorium_id' => 'integer',
            'user_id' => 'integer',
            'tanggal_penggunaan' => 'date:Y-m-d',
        ];
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class, 'laboratorium_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function toArray(): array
    {
        $attributes = parent::toArray();

        foreach ([
            'laboratory' => 'laboratorium',
            'user' => 'pengguna',
        ] as $relation => $legacyName) {
            if (array_key_exists($relation, $attributes)) {
                $attributes[$legacyName] = $attributes[$relation];
                unset($attributes[$relation]);
            }
        }

        return $attributes;
    }
}
