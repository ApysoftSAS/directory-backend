<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Comandos programados de Ubiky
|--------------------------------------------------------------------------
*/

// Fase 2: Activa bonos programados, vence bonos y cupones caducados
Schedule::command('ubiky:refresh-coupons')->everyFiveMinutes();

// Fase 4: Dispara campañas de notificación programadas
Schedule::command('ubiky:process-scheduled-campaigns')->everyMinute();

// Fase 6: Reintentos de cobro, gracia vencida, downgrades
Schedule::command('ubiky:process-subscriptions')->hourly();

// Fase 7: Eliminaciones de cuenta cuyo plazo de gracia venció
Schedule::command('ubiky:process-account-deletions')->daily();
