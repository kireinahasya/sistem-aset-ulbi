<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetMahasiswaPassword extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $expire = (int) config('auth.passwords.mahasiswa.expire', 60);

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi')
            ->greeting('Halo, '.$notifiable->nama_mahasiswa.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Sistem Aset ULBI Anda.')
            ->action('Atur Ulang Kata Sandi', $this->resetUrl($notifiable))
            ->line("Tautan ini berlaku selama {$expire} menit.")
            ->line('Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini.');
    }
}
