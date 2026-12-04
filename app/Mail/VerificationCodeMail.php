<?php

namespace App\Mail;

use App\Models\AppUser;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public AppUser $user,
        public string $code,
        public string $purpose = 'login'
    ) {}

    public function build()
    {
        $subject = match ($this->purpose) {
            'email_verification' => 'Confirma tu correo en Ubiky',
            default              => 'Tu código de acceso a Ubiky',
        };

        return $this->subject($subject)
            ->view('emails.verification-code', [
                'user'            => $this->user,
                'code'            => $this->code,
                'minutosVigencia' => config('security.code_ttl_minutes', 5),
            ]);
    }
}
