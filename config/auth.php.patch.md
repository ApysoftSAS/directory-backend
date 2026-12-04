# Parche para `config/auth.php`

Agregar el guard `app` y su provider. **No toque el guard `api`**: es el que usan
el panel administrativo y los negocios.

```php
'guards' => [

    // Existente. Personal de plataforma y negocios.
    'api' => [
        'driver'   => 'jwt',
        'provider' => 'users',
    ],

    // NUEVO. Usuarios finales (consumidores).
    'app' => [
        'driver'   => 'jwt',
        'provider' => 'app_users',
    ],

],

'providers' => [

    'users' => [
        'driver' => 'eloquent',
        'model'  => App\Models\User::class,
    ],

    // NUEVO
    'app_users' => [
        'driver' => 'eloquent',
        'model'  => App\Models\AppUser::class,
    ],

],
```

## Por qué dos guards y no un campo `type` en `users`

Ambos guards firman con el mismo `JWT_SECRET`, así que la separación no la da la
firma: la da el claim `guard` que `AppUser::getJWTCustomClaims()` incluye en el
token y que `AppJwtMiddleware` verifica en cada petición.

Con un solo guard y un campo `type`, cada consulta del panel tendría que
acordarse de filtrar los consumidores, y un solo olvido expondría la base de
usuarios. Con dos tablas y dos guards, el aislamiento es estructural.
