<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso de seguridad: cambio de contraseña o cuenta recuperada ("si no fuiste tú..."). */
class SecurityAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public const PASSWORD_CHANGED = 'password_changed';
    public const ACCOUNT_RESTORED = 'account_restored';

    public function __construct(public User $user, public string $event)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->event === self::ACCOUNT_RESTORED
            ? 'LukApp · Tu cuenta fue recuperada'
            : 'LukApp · Tu contraseña cambió');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.security-alert', with: [
            'name' => $this->user->name,
            'what' => $this->event === self::ACCOUNT_RESTORED ? 'Tu cuenta de LukApp fue recuperada' : 'La contraseña de tu cuenta de LukApp cambió',
            'when' => now()->translatedFormat('j \d\e F \d\e Y, g:i a'),
        ]);
    }
}
