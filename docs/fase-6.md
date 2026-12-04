# Fase 6 — Ciclo de vida de la suscripción

## Estados
active → payment_failed (reintentos a 1, 3, 7 días) → grace (10 días) → suspended → cancelled (baja a Free)

## Regla de oro
Un bono que el usuario ya reclamó se respeta siempre, incluso si el negocio deja de pagar.

## Suspensión
- Bonos activos se pausan
- Cupones ya reclamados siguen siendo canjeables
- Ficha visible en el directorio

## Downgrade
- Se programa al fin del ciclo pagado
- El propietario elige qué sucursales conserva
- Las demás quedan inactivas, no se eliminan

## Upgrade
- Inmediato y prorrateado

## Comando
```php
Schedule::command('ubiky:process-subscriptions')->hourly();
```
