<?php

namespace App\Policies;

use App\Models\Coupon;
use App\Models\User;

/**
 * Un bono pertenece a un negocio. Quien puede gestionar el contenido del
 * negocio puede gestionar sus bonos.
 */
class CouponPolicy
{
    public function view(User $user, Coupon $coupon): bool
    {
        if ($user->hasAnyRole(['Admin', 'Register_Business'])) {
            return true;
        }

        return $this->ownsBusiness($user, $coupon);
    }

    public function update(User $user, Coupon $coupon): bool
    {
        if ($user->hasRole('Admin')) {
            return true;
        }

        return $this->ownsBusiness($user, $coupon);
    }

    public function delete(User $user, Coupon $coupon): bool
    {
        if ($user->hasRole('Admin')) {
            return true;
        }

        return $this->ownsBusiness($user, $coupon);
    }

    /**
     * Anular un bono por incumplimiento de politicas es una decision de
     * plataforma, no del negocio.
     */
    public function moderate(User $user, Coupon $coupon): bool
    {
        return $user->hasRole('Admin');
    }

    private function ownsBusiness(User $user, Coupon $coupon): bool
    {
        $business = $coupon->business;

        return $business !== null
            && $business->owner_user_id !== null
            && $business->owner_user_id === $user->user_id;
    }
}
