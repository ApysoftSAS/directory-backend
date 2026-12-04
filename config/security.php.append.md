# Añadir a `config/security.php` (creado en la Fase 0)

```php
    /*
    |--------------------------------------------------------------------------
    | Códigos de un solo uso
    |--------------------------------------------------------------------------
    |
    | Vigencia del código de acceso y del de verificación de celular, en
    | minutos. El documento funcional define cinco.
    |
    */
    'code_ttl_minutes' => (int) env('CODE_TTL_MINUTES', 5),

    /*
    |--------------------------------------------------------------------------
    | Versión vigente de los términos y condiciones
    |--------------------------------------------------------------------------
    |
    | Se guarda junto a cada consentimiento. Sin esto no se puede demostrar
    | bajo qué texto aceptó el usuario, que es lo que exige la Ley 1581.
    | Al publicar términos nuevos, se sube este valor.
    |
    */
    'terms_version' => env('TERMS_VERSION', '2026-08'),
```

Y en `.env.example`:

```
CODE_TTL_MINUTES=5
TERMS_VERSION=2026-08
```
