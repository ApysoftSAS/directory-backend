# Fases 6 y 7 — Suscripciones, analítica y cumplimiento

## Fase 6: Ciclo de vida de la suscripción

### Estados
`active` → `payment_failed` → `grace` (10 días) → `suspended` → `cancelled`

### Principio inquebrantable
Un bono que el usuario ya reclamó se respeta siempre. La suspensión oculta
bonos activos pero los cupones ya reclamados siguen siendo canjeables.

### Downgrade
Se programa al fin del ciclo. El propietario elige qué sucursales conserva.
Las demás quedan inactivas, no se eliminan. Se reactivan si vuelve a subir.

### Integración con Wompi
En `WompiController::handleWebhook()`, al detectar un pago fallido:
```php
app(SubscriptionService::class)->paymentFailed($subscription);
```

### Comando
```php
Schedule::command('ubiky:process-subscriptions')->hourly();
```

---

## Fase 7: Analítica, cumplimiento y piloto

### Dashboard de analítica del negocio
`GET /businesses/{id}/analytics` devuelve:
- Bonos: total, activos, reclamados, canjeados, tasa de conversión
- Canjes por mes (últimos 6 meses)
- Rating: promedio y cantidad de reseñas verificadas
- Notificaciones: cupo usado vs máximo
- Últimas 5 campañas con resultados
- Resumen del plan

### Habeas data (Ley 1581 de 2012)
- Eliminación de cuenta con 7 días de gracia
- Anonimización: nombre → "Usuario eliminado", correo aleatorizado, datos borrados
- Revocación automática de todos los consentimientos
- Los canjes y reseñas se conservan anonimizados para integridad referencial

### Comandos
```php
Schedule::command('ubiky:process-account-deletions')->daily();
Schedule::command('ubiky:process-subscriptions')->hourly();
Schedule::command('ubiky:refresh-coupons')->everyFiveMinutes();
Schedule::command('ubiky:process-scheduled-campaigns')->everyMinute();
```

### Resumen de todos los comandos programados
| Comando | Frecuencia | Fase |
|---|---|---|
| `ubiky:refresh-coupons` | Cada 5 min | 2 |
| `ubiky:process-scheduled-campaigns` | Cada minuto | 4 |
| `ubiky:process-subscriptions` | Cada hora | 6 |
| `ubiky:process-account-deletions` | Diario | 7 |
