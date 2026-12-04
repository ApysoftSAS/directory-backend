<?php

namespace App\Console\Commands;

use App\Models\AppUser;
use App\Models\AppUserConsent;
use App\Models\AppUserPreference;
use App\Models\Category;
use App\Models\City;
use App\Models\CustomerRegistration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Convierte los registros de captacion existentes en cuentas de usuario.
 *
 * `customer_registrations` es un formulario de suscripcion: nombre, correo,
 * celular, pais, ciudades y categorias, sin contrasena. Esas personas dieron
 * su consentimiento para recibir promociones, asi que se les crea la cuenta
 * conservando sus intereses.
 *
 * Las cuentas quedan SIN contrasena. El acceso se hace por codigo de seis
 * digitos al correo, y quien quiera puede definir una contrasena despues.
 * Generar contrasenas al azar y enviarlas por correo seria peor: viajan en
 * texto plano y casi nadie las cambia.
 *
 * Uso:
 *   php artisan ubiky:migrate-customer-registrations --dry-run
 *   php artisan ubiky:migrate-customer-registrations
 */
class MigrateCustomerRegistrations extends Command
{
    protected $signature = 'ubiky:migrate-customer-registrations
                            {--dry-run : Muestra lo que haría sin escribir nada}';

    protected $description = 'Convierte los registros de captación en cuentas de usuario final';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Modo simulación: no se escribirá nada en la base de datos.');
        }

        $total     = CustomerRegistration::count();
        $creados   = 0;
        $omitidos  = 0;
        $conflicto = [];

        $this->info("Registros de captación encontrados: {$total}");

        CustomerRegistration::chunkById(200, function ($registros) use ($dryRun, &$creados, &$omitidos, &$conflicto) {
            foreach ($registros as $registro) {
                $email = mb_strtolower(trim((string) $registro->email));

                if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $conflicto[] = "{$registro->customer_registrations_id}: correo inválido";
                    $omitidos++;
                    continue;
                }

                if (AppUser::withTrashed()->where('email', $email)->exists()) {
                    $omitidos++;
                    continue;
                }

                if ($dryRun) {
                    $creados++;
                    continue;
                }

                DB::transaction(function () use ($registro, $email, &$creados) {
                    $user = AppUser::create([
                        'name'    => $registro->name ?: 'Usuario',
                        'email'   => $email,
                        'phone'   => $registro->phone,
                        'city_id' => $this->resolveCity($registro->cities),
                        'status'  => 'active',
                    ]);

                    $categorias = $this->resolveCategories($registro->categories);

                    if (! empty($categorias)) {
                        $user->categories()->sync($categorias);
                    }

                    AppUserPreference::create([
                        'app_user_preference_id' => (string) Str::uuid(),
                        'app_user_id'      => $user->app_user_id,
                        'accepts_app_push' => true,
                        'accepts_web_push' => false,
                        'accepts_email'    => true,
                        'opted_out'        => false,
                    ]);

                    // El consentimiento se hereda del formulario original y se
                    // deja constancia de su procedencia, para poder demostrar
                    // de dónde salió si alguien lo reclama.
                    AppUserConsent::create([
                        'app_user_consent_id' => (string) Str::uuid(),
                        'app_user_id'   => $user->app_user_id,
                        'channel'       => 'email',
                        'action'        => 'granted',
                        'terms_version' => config('security.terms_version'),
                        'source'        => 'migracion:customer_registrations',
                        'created_at'    => $registro->created_at,
                        'updated_at'    => $registro->created_at,
                    ]);

                    $creados++;
                });
            }
        });

        $this->newLine();
        $this->info("Cuentas creadas: {$creados}");
        $this->info("Omitidos (ya existían o correo inválido): {$omitidos}");

        if (! empty($conflicto)) {
            $this->newLine();
            $this->warn('Registros que requieren revisión manual:');
            foreach (array_slice($conflicto, 0, 20) as $linea) {
                $this->line('  - '.$linea);
            }
            if (count($conflicto) > 20) {
                $this->line('  ... y '.(count($conflicto) - 20).' más.');
            }
        }

        if ($dryRun) {
            $this->newLine();
            $this->warn('Simulación terminada. Ejecute sin --dry-run para aplicar.');
        }

        return self::SUCCESS;
    }

    /**
     * El formulario guardaba las ciudades como texto libre en un JSON. Se
     * intenta resolver la primera contra el catálogo; si no coincide, se deja
     * en null en lugar de asignar una ciudad equivocada.
     */
    private function resolveCity(mixed $ciudades): ?string
    {
        $lista = is_array($ciudades) ? $ciudades : [];

        foreach ($lista as $valor) {
            if (Str::isUuid((string) $valor)) {
                if (City::where('city_id', $valor)->exists()) {
                    return (string) $valor;
                }
                continue;
            }

            $ciudad = City::whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $valor))])->first();

            if ($ciudad) {
                return $ciudad->city_id;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function resolveCategories(mixed $categorias): array
    {
        $lista = is_array($categorias) ? $categorias : [];
        $ids   = [];

        foreach ($lista as $valor) {
            if (Str::isUuid((string) $valor)) {
                if (Category::where('category_id', $valor)->exists()) {
                    $ids[] = (string) $valor;
                }
                continue;
            }

            $categoria = Category::whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $valor))])->first();

            if ($categoria) {
                $ids[] = $categoria->category_id;
            }
        }

        return array_unique($ids);
    }
}
