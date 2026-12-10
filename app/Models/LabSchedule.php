<?php

namespace App\Models;

use Carbon\Carbon;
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

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class, 'lab_id');
    }

    public static function conflictsWith(
        int $labId,
        string $date,
        string $startTime,
        string $endTime
    ): bool {
        $weekdays = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
        $weekday = $weekdays[Carbon::parse($date)->dayOfWeek];

        if ($weekday === 'minggu') {
            return false;
        }

        return static::query()
            ->where('lab_id', $labId)
            ->where('hari', $weekday)
            ->where('jam_mulai', '<', Carbon::parse($endTime)->format('H:i:s'))
            ->where('jam_selesai', '>', Carbon::parse($startTime)->format('H:i:s'))
            ->exists();
    }
}
