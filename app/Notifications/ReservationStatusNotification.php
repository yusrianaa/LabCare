<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Reservation $reservation,
        private readonly string $status
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $statusLabels = [
            'approved' => 'disetujui',
            'rejected' => 'ditolak',
            'completed' => 'diselesaikan',
        ];

        return [
            'reservation_id' => $this->reservation->id,
            'status' => $this->status,
            'title' => 'Reservasi '.($statusLabels[$this->status] ?? $this->status),
            'message' => "Reservasi laboratorium pada {$this->reservation->tanggal_pakai} "
                ."pukul {$this->reservation->jam_mulai}-{$this->reservation->jam_selesai} "
                ."telah ".($statusLabels[$this->status] ?? $this->status).'.',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Status Reservasi LabCare');
    }
}
