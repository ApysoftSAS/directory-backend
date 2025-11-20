
# Directory Company

Descripción breve y concisa del propósito del proyecto, su contexto y público objetivo.

## Tabla de contenidos

- [Características](#características)
- [Requisitos](#requisitos)
- [Instalación rápida](#instalación-rápida)
- [Configuración](#configuración)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Comandos útiles](#comandos-útiles)
- [Testing](#testing)
- [Despliegue](#despliegue)
- [Contribución](#contribución)
- [Seguridad](#seguridad)
- [Changelog y licencia](#changelog-y-licencia)

## Características

- Arquitectura Laravel con organización por capas en [app](app/)
- Configuración central en [config/app.php](config/app.php)
- Sistema de rutas modular en [routes](routes/)
- Pipeline de assets con [vite.config.js](vite.config.js)
- Tests automatizados (ver [phpunit.xml](phpunit.xml) y [tests](tests/))

## Requisitos

- PHP >= 8.x
- Composer (ver [composer.json](composer.json))
- Node.js + npm/yarn (ver [package.json](package.json))
- Extensiones PHP recomendadas: mbstring, pdo, openssl, json, tokenizer
- Servidor web: Nginx/Apache o entorno local (Valet, Sail, Homestead)

## Instalación rápida

1. Clonar el repositorio y entrar al proyecto.
2. Instalar dependencias PHP y JS.
3. Configurar variables de entorno.

```bash
# archivo de ejemplo con ruta: .env.example
cp .env.example .env

# Instalar dependencias PHP
composer install

# Instalar dependencias JS
npm install

# Generar app key
php artisan key:generate

# Construir assets (desarrollo)
npm run dev

# Ejecutar servidor local
php artisan serve
```

Archivos relevantes:
- [artisan](artisan)
- [composer.json](composer.json)
- [package.json](package.json)
- [.env.example](.env.example)

## Configuración

- Copiar [`.env.example`](.env.example) a `.env` y ajustar las variables (DB, MAIL, QUEUE, etc.).
- Para producción:
  - Ejecutar `php artisan config:cache` y `php artisan route:cache`.
  - Asegurar permisos en `storage/` y `bootstrap/cache/`.

## Estructura del proyecto

- [app/](app/) — lógica de aplicación (Models, Http, Providers, Traits, Utils)
- [bootstrap/](bootstrap/) — arranque del framework (ver [bootstrap/app.php](bootstrap/app.php))
- [config/](config/) — configuración central (ver [config/app.php](config/app.php))
- [database/](database/) — migraciones y seeders
- [public/](public/) — punto de entrada público
- [resources/](resources/) — plantillas Blade, assets y traducciones
- [routes/](routes/) — definición de rutas
- [storage/](storage/) — logs, cache y uploads
- [tests/](tests/) — pruebas unitarias e integración
- [vendor/](vendor/) — dependencias instaladas por Composer

## Comandos útiles

Artisan más usados:

```bash
# Migraciones y seeders
php artisan migrate
php artisan db:seed

# Cache
php artisan config:cache
php artisan route:cache
php artisan view:clear

# Cola y jobs
php artisan queue:work
php artisan queue:restart

# Scheduler (ejecutar desde cron)
php artisan schedule:run
```

NPM / Vite:

```bash
# Desarrollo
npm run dev

# Producción
npm run build
```

## Testing

Ejecutar la suite de tests:

```bash
phpunit --configuration phpunit.xml
# o
vendor/bin/phpunit
```

Archivos relacionados:
- [phpunit.xml](phpunit.xml)
- [tests/](tests/)

## Despliegue (consejos avanzados)

- Usar CI/CD para pruebas automáticas y builds (GitHub Actions, GitLab CI).
- Configurar supervisor/systemd para procesos de cola:
  - `php artisan queue:work` supervisado.
- Usar workers y colas para tareas largas (colas redis/beanstalkd).
- Realizar despliegue cero-downtime:
  - Migraciones con `php artisan migrate --force`
  - Cacheo de configuración y rutas.
- Seguridad:
  - Asegurar que `.env` no sea accesible públicamente.
  - HTTPS forzado y encabezados de seguridad.

## Contribución

- Sigue las normas de estilo del repositorio.
- Abre Issues y PRs claras y pequeñas.
- Añade tests para funcionalidades nuevas.
- Actualiza `CHANGELOG.md` y documentación cuando corresponda.

## Seguridad

Si encuentras una vulnerabilidad, crea un issue privado o contacta al mantenedor principal. No publiques exploits en público.

## Changelog y licencia

- Changelog en [CHANGELOG.md](CHANGELOG.md)
- Revisa [composer.json](composer.json) para la licencia del proyecto.

