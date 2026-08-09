<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\View;

class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;
    
    public $resetUrl;
    public $user;

    public function __construct($user, $resetUrl)
    {
        $this->user = $user;
        $this->resetUrl = $resetUrl;
    }

    public function build()
    {

        $path = resource_path('views/emails/reset-password.blade.php');

    return $this->subject('Recupera tu contraseña')
                ->html(View::file($path, ['user' => $this->user, 'resetUrl' => $this->resetUrl])->render());

          /*      return $this->subject('Recupera tu contraseña')
                    ->view('emails.reset-password');
        /*return $this->subject('Recuperación de contraseña')
            ->view('emails.reset-password')
            ->with(['token' => $this->token]);*/
    }
}
