<?php

namespace App\Mail;

use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Correo con el código de 6 dígitos (restablecer contraseña o recuperar cuenta). */
class SecurityCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $code, public string $purpose)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->purpose === VerificationCode::RESTORE_ACCOUNT
            ? 'LukApp · Código para recuperar tu cuenta'
            : 'LukApp · Código para restablecer tu contraseña');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.security-code', with: [
            'name' => $this->user->name,
            'code' => $this->code,
            'minutes' => VerificationCode::TTL_MINUTES,
            'action' => $this->purpose === VerificationCode::RESTORE_ACCOUNT ? 'recuperar tu cuenta' : 'restablecer tu contraseña',
        ]);
    }
}
