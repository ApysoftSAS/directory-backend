# Fase 5 — Reseñas verificadas y encuesta de satisfacción

El diferenciador más claro frente a los directorios genéricos: solo quien
canjeó puede calificar. Se elimina de raíz el problema de las reseñas falsas.

---

## Qué entra

- Migración: `verified_reviews`, `satisfaction_surveys`, `business_ratings`
- 3 modelos + `ReviewService`
- 4 controladores: consumidor, negocio, admin moderación, público
- 10 tests
- Frontend: `reviewService.ts`, `ReviewList.tsx` (integrable en ficha pública)

## Reglas

1. Solo puede calificar quien tiene un `coupon_claim` en estado `redeemed`.
2. Una reseña por canje.
3. El negocio responde pero no elimina. Solo puede reportar.
4. La moderación es exclusiva del SuperAdmin.
5. La calificación del directorio se calcula solo con reseñas visibles.
6. La encuesta se envía automáticamente tras el canje y al responderse
   se convierte en reseña verificada.

## Integración

### Trigger de la encuesta
En `RedemptionService::processRedemption()`, después del canje exitoso:

```php
app(ReviewService::class)->createSurvey($claim);
```

### Rutas
Ver `routes/fase5-routes.php`.

### Frontend
`ReviewList` se monta en la ficha pública del negocio, debajo de `PublicCouponList`:

```tsx
<ReviewList businessId={businessId} />
```

### Ejecutar
```bash
git checkout -b fase-5/resenas-verificadas
php artisan migrate
php artisan test
```
