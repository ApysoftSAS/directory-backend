<?php

/**
 * Valores que antes se leian con env() dentro del codigo de la aplicacion.
 *
 * Motivo del cambio: deploy.sh ejecuta `php artisan config:cache`. Despues de
 * cachear la configuracion Laravel deja de cargar el archivo .env, y cualquier
 * llamada a env() fuera de config/ devuelve el valor por defecto. En produccion
 * eso hacia que:
 *
 *   - la clave AES cayera al literal '1234567890123456' escrito en el codigo,
 *   - los enlaces de recuperacion apuntaran a http://localhost:5173.
 *
 * Al vivir aqui, los valores quedan congelados dentro del cache de config y se
 * leen con config('security.*'), que si funciona despues de config:cache.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Clave AES del payload de login
    |--------------------------------------------------------------------------
    |
    | Debe medir exactamente 16 bytes y coincidir con VITE_KEY del frontend.
    |
    | Advertencia: esta capa NO es un control de seguridad. VITE_KEY se compila
    | dentro del bundle del frontend, de modo que la clave es publica para
    | cualquiera que abra el JavaScript. Lo que protege las credenciales en
    | transito es HTTPS. Se conserva como ofuscacion, no como proteccion.
    |
    */
    'aes_key' => env('APP_AES_KEY'),

    /*
    |--------------------------------------------------------------------------
    | URL del frontend
    |--------------------------------------------------------------------------
    |
    | Base de los enlaces que se envian por correo (recuperacion de contrasena).
    |
    */
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    /*
    |--------------------------------------------------------------------------
    | Politica de bloqueo por intentos fallidos
    |--------------------------------------------------------------------------
    */
    'max_login_attempts' => (int) env('MAX_LOGIN_ATTEMPTS', 5),

    'lock_minutes' => (int) env('LOCK_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Códigos de un solo uso (Fase 1)
    |--------------------------------------------------------------------------
    */
    'code_ttl_minutes' => (int) env('CODE_TTL_MINUTES', 5),

    'terms_version' => env('TERMS_VERSION', '2026-08'),

];
