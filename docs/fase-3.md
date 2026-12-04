# Fase 3 — Canje, validación y antifraude

Cierra el ciclo del bono: un cupón reclamado se convierte en un canje comprobado.
Sin esta fase, el negocio no tiene evidencia de que Ubiky le llevó un cliente.

---

## 1. Qué entra

### Backend

| Archivo | Para qué |
|---|---|
| Migración: `branch_validators`, `redemption_logs`, `anomaly_alerts` | Validadores, registro de canjes, alertas |
| `BranchValidator.php` | Modelo con JWT propio (guard `validator`) |
| `RedemptionLog.php`, `AnomalyAlert.php` | Modelos de log y alerta |
| `QrTokenService.php` | QR dinámico con HMAC y rotación de 30 segundos |
| `RedemptionService.php` | Canje, reversión, acumulabilidad, detección de anomalías |
| `ValidatorJwtMiddleware.php` | Guard separado para el validador |
| `ValidatorController.php` | CRUD de validadores (dueño del negocio) |
| `RedemptionController.php` | Login del validador, canje por código/QR/diferido, reversión, historial |
| `QrController.php` | Endpoint del QR dinámico del consumidor |
| `RedemptionSettingsSeeder.php` | Ajuste de la ventana de reversión |
| `RedemptionTest.php` | 20 tests |

### Frontend

| Archivo | Para qué |
|---|---|
| `validatorService.ts` | Servicio completo: login, canje, gestión, QR |
| `ValidatorApp.tsx` | Pantalla autónoma del validador: login + canje + historial |
| `ValidatorManager.tsx` | CRUD de validadores en el dashboard del negocio |
| `DynamicQrDisplay.tsx` | QR rotativo del consumidor con countdown |

---

## 2. Cómo funciona

### Tres métodos de canje

1. **Código de texto** — el usuario dicta 10 caracteres, el validador los teclea. Sin ambigüedades: el alfabeto excluye I, O, 0 y 1.
2. **QR dinámico** — firmado con HMAC-SHA256, rota cada 30 segundos. El validador escanea con la cámara. Acepta la ventana actual y la anterior para absorber desfase de reloj.
3. **Diferido** — sin conexión, el validador anota el código y la hora. Al recuperar conexión envía el lote. El log queda marcado como `deferred`.

### Quién puede hacer qué

| Acción | Quién | Motivo |
|---|---|---|
| Canjear un cupón | Validador de sucursal | Es quien está en la caja |
| Revertir un canje | Dueño del negocio | El validador no debe poder borrar la evidencia de un canje sospechoso |
| Crear/revocar validadores | Dueño del negocio | Control de acceso al punto de venta |
| Revisar alertas de anomalía | SuperAdmin | Visión global de la plataforma |

### Acumulabilidad en el canje

Las reglas que estaban definidas en el documento funcional ahora se aplican en `RedemptionService::assertCumulability()`:

- Flash nunca es acumulable.
- Bienvenida no acumulable con otro descuento del mismo negocio.
- Un bono marcado como no acumulable no se combina con ningún otro del mismo negocio en el mismo día.
- Dos acumulables sí se combinan.

"Mismo día" se define como la misma fecha UTC. No se acumula "misma transacción" porque no existe el concepto de ticket o canasta en la plataforma.

### Detección de anomalías

No bloquea. Alerta. El SuperAdmin revisa y decide.

| Patrón | Umbral |
|---|---|
| Canjes rápidos del mismo validador | ≥10 en 5 minutos |
| Canje en horario nocturno | Según `quiet_hours_start` |

Los umbrales se pueden ajustar desde `platform_settings`.

---

## 3. Integración

### 3.1 Guard `validator` en `config/auth.php`

```php
'guards' => [
    'api'       => ['driver' => 'jwt', 'provider' => 'users'],
    'app'       => ['driver' => 'jwt', 'provider' => 'app_users'],
    'validator' => ['driver' => 'jwt', 'provider' => 'validators'],  // NUEVO
],

'providers' => [
    'users'      => ['driver' => 'eloquent', 'model' => App\Models\User::class],
    'app_users'  => ['driver' => 'eloquent', 'model' => App\Models\AppUser::class],
    'validators' => ['driver' => 'eloquent', 'model' => App\Models\BranchValidator::class],  // NUEVO
],
```

### 3.2 Alias en `bootstrap/app.php`

```php
'jwt.validator' => \App\Http\Middleware\ValidatorJwtMiddleware::class,
```

### 3.3 Rutas

Ver `routes/fase3-routes.php`. Los bloques comentados indican en qué grupo del archivo existente van.

En `routes/app.php`, dentro del grupo `jwt.app`:

```php
Route::get('/claims/{claimId}/qr', [QrController::class, 'generate']);
```

### 3.4 Policy de Coupon

Registrar `CouponPolicy` si no se hizo en la Fase 2.

### 3.5 Relación en `Business`

```php
public function validators()
{
    return $this->hasMany(BranchValidator::class, 'business_id', 'business_id');
}
```

### 3.6 Programar el comando

Agregar a `routes/console.php`:

```php
Schedule::command('ubiky:refresh-coupons')->everyFiveMinutes();
```

### 3.7 Frontend

- `frontend/services/validatorService.ts` → `src/services/validatorService.ts`
- `frontend/components/business/redemption/ValidatorApp.tsx` → `src/components/business/redemption/ValidatorApp.tsx`
- `frontend/components/business/redemption/ValidatorManager.tsx` → `src/components/business/redemption/ValidatorManager.tsx`
- `frontend/components/app/coupons/DynamicQrDisplay.tsx` → `src/components/app/coupons/DynamicQrDisplay.tsx`

**ValidatorApp** es una pantalla autónoma. Se monta en una ruta propia (`/validador` o `/caja`) y no necesita el navbar ni el contexto del consumidor: el validador no es un usuario de la aplicación, es alguien en la caja del negocio.

```tsx
// En App.tsx:
case 'validador':
  return <ValidatorApp />;
```

**ValidatorManager** se monta dentro del dashboard del negocio (`PremiumDashboardNew`), junto con `BusinessCouponManager`:

```tsx
<ValidatorManager businessId={businessId} branches={branches} />
```

**DynamicQrDisplay** se muestra cuando el consumidor abre el detalle de un cupón reclamado:

```tsx
<DynamicQrDisplay claimId={claim.coupon_claim_id} initialCode={claim.code} />
```

### 3.8 Ejecutar

```bash
git checkout -b fase-3/canje-y-antifraude

php artisan migrate
php artisan db:seed --class=RedemptionSettingsSeeder
php artisan test
```

---

## 4. Verificación

```bash
# Login del validador
curl -X POST http://localhost:8000/api/validator/login \
  -H "Content-Type: application/json" \
  -d '{"email":"ana@cajera.test","password":"pass123"}'

# Canje por código
curl -X POST http://localhost:8000/api/validator/redeem/code \
  -H "Authorization: Bearer TOKEN_VALIDADOR" \
  -H "Content-Type: application/json" \
  -d '{"code":"ABCD1234EF"}'

# El mismo código una segunda vez: debe dar 422
# Un QR manipulado: debe dar 401
# Un token de validador contra /api/users: debe dar 403
```

---

## 5. Con la Fase 3 cerrada, el producto tiene un ciclo completo

```
Negocio crea bono → Bono se publica → Usuario lo ve en el feed →
Usuario lo reclama → Usuario va al local → Validador canjea →
Negocio ve el canje en su dashboard → Negocio sabe que Ubiky le llevó un cliente
```

Eso es lo que sostiene la venta de los planes pagos. Todo lo que sigue —notificaciones, reseñas, analítica— amplifica este ciclo pero no lo crea.
