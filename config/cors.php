<?php

/*
|--------------------------------------------------------------------------
| CORS
|--------------------------------------------------------------------------
|
| Los origenes se leen del entorno para no tener que tocar codigo al cambiar
| de dominio, y se normalizan quitando la barra final.
|
| Motivo: la lista anterior incluia 'https://directorio.apysoft.com.co/' con
| barra final. La cabecera Origin que envia el navegador nunca la lleva
| ('https://directorio.apysoft.com.co'), de modo que esa entrada no coincidia
| nunca y el frontend de produccion recibia error de CORS.
|
| Definir en .env, separados por coma:
|   CORS_ALLOWED_ORIGINS=https://directorio.apysoft.com.co,http://localhost:3000
|
*/

$origins = collect(explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')))
    ->map(fn ($origin) => rtrim(trim($origin), '/'))
    ->filter()
    ->values()
    ->all();

if (empty($origins)) {
    $origins = [
        'http://localhost:3000',
        'http://localhost:4173',
        'http://localhost:5173',
        'http://127.0.0.1:8000',
    ];
}

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $origins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // La API autentica con JWT en la cabecera Authorization, no con cookies de
    // sesion, asi que no hacen falta credenciales en las peticiones CORS.
    // Ademas, supports_credentials en true es incompatible con un origen
    // comodin si algun dia se necesitara.
    'supports_credentials' => false,

];
