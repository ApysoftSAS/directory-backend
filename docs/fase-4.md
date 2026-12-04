# Fase 4 — Motor de notificaciones

El canal que genera la recurrencia. Sin notificaciones el usuario tiene que
acordarse de abrir la aplicación; con ellas, el bono llega al bolsillo.

---

## 1. Qué entra

### Backend
- Migración: `notification_templates`, `notification_campaigns`, `notification_deliveries`, `notification_quotas`
- 4 modelos
- `NotificationEngine` — cadena completa de validación y segmentación
- `ChannelDispatcher` — envío por canal (push como stub, correo funcional)
- `ProcessNotificationCampaign` — job en cola
- `ProcessScheduledCampaigns` — comando para campañas programadas
- `NotificationCampaignController` — CRUD y envío para el negocio
- `NotificationTemplateController` — CRUD para el SuperAdmin
- 11 tests

### Frontend
- `notificationService.ts` — servicio completo
- `CampaignManager.tsx` — creación de campañas con segmentación, cupo y canales
- `TemplateManager.tsx` — gestión de plantillas para el SuperAdmin

---

## 2. Cadena de validación (en orden estricto)

1. **Segmentación** — ciudad, categorías de interés, favoritos, proximidad
2. **Preferencia del usuario** — opted_out silencia todo; canales individuales
3. **Canal disponible en el plan** — Free solo tiene push en app
4. **Cupo del plan** — `max_notified_users` por mes
5. **Topes de saturación** — máximo por usuario al día, por negocio a la semana
6. **Silencio nocturno** — configurable por el SuperAdmin
7. **Envío y registro** — entrega, apertura, conversión

Las transaccionales (confirmación de canje, bono por vencer, encuesta) saltan
los pasos 3, 4, 5 y 6: el usuario las espera y el negocio no las pidió.

---

## 3. Integración

### Rutas
Ver `routes/fase4-routes.php`. El bloque de negocio va en el grupo
`['jwt.verify', 'role:Business,Admin']` y el de admin en `['jwt.verify', 'role:Admin']`.

### Programar
```php
Schedule::command('ubiky:process-scheduled-campaigns')->everyMinute();
```

### Push real
`ChannelDispatcher::sendPush()` es un stub que registra en el log. Para
conectar FCM, OneSignal o Pusher: implementar el envío ahí usando el
`$device->push_token` que ya está almacenado.

### Ejecutar
```bash
git checkout -b fase-4/notificaciones
php artisan migrate
php artisan test
```

---

## 4. Con la Fase 4, el ciclo tiene motor

Negocio publica bono → Motor segmenta → Notifica por push/correo →
Usuario reclama → Va al local → Validador canjea → Campaña atribuye el canje.

La Fase 5 (reseñas verificadas) cierra el feedback: solo quien canjeó califica.
