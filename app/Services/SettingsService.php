<?php

namespace App\Services;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Cache;

/**
 * Lectura y escritura de la configuracion de plataforma.
 *
 * Se cachea por grupo porque estos valores se consultan en cada envio de
 * notificacion y no cambian casi nunca. Toda escritura invalida el cache del
 * grupo afectado, de modo que un cambio del SuperAdmin surte efecto de
 * inmediato sin reiniciar nada.
 */
class SettingsService
{
    private const CACHE_TTL = 3600;

    private const CACHE_PREFIX = 'platform_settings:';

    /**
     * Valor de un ajuste. `$default` se usa cuando no existe o esta vacio.
     */
    public function get(string $group, string $key, mixed $default = null): mixed
    {
        $value = $this->all($group)[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    /**
     * Todos los valores de un grupo, ya descifrados y tipados.
     *
     * @return array<string, mixed>
     */
    public function all(string $group): array
    {
        return Cache::remember(
            self::CACHE_PREFIX.$group,
            self::CACHE_TTL,
            fn () => PlatformSetting::where('group', $group)
                ->get()
                ->mapWithKeys(fn (PlatformSetting $s) => [$s->key => $s->typedValue()])
                ->all()
        );
    }

    public function set(string $group, string $key, mixed $value, ?string $updatedBy = null): PlatformSetting
    {
        $setting = PlatformSetting::firstOrNew(['group' => $group, 'key' => $key]);

        // Un ajuste que no existe en el catalogo se crea como texto plano y no
        // secreto. Los ajustes conocidos vienen del seeder con su tipo y sus
        // banderas ya definidos, asi que esto solo aplica a claves nuevas.
        if (! $setting->exists) {
            $setting->type = 'string';
            $setting->is_encrypted = false;
            $setting->is_secret = false;
        }

        $setting->setTypedValue($value);
        $setting->updated_by = $updatedBy;
        $setting->save();

        $this->forget($group);

        return $setting;
    }

    public function forget(string $group): void
    {
        Cache::forget(self::CACHE_PREFIX.$group);
    }

    public function flush(): void
    {
        foreach (PlatformSetting::distinct()->pluck('group') as $group) {
            $this->forget($group);
        }
    }
}
