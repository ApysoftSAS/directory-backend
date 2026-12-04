<?php

namespace App\Models\Concerns;

use Illuminate\Support\Collection;

/**
 * Helpers de autorizacion para el modelo User.
 *
 * Los resultados se memorizan por instancia para no repetir consultas dentro
 * de un mismo request: el middleware, las policies y los controladores suelen
 * preguntar por el rol varias veces en la misma peticion.
 */
trait HasRolesAndModules
{
    protected ?Collection $cachedRoleNames = null;

    protected ?Collection $cachedModuleNames = null;

    /**
     * Nombres de los roles activos del usuario, en minusculas.
     */
    public function roleNames(): Collection
    {
        if ($this->cachedRoleNames === null) {
            $this->cachedRoleNames = $this->roles()
                ->where('roles.active', true)
                ->pluck('roles.name')
                ->map(fn ($name) => mb_strtolower($name));
        }

        return $this->cachedRoleNames;
    }

    /**
     * Nombres de los modulos activos accesibles por los roles del usuario.
     */
    public function moduleNames(): Collection
    {
        if ($this->cachedModuleNames === null) {
            $this->cachedModuleNames = $this->allModules()
                ->where('active', 1)
                ->pluck('name')
                ->map(fn ($name) => mb_strtolower($name))
                ->unique()
                ->values();
        }

        return $this->cachedModuleNames;
    }

    public function hasRole(string $role): bool
    {
        return $this->roleNames()->contains(mb_strtolower($role));
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        $wanted = collect($roles)->map(fn ($r) => mb_strtolower(trim($r)));

        return $this->roleNames()->intersect($wanted)->isNotEmpty();
    }

    /**
     * @param  array<int, string>  $modules
     */
    public function hasAnyModule(array $modules): bool
    {
        $wanted = collect($modules)->map(fn ($m) => mb_strtolower(trim($m)));

        return $this->moduleNames()->intersect($wanted)->isNotEmpty();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('Admin');
    }

    public function isRegistrar(): bool
    {
        return $this->hasRole('Register_Business');
    }

    public function isBusiness(): bool
    {
        return $this->hasRole('Business');
    }

    /**
     * Limpia la memorizacion. Necesario tras asignar o revocar roles
     * dentro del mismo request.
     */
    public function forgetAuthorizationCache(): void
    {
        $this->cachedRoleNames = null;
        $this->cachedModuleNames = null;
    }
}
