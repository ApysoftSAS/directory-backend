# Fase 2 — Motor de bonos y configuración de plataforma

El núcleo del producto. Todo lo demás —notificaciones, reseñas verificadas, analítica— depende de que esto exista.

---

## 1. Qué entra

### Motor de bonos

| Archivo | Para qué |
|---|---|
| `database/migrations/*_create_coupons_tables.php` | `coupons`, `coupon_branches`, `coupon_claims` |
| `app/Models/Coupon.php` | Bono con máquina de estados y reglas de vigencia |
| `app/Models/CouponClaim.php` | Cupón individual reclamado |
| `app/Services/CouponService.php` | Publicación, reclamo, devolución, validación de cupo |
| `app/Exceptions/CouponException.php` | Error de dominio con código HTTP propio |
| `app/Policies/CouponPolicy.php` | El dueño gestiona lo suyo; Admin gestiona todo |
| `app/Http/Controllers/Business/CouponController.php` | Dashboard del negocio |
| `app/Http/Controllers/App/AppCouponController.php` | Feed y reclamo del consumidor |
| `app/Http/Controllers/PublicCouponController.php` | Vitrina pública sin sesión |
| `app/Console/Commands/RefreshCoupons.php` | Activa programados, vence caducados |
| `tests/Feature/CouponLifecycleTest.php` | 14 tests del ciclo completo |
| `tests/Feature/CouponClaimTest.php` | 16 tests de reclamo, stock y antifraude |

### Configuración de plataforma (SMS y parámetros operativos)

| Archivo | Para qué |
|---|---|
| `database/migrations/*_create_platform_settings_table.php` | Tabla clave-valor tipada y cifrada |
| `app/Models/PlatformSetting.php` | Modelo con cifrado en reposo y vista segura para el panel |
| `app/Services/SettingsService.php` | Lectura cacheada y escritura con invalidación |
| `app/Services/Sms/SmsDriver.php` | Interfaz del driver |
| `app/Services/Sms/LogSmsDriver.php` | Modo simulación: sin costo, sin credenciales |
| `app/Services/Sms/HttpSmsDriver.php` | Pasarela genérica configurable |
| `app/Services/Sms/SmsGateway.php` | Punto único de envío, lee todo de la base de datos |
| `app/Services/VerificationCodeService.php` | **Reemplaza** el de la Fase 1: ahora envía por SMS |
| `app/Http/Controllers/Admin/PlatformSettingController.php` | CRUD del SuperAdmin + test de SMS |
| `database/seeders/PlatformSettingsSeeder.php` | Catálogo de ajustes con valores por defecto |

---

## 2. Cómo funciona el motor de bonos

### Cupo del plan

El negocio tiene un límite de bonos publicables por mes (`plans.max_active_coupons`). Los borradores no lo consumen; un bono cancelado tampoco. Un bono agotado sí, porque ya se publicó y ya notificó. `CouponService::canPublish()` pregunta antes de cada publicación.

Si el cupo está lleno, el endpoint devuelve **402**, no 422. El código 402 le dice a la interfaz que el bloqueo es por plan y que debe invitar a mejorarlo.

### Reclamo resistente a concurrencia

El descuento de existencias se hace con un `UPDATE` condicional:

```sql
UPDATE coupons SET claimed_count = claimed_count + 1
WHERE coupon_id = ? AND status = 'active'
  AND (total_stock IS NULL OR claimed_count < total_stock)
```

Si `affected_rows` es cero, alguien se adelantó. Esto evita la sobreventa que produce el patrón leer-comprobar-escribir: dos peticiones leen el mismo valor, ambas pasan la validación, y el stock se vende dos veces.

### Bono de bienvenida y celular verificado

El cupón de bienvenida exige `phone_verified_at` no nulo. Sin esto, basta crear cuentas con correos distintos para reclamar el incentivo una y otra vez. Un número de teléfono verificado es mucho más caro de conseguir que un correo.

La exigencia se puede desactivar desde el panel: `platform_settings` clave `coupons.welcome_requires_verified_phone`. Si el SMS aún no está activo, desactívala temporalmente.

### Acumulabilidad

Las reglas están en el documento funcional y se aplican en la **Fase 3**, al momento del canje. El flag `is_cumulative` ya se almacena. Aquí va un resumen de las reglas para que no se pierdan:

- No acumulable = no se combina con nada.
- Flash = nunca acumulable, por definición.
- Bienvenida = no acumulable con otro descuento del mismo negocio.
- Dos acumulables: descuento secuencial, nunca suma de porcentajes.

---

## 3. Cómo funciona la configuración de plataforma

### Todo vive en la base de datos

El SuperAdmin gestiona proveedor de SMS, credenciales, umbrales de saturación y parámetros de bonos desde el panel. No toca el `.env`, no redespliegua.

### Valores secretos

Las credenciales se guardan cifradas con `Crypt::encryptString()`. Al leerlas desde el panel, la respuesta dice `"is_set": true` pero `"value": null`. Nunca viajan al frontend. Se pueden sobrescribir, nunca consultar.

Si alguien necesita leer la credencial completa, tiene que entrar por base de datos o por tinker. Eso es intencional: un token que se puede leer desde el panel es un token que se filtra por captura de pantalla.

### SMS en modo simulación

El canal arranca apagado y en modo `log`. El SuperAdmin lo enciende cuando tenga un proveedor. Mientras tanto, `VerificationCodeService` intenta enviarlo por `SmsGateway`, el gateway ve que está deshabilitado, registra un info en el log y devuelve `false`. El código se envía de todas formas por correo si el propósito es login. Para verificación de celular, simplemente no llega — y el test de SMS en el panel lo muestra claramente.

---

## 4. Aplicación

### 4.1 Copiar los archivos

Todo va en su ruta equivalente del proyecto.

### 4.2 Registrar la policy de Coupon

En `app/Providers/AppServiceProvider.php`:

```php
use App\Models\Coupon;
use App\Policies\CouponPolicy;

// En el array $policies:
Coupon::class => CouponPolicy::class,
```

### 4.3 Registrar las rutas

**En `routes/api.php`:**

- Rutas públicas: copiar el bloque 1 de `routes/coupons-api.php`.
- Grupo Business: copiar el bloque 3.
- Grupo Admin: copiar el bloque 5.

**En `routes/app.php`:**

- Dentro del `Route::middleware('jwt.app')`: copiar `routes/app-coupons.php`.

### 4.4 Programar el comando

En `routes/console.php` o en `app/Console/Kernel.php`:

```php
Schedule::command('ubiky:refresh-coupons')->everyFiveMinutes();
```

### 4.5 Agregar a `Business`

```php
use App\Models\Coupon;

public function coupons()
{
    return $this->hasMany(Coupon::class, 'business_id', 'business_id');
}
```

### 4.6 Agregar a `AppUser`

```php
use App\Models\CouponClaim;

public function claims()
{
    return $this->hasMany(CouponClaim::class, 'app_user_id', 'app_user_id');
}
```

### 4.7 Ejecutar

```bash
git checkout -b fase-2/bonos-y-configuracion

php artisan migrate
php artisan db:seed --class=PlatformSettingsSeeder

php artisan test
```

---

## 5. Verificación

```bash
# Verificar que los ajustes de SMS están en la base
php artisan tinker
>>> \App\Models\PlatformSetting::where('group','sms')->pluck('key','label');

# El feed público debe estar vacío (no hay bonos publicados)
curl -i http://localhost:8000/api/coupons/public

# Crear un bono de prueba: desde el frontend, crear borrador → publicar.
# O por curl con token de negocio:
#   POST /api/businesses/{id}/coupons
#   POST /api/coupons/{id}/publish

# Tras publicar, el feed público debe tener 1 resultado
curl -i http://localhost:8000/api/coupons/public

# Un consumidor reclama:
curl -X POST http://localhost:8000/api/app/coupons/{coupon_id}/claim \
  -H "Authorization: Bearer TOKEN_CONSUMIDOR"

# Y lo ve en su historial:
curl http://localhost:8000/api/app/claims \
  -H "Authorization: Bearer TOKEN_CONSUMIDOR"
```

---

## 6. Lo que esta fase deja para las siguientes

**Fase 3 — Canje y validación.** El cupón se reclama pero aún no se canjea por código. Falta el rol Validador de sucursal, el QR dinámico, la validación de acumulabilidad en caja, el modo offline y la ventana de reversión.

**Fase 4 — Notificaciones.** Publicar un bono debería notificar automáticamente. Los `platform_settings` del grupo `notifications` ya tienen los umbrales, pero la cola de envío no existe aún.

**Fase 5 — Reseñas verificadas.** Solo quien canjeó puede calificar. Depende de que `coupon_claims.status = redeemed` sea confiable, que es lo que asegura la Fase 3.
