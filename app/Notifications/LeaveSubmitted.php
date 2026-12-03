<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveSubmitted extends Notification
{
    public function __construct(private string $employeeName, private string $period)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $path = route('administration.index', ['status' => 'pending'], false);
        return (new MailMessage())
            ->subject('Pengajuan izin atau cuti baru di SAPA')
            ->line('Pemohon: ' . $this->employeeName)
            ->line('Periode: ' . $this->period)
            ->action('Tinjau pengajuan', rtrim(config('app.url'), '/') . $path)
            ->line('Masuk ke SAPA untuk melihat rincian dan memproses pengajuan.');
    }
}
