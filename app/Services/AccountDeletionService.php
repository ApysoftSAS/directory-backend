<?php

namespace App\Services;

use App\Models\AccountDeletionRequest;
use App\Models\AppUser;
use App\Models\AppUserConsent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Eliminacion de cuenta del consumidor (Ley 1581 de 2012).
 *
 * El mecanismo de revocacion debe ser tan sencillo como el de suscripcion.
 * La solicitud tiene un periodo de gracia de 7 dias durante el cual el
 * usuario puede cancelarla. Pasado ese plazo, se ejecuta la anonimizacion.
 */
class AccountDeletionService
{
    private const GRACE_DAYS = 7;

    public function request(AppUser $user, ?string $reason = null): AccountDeletionRequest
    {
        // Cancelar solicitudes anteriores pendientes
        AccountDeletionRequest::where('app_user_id', $user->app_user_id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        return AccountDeletionRequest::create([
            'account_deletion_request_id' => (string) Str::uuid(),
            'app_user_id'   => $user->app_user_id,
            'status'        => 'pending',
            'reason'        => $reason,
            'requested_at'  => now(),
            'scheduled_for' => now()->addDays(self::GRACE_DAYS),
        ]);
    }

    public function cancel(AppUser $user): bool
    {
        return AccountDeletionRequest::where('app_user_id', $user->app_user_id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']) > 0;
    }

    /**
     * Ejecuta las eliminaciones cuyo plazo ya paso.
     */
    public function processScheduled(): int
    {
        $count = 0;

        AccountDeletionRequest::where('status', 'pending')
            ->where('scheduled_for', '<=', now())
            ->chunkById(50, function ($requests) use (&$count) {
                foreach ($requests as $request) {
                    $this->execute($request);
                    $count++;
                }
            }, 'account_deletion_request_id');

        return $count;
    }

    private function execute(AccountDeletionRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $user = AppUser::find($request->app_user_id);

            if (! $user) {
                $request->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
                return;
            }

            // Anonimizar en lugar de borrar: se conserva el registro para
            // integridad referencial (resenas, canjes) pero sin datos
            // identificables.
            $user->forceFill([
                'name'     => 'Usuario eliminado',
                'nickname' => null,
                'email'    => 'deleted_' . Str::random(12) . '@deleted.ubiky',
                'phone'    => null,
                'password' => null,
                'lat'      => null,
                'lng'      => null,
                'status'   => 'inactive',
                'phone_verified_at' => null,
                'email_verified_at' => null,
            ])->save();

            // Borrar datos satelite
            $user->preferences()->delete();
            $user->devices()->delete();
            $user->categories()->detach();
            $user->favorites()->delete();

            // Registrar la revocacion de todos los consentimientos
            foreach (['app_push', 'web_push', 'email', 'terms'] as $channel) {
                AppUserConsent::create([
                    'app_user_consent_id' => (string) Str::uuid(),
                    'app_user_id' => $user->app_user_id,
                    'channel'     => $channel,
                    'action'      => 'revoked',
                    'source'      => 'account_deletion',
                ]);
            }

            // Soft-delete
            $user->delete();

            $request->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
        });
    }
}
