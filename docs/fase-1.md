# Fase 1 — Cuentas de usuario final y motor de límites

Dos cimientos: que el consumidor exista como entidad con sesión propia, y que los planes signifiquen algo en código. Sin lo primero no hay dónde guardar favoritos ni bonos; sin lo segundo, la Fase 2 no puede impedir que un plan Free publique quinientos bonos.

---

## 1. Qué entra

### Tablas nuevas

| Tabla | Para qué |
|---|---|
| `app_users` | Cuenta del consumidor. Correo como llave, celular verificable. |
| `app_user_categories` | Categorías de interés. |
| `app_user_devices` | Tokens de push, por dispositivo y navegador. |
| `app_user_preferences` | Canales aceptados y baja total. |
| `app_user_consents` | Registro de consentimiento, solo inserción. |
| `app_user_verification_codes` | Códigos de seis dígitos, hasheados. |
| `favorites` | Usuario ↔ negocio. |

### Columnas nuevas en `plans`

`code`, `max_branches`, `max_active_coupons`, `max_notified_users`, `max_validators_per_branch`, `allows_email_channel`, `allows_web_push`, `allows_featured_profile`, `allows_seo`, `banners_per_week`, `promo_ads_per_month`.

### Endpoints — prefijo `/api/app`

| Método | Ruta | Auth |
|---|---|---|
| POST | `/register` | — |
| POST | `/login` | — |
| POST | `/login/request-code` | — |
| POST | `/login/code` | — |
| GET | `/me` | app |
| POST | `/logout`, `/refresh` | app |
| PUT | `/profile` | app |
| POST | `/profile/password` | app |
| PUT | `/profile/categories` | app |
| PUT | `/profile/preferences` | app |
| POST/DELETE | `/devices` | app |
| POST | `/phone/request-code`, `/phone/confirm` | app |
| GET/POST/DELETE | `/favorites` | app |

---

## 2. Decisiones que conviene entender antes de aplicar

### Por qué `app_users` y no un campo en `users`

`users` es el personal de la plataforma y los negocios: pocos registros, con roles y módulos. Los consumidores son otra cosa: muchos registros, sin roles, con favoritos y preferencias.

Si van en la misma tabla, cada consulta del panel tiene que acordarse de filtrar por rol para no arrastrar consumidores, y **un solo olvido expone la base de usuarios completa** en una pantalla administrativa. Con tablas separadas, el aislamiento es estructural.

### Cómo se mantienen separados los dos mundos

Los dos guards firman con el mismo `JWT_SECRET`, así que la firma no los distingue. Lo que los separa es el claim `guard: "app"` que `AppUser::getJWTCustomClaims()` mete en el token y que `AppJwtMiddleware` verifica en cada petición.

Hay dos tests que cubren exactamente esto: un token de consumidor debe recibir 403 en `/api/users`, y un token administrativo debe recibir 403 en `/api/app/me`. **Si alguno falla, la separación no está funcionando.**

### Por qué los planes tienen `code`

Hoy los planes se llaman Básico, Gold y Premium; el documento funcional los llama Free, Pro y Pro Max. Si el código pregunta por el nombre, renombrarlos en la landing rompe todos los límites. `code` es el identificador estable, y el nombre queda libre para marketing.

Un plan sin `code` recibe los límites más restrictivos. Es deliberado: si alguien crea un plan desde el panel y olvida el código, el sistema no debe regalar capacidad por accidente.

### Por qué las cuentas migradas no llevan contraseña

El comando de migración crea las cuentas sin contraseña. Entran con código de seis dígitos al correo y definen contraseña después si quieren. Generar contraseñas al azar y enviarlas por correo sería peor: viajan en texto plano y casi nadie las cambia.

---

## 3. Aplicación

### 3.1 Copiar archivos

Todos van en su ruta equivalente del proyecto. Los dos `.md` dentro de `config/` **no son código**: son parches para archivos existentes.

### 3.2 `config/auth.php`

Ver `config/auth.php.patch.md`. Agrega el guard `app` y el provider `app_users`. **No toque el guard `api`.**

### 3.3 `config/security.php`

Ver `config/security.php.append.md`. Agrega `code_ttl_minutes` y `terms_version`.

### 3.4 `bootstrap/app.php`

Agregar el alias:

```php
'jwt.app' => \App\Http\Middleware\AppJwtMiddleware::class,
```

### 3.5 `routes/api.php`

Al final del archivo:

```php
Route::prefix('app')->group(base_path('routes/app.php'));
```

### 3.6 `Business` — relación con favoritos

```php
public function favoritedBy()
{
    return $this->belongsToMany(
        AppUser::class,
        'favorites',
        'business_id',
        'app_user_id'
    )->withTimestamps();
}

public function favoritesCount()
{
    return $this->hasMany(Favorite::class, 'business_id', 'business_id');
}
```

### 3.7 `.env`

```
CODE_TTL_MINUTES=5
TERMS_VERSION=2026-08
```

### 3.8 Frontend

- `frontend/appAuthService.ts` → `src/services/appAuthService.ts`
- `frontend/AppAuthContext.tsx` → `src/context/AppAuthContext.tsx`

Envolver la aplicación con `<AppAuthProvider>` en `AppLayout.tsx`.

**Ojo con el token:** el servicio guarda bajo `ubiky_app_token`, distinto del token administrativo. Es intencional — permite tener las dos sesiones abiertas sin que una cierre a la otra.

### 3.9 Ejecutar

```bash
git checkout -b fase-1/usuarios-y-limites

php artisan config:clear
php artisan migrate
php artisan db:seed --class=PlanLimitsSeeder

# Simular primero, siempre
php artisan ubiky:migrate-customer-registrations --dry-run
php artisan ubiky:migrate-customer-registrations

php artisan test
```

---

## 4. Verificación

```bash
# Registro
curl -X POST http://localhost:8000/api/app/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Ana","email":"ana@test.co","phone":"3001112233","password":"password123","accepts_terms":true,"channels":["app_push","email"]}'

# Código de acceso (con MAIL_MAILER=log, el correo sale en storage/logs)
curl -X POST http://localhost:8000/api/app/login/request-code \
  -H "Content-Type: application/json" -d '{"email":"ana@test.co"}'

# Un token de consumidor NO debe entrar al panel: espera 403
curl -i http://localhost:8000/api/users -H "Authorization: Bearer TOKEN_DEL_CONSUMIDOR"
```

Y comprobar que los planes quedaron con límites:

```bash
php artisan tinker
>>> \App\Models\Plans::select('code','name','max_branches','max_active_coupons')->get();
```

Si algún `code` sale `null`, la migración no reconoció ese nombre. Asignarlo a mano antes de seguir.

---

## 5. Lo que queda pendiente en esta fase

**Envío del código por SMS o WhatsApp.** `VerificationCodeService::deliver()` tiene el punto de extensión marcado, pero hoy el código de verificación de celular **no se envía a ningún lado**. Está así a propósito: elegir proveedor de SMS es una decisión con costo que no quise tomar por ti.

Mientras tanto hay dos caminos. El de menor fricción es no verificar el celular todavía y dejarlo para cuando la Fase 2 lo necesite de verdad — el control antifraude del cupón de bienvenida es lo único que depende de él. El otro es contratar un proveedor de SMS ahora e implementar el `deliver()`. **Mi recomendación: lo segundo, pero solo cuando arranque la Fase 2**, porque hasta entonces el celular verificado no protege nada y ya estarías pagando.

**Push web y push en aplicación.** Los dispositivos ya se registran y quedan almacenados, pero nadie envía nada aún. El motor de envío es la Fase 4.

**El endpoint público de registro de consumidores.** `POST /api/customer-registrations` sigue existiendo para no romper la landing "Suscríbete". Cuando el registro nuevo esté en producción, conviene apuntar ese formulario a `/api/app/register` y retirar el viejo. No lo toqué en esta fase para no romper nada en caliente.

---

## 6. Qué habilita esto para la Fase 2

- `PlanLimitService::maxActiveCoupons()` ya está listo para que el motor de bonos consulte el cupo antes de publicar.
- `favorites` es la señal principal de segmentación: quien marca un negocio recibe sus promociones con prioridad.
- `app_users.lat/lng/search_radius_km` sostiene la promoción flash por proximidad.
- `phone_verified_at` es el control antifraude del cupón de bienvenida.
- `app_user_devices` y `app_user_preferences` son la base del motor de notificaciones de la Fase 4.
