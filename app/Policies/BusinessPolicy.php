<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

/**
 * Reglas de acceso a un negocio.
 *
 * Admin y Register_Business operan sobre cualquier negocio.
 * El rol Business solo opera sobre el negocio del que es dueño.
 *
 * No se usa el metodo before() para dar acceso total al Admin: un bypass
 * global esconde los casos en los que un administrador NO deberia poder
 * actuar, y esos casos aparecen mas adelante (por ejemplo, validar un canje
 * en nombre de un negocio).
 */
class BusinessPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Register_Business', 'Business']);
    }

    public function view(User $user, Business $business): bool
    {
        if ($user->hasAnyRole(['Admin', 'Register_Business'])) {
            return true;
        }

        return $this->owns($user, $business);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Register_Business']);
    }

    public function update(User $user, Business $business): bool
    {
        if ($user->hasAnyRole(['Admin', 'Register_Business'])) {
            return true;
        }

        return $this->owns($user, $business);
    }

    public function delete(User $user, Business $business): bool
    {
        return $user->hasRole('Admin');
    }

    /**
     * Destacar, marcar como premium o rechazar son decisiones de plataforma,
     * nunca del propio negocio.
     */
    public function moderate(User $user, Business $business): bool
    {
        return $user->hasAnyRole(['Admin', 'Register_Business']);
    }

    /**
     * Gestion de sucursales, bonos y contenido del negocio.
     */
    public function manageContent(User $user, Business $business): bool
    {
        if ($user->hasRole('Admin')) {
            return true;
        }

        return $this->owns($user, $business);
    }

    private function owns(User $user, Business $business): bool
    {
        return $business->owner_user_id !== null
            && $business->owner_user_id === $user->user_id;
    }
}
