<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Limites de plan como columnas numericas.
 *
 * Hasta ahora los beneficios vivian en `plans.benefits` (JSON libre) y en
 * `plan_details` como textos descriptivos del tipo "1 sede" o "Sin
 * promociones". Eso sirve para pintar la tabla comparativa de la landing, pero
 * no para que el codigo decida nada: no se puede comparar "1 sede" con el
 * numero de sucursales que el negocio esta intentando crear.
 *
 * Se conservan `benefits` y `plan_details` como contenido de marketing. Las
 * columnas nuevas son la fuente de verdad para aplicar limites.
 *
 * Se agrega tambien `code`: un identificador estable e independiente del
 * nombre comercial. Hoy los planes se llaman Basico, Gold y Premium; el
 * documento funcional los llama Free, Pro y Pro Max. Si el codigo se apoya en
 * el nombre, renombrar un plan rompe la logica de limites. Con `code`, el
 * nombre puede cambiar cuando quieran sin tocar nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('code')->nullable()->after('plan_id');

            $table->unsignedSmallInteger('max_branches')->default(1)->after('benefits');
            $table->unsignedInteger('max_active_coupons')->default(0)->after('max_branches');
            $table->unsignedInteger('max_notified_users')->default(0)->after('max_active_coupons');
            $table->unsignedSmallInteger('max_validators_per_branch')->default(1)->after('max_notified_users');

            $table->boolean('allows_email_channel')->default(false)->after('max_validators_per_branch');
            $table->boolean('allows_web_push')->default(false)->after('allows_email_channel');
            $table->boolean('allows_featured_profile')->default(false)->after('allows_web_push');
            $table->boolean('allows_seo')->default(false)->after('allows_featured_profile');

            $table->unsignedSmallInteger('banners_per_week')->default(0)->after('allows_seo');

            // null = ilimitado. Se distingue de 0, que significa "ninguna".
            $table->unsignedSmallInteger('promo_ads_per_month')->nullable()->after('banners_per_week');
        });

        // Los codigos se asignan por nombre actual. Si un plan no coincide,
        // queda en null y el PlanLimitService lo trata con los limites mas
        // restrictivos hasta que se corrija a mano.
        $map = [
            'Básico'  => 'free',
            'Basico'  => 'free',
            'Free'    => 'free',
            'Gold'    => 'pro',
            'Pro'     => 'pro',
            'Premium' => 'pro_max',
            'Pro Max' => 'pro_max',
        ];

        foreach ($map as $name => $code) {
            DB::table('plans')->where('name', $name)->update(['code' => $code]);
        }

        Schema::table('plans', function (Blueprint $table) {
            $table->index('code');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropIndex(['code']);
            $table->dropColumn([
                'code',
                'max_branches',
                'max_active_coupons',
                'max_notified_users',
                'max_validators_per_branch',
                'allows_email_channel',
                'allows_web_push',
                'allows_featured_profile',
                'allows_seo',
                'banners_per_week',
                'promo_ads_per_month',
            ]);
        });
    }
};
