# Fase 0 — Seguridad y saneamiento

Guía de aplicación. Los archivos vienen en la misma estructura del proyecto, así que en la mayoría de casos basta copiarlos encima. Los que requieren atención especial están marcados.

---

## 1. Archivos que se copian tal cual

| Archivo | Qué hace |
|---|---|
| `app/Http/Middleware/RoleMiddleware.php` | Nuevo. Autoriza por rol. |
| `app/Http/Middleware/ModuleMiddleware.php` | Nuevo. Autoriza por módulo, para permisos más finos. |
| `app/Models/Concerns/HasRolesAndModules.php` | Nuevo. Helpers `hasRole`, `hasAnyRole`, `isAdmin`. |
| `app/Policies/BusinessPolicy.php` | Nuevo. Decide sobre qué negocio concreto puede actuar cada usuario. |
| `config/security.php` | Nuevo. Saca `env()` del código de la aplicación. |
| `database/migrations/2026_08_19_000100_add_owner_user_id_to_businesses_table.php` | Nuevo. Agrega el dueño del negocio. |
| `tests/Feature/AuthorizationTest.php` | Nuevo. Criterio de aceptación de la fase. |
| `tests/Feature/BusinessOwnershipTest.php` | Nuevo. |
| `app/Utils/AesUtil.php` | Reemplaza. Lee de `config()` y falla explícito si falta la clave. |
| `config/cors.php` | Reemplaza. Orígenes por entorno y sin barra final. |
| `.github/workflows/tests.yml` | Reemplaza. Dispara en `main` y `develop`. |
| `.env.example` | Reemplaza. Incluye todas las variables del proyecto. |

## 2. Archivos que requieren fusión manual

| Archivo | Nota |
|---|---|
| `routes/api.php` | Reemplaza por completo. **Revísalo antes**: reorganicé todas las rutas por rol y conviene que confirmes que cada endpoint quedó donde esperas. |
| `bootstrap/app.php` | Reemplaza. Agrega los alias de middleware. |
| `app/Providers/AppServiceProvider.php` | Reemplaza. Conserva tu `Schema::defaultStringLength(191)` y añade el registro de policies. |
| `frontend/ProtectedRoute.tsx` | Va a `src/routes/ProtectedRoute.tsx` del frontend. |

---

## 3. Cambios que tienes que hacer a mano

### 3.1 Modelo `User`

Agregar el trait:

```php
use App\Models\Concerns\HasRolesAndModules;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, HasUuids, HasRolesAndModules;
```

### 3.2 Modelo `Business`

Agregar `owner_user_id` al `$fillable` y la relación:

```php
protected $fillable = [
    'owner_user_id',
    // ...el resto igual
];

public function owner()
{
    return $this->belongsTo(User::class, 'owner_user_id', 'user_id');
}
```

### 3.3 `ForgotPasswordController`

```php
// antes
$frontendUrl = env('FRONTEND_URL', 'http://localhost:5173');

// después
$frontendUrl = config('security.frontend_url');
```

### 3.4 `AuthController::me()`

El frontend necesita conocer los roles del usuario, y hoy `/me` devuelve el modelo pelado:

```php
public function me()
{
    $user = auth('api')->user();

    return response()->json([
        'user_id' => $user->user_id,
        'name'    => $user->name,
        'email'   => $user->email,
        'status'  => $user->status,
        'roles'   => $user->roleNames(),
    ]);
}
```

### 3.5 Aplicar las policies en `BusinessController`

El middleware `role` verifica que el usuario tenga rol de negocio; la policy verifica que ese negocio sea **suyo**. Hacen falta los dos. En cada método que reciba un negocio:

```php
public function update(Request $request, string $id)
{
    $business = Business::findOrFail($id);
    $this->authorize('update', $business);

    // ...lógica existente
}
```

Métodos a cubrir: `show`, `update`, `destroy`, `standOut`, `premium`, `reject`. En `BusinessBranchesController`, autorizar contra el negocio padre con `manageContent`.

Para que `$this->authorize()` exista, `app/Http/Controllers/Controller.php` debe usar el trait:

```php
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;
}
```

### 3.6 `.gitignore`

Agregar:

```
/build
/database/database.sqlite
_ide_helper.php
_ide_helper_models.php
.phpstorm.meta.php
```

Y sacarlos del índice sin borrarlos del disco:

```bash
git rm --cached database/database.sqlite _ide_helper.php
git rm -r --cached public/build 2>/dev/null || true
```

### 3.7 Roles en el frontend

`router.tsx` protege con `["admin"]`, `["registrador"]` y `["premium"]`, pero los roles reales en base de datos son `Admin`, `Register_Business` y `Business`. La comparación falla o pasa por accidente. Alinear:

| Antes en el router | Rol real |
|---|---|
| `admin` | `Admin` |
| `registrador` | `Register_Business` |
| `premium` | `Business` |

El `ProtectedRoute` nuevo compara en minúsculas, así que basta con escribir los nombres reales.

---

## 4. Orden de ejecución

```bash
# 1. Rama de trabajo
git checkout develop
git checkout -b fase-0/seguridad

# 2. Copiar los archivos y aplicar los cambios manuales de la sección 3

# 3. Variables nuevas en el .env (local y producción)
#    APP_AES_KEY, FRONTEND_URL, CORS_ALLOWED_ORIGINS,
#    MAX_LOGIN_ATTEMPTS, LOCK_MINUTES

# 4. Limpiar cachés y migrar
php artisan config:clear
php artisan route:clear
php artisan migrate

# 5. Verificar el backfill de dueños
php artisan tinker
>>> \App\Models\Business::whereNull('owner_user_id')->count();

# 6. Tests
php artisan test
```

**Sobre el paso 5:** la migración enlaza cada negocio con el usuario cuyo correo coincide exactamente. Los que queden en `null` necesitan asignación manual — no se les inventa dueño. Mientras tanto nadie con rol `Business` puede editarlos, y el `Admin` sí. Si el conteo es alto, avísame y preparamos un comando de asignación asistida.

---

## 5. Verificación

Antes de dar la fase por cerrada:

```bash
# Debe responder 401, no 200
curl -i -X POST https://TU_API/api/dashboard/plans \
  -H "Content-Type: application/json" \
  -d '{"name":"prueba","price":0,"duration_days":30}'

# Debe responder 401
curl -i https://TU_API/api/dashboard/stats

# Con un token de rol Business, debe responder 403
curl -i https://TU_API/api/users -H "Authorization: Bearer TOKEN_DE_NEGOCIO"

# El directorio público debe seguir en 200
curl -i https://TU_API/api/categories
```

Y `php artisan test` en verde.

---

## 6. Verificación pendiente

**Los alias de middleware.** El proyecto declara `jwt.verify` en `app/Http/Kernel.php` mediante `$routeMiddleware`, que es la forma del esqueleto de Laravel 10. En Laravel 12 el mecanismo es `$middleware->alias()` en `bootstrap/app.php`. No pude ejecutar PHP aquí para comprobar si la vía antigua sigue funcionando en tu versión exacta, así que **dejé las dos activas**: los alias en `bootstrap/app.php` y el `withBindings` del Kernel intactos. Ambos apuntan a la misma clase, de modo que el comportamiento no cambia.

Una vez que corras los tests y confirmes que todo responde igual, puedes borrar `app/Http/Kernel.php` y el bloque `withBindings`. Si algo se rompe al hacerlo, la causa está aquí.

---

## 7. Lo que esta fase deja abierto a propósito

**El cifrado AES del login.** No lo quité. `VITE_KEY` se compila dentro del bundle del frontend, así que la clave es pública para cualquiera que abra el JavaScript, y al ser simétrica sirve igual para cifrar y descifrar. Lo que protege las credenciales en tránsito es HTTPS. Lo dejé funcionando y documentado en `config/security.php` como ofuscación, no como control de seguridad, para que nadie tome una decisión apoyándose en ello. Retirarlo es una limpieza, no una urgencia.

**Antes de desplegar, verifica el valor de `APP_AES_KEY` en producción.** Con `config:cache` activo, la versión anterior caía silenciosamente al literal `1234567890123456`. Si tu `VITE_KEY` es ese literal, el login funciona hoy por coincidencia y seguirá funcionando. Si es otro, el login estaba roto tras cada despliegue y ahora, con `AesUtil` fallando de forma explícita, verás el error en vez del silencio.

**`/api/wompi/check-email`** sigue siendo público porque el checkout lo necesita antes de autenticar. Le puse límite por IP, pero responde si un correo está registrado, con qué plan y cuántos días le quedan. Eso permite enumerar clientes. Recomiendo reducir la respuesta a lo mínimo que el checkout necesita; lo dejo señalado porque tocarlo requiere revisar el flujo de pago completo.

**`CheckPremium`** quedó registrado como alias pero sin aplicar a ninguna ruta, igual que antes. En la Fase 1 lo reemplaza el `PlanLimitService`, que decide por límites del plan y no por una bandera booleana.
