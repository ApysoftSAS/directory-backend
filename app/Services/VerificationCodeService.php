<?php

namespace App\Services;

use App\Mail\VerificationCodeMail;
use App\Models\AppUser;
use App\Models\AppUserVerificationCode;
use App\Services\Sms\SmsGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Emision y validacion de codigos de un solo uso.
 *
 * Reglas del documento funcional: seis digitos, cinco minutos de vigencia,
 * un solo uso.
 *
 * Cambio respecto de la Fase 1: el codigo de verificacion de celular ya se
 * entrega, a traves de SmsGateway. Toda la configuracion del proveedor vive
 * en la base de datos y la administra el SuperAdmin.
 */
class VerificationCodeService
{
    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_PHONE = 'phone_verification';

    public const PURPOSE_EMAIL = 'email_verification';

    public function __construct(
        private readonly SmsGateway $sms
    ) {}

    /**
     * Genera un codigo, invalida los anteriores del mismo proposito y lo envia.
     *
     * Devuelve el codigo en claro unicamente para los tests y el entorno
     * local. En produccion no debe registrarse en ningun log.
     */
    public function issue(
        AppUser $user,
        string $purpose,
        ?string $destination = null,
        ?string $ip = null
    ): string {
        $code = $this->generateCode();

        DB::transaction(function () use ($user, $purpose, $destination, $ip, $code) {
            // Un usuario solo puede tener un codigo vivo por proposito. Si
            // pide otro, el anterior deja de servir: de lo contrario, pedir
            // codigos repetidamente ampliaria la ventana de adivinacion.
            AppUserVerificationCode::where('app_user_id', $user->app_user_id)
                ->where('purpose', $purpose)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            AppUserVerificationCode::create([
                'app_user_verification_code_id' => (string) Str::uuid(),
                'app_user_id' => $user->app_user_id,
                'purpose'     => $purpose,
                'code_hash'   => Hash::make($code),
                'destination' => $destination ?? $user->email,
                'attempts'    => 0,
                'expires_at'  => now()->addMinutes(config('security.code_ttl_minutes', 5)),
                'ip_address'  => $ip,
            ]);
        });

        $this->deliver($user, $purpose, $code, $destination);

        return $code;
    }

    /**
     * Valida un codigo. Devuelve null si es correcto, o un mensaje de error.
     */
    public function verify(AppUser $user, string $purpose, string $plainCode): ?string
    {
        $record = AppUserVerificationCode::where('app_user_id', $user->app_user_id)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->latest('created_at')
            ->first();

        if (! $record) {
            return 'El código no es válido o ya fue utilizado.';
        }

        if ($record->expires_at->isPast()) {
            return 'El código expiró. Solicite uno nuevo.';
        }

        if ($record->attempts >= AppUserVerificationCode::MAX_ATTEMPTS) {
            return 'Se agotaron los intentos. Solicite un código nuevo.';
        }

        if (! $record->matches($plainCode)) {
            $record->registerFailedAttempt();

            return 'El código no es válido o ya fue utilizado.';
        }

        $record->markUsed();

        return null;
    }

    /**
     * ¿Se puede verificar el celular ahora mismo?
     *
     * El panel y la aplicacion consultan esto para no ofrecer un boton de
     * "verificar mi celular" que no va a enviar nada.
     */
    public function canVerifyPhone(): bool
    {
        return $this->sms->isEnabled();
    }

    /**
     * Seis digitos, incluidos los que empiezan por cero.
     *
     * random_int es criptograficamente seguro; rand() y mt_rand() no lo son y
     * en un codigo de acceso esa diferencia importa.
     */
    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function deliver(AppUser $user, string $purpose, string $code, ?string $destination): void
    {
        if ($purpose === self::PURPOSE_PHONE) {
            $this->sms->send(
                $destination ?? (string) $user->phone,
                "Ubiky: tu código de verificación es {$code}. Vence en "
                    .config('security.code_ttl_minutes', 5).' minutos.'
            );

            return;
        }

        Mail::to($destination ?? $user->email)
            ->send(new VerificationCodeMail($user, $code, $purpose));
    }
}
