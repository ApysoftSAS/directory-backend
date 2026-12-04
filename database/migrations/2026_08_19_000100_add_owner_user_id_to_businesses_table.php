<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega el dueño del negocio.
 *
 * Hasta ahora la propiedad de un negocio se infería comparando
 * businesses.email con el correo del usuario. Ese campo es editable desde el
 * panel del propio negocio, de modo que cambiarlo permitía apropiarse de otro
 * registro. Con owner_user_id la relación queda explícita y verificable.
 *
 * La columna es nullable a propósito: hay negocios históricos sin usuario
 * asociado. El backfill enlaza los que coinciden por correo y deja el resto en
 * null para revisión manual, en lugar de inventar un dueño.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->uuid('owner_user_id')->nullable()->after('business_id');

            $table->foreign('owner_user_id')
                ->references('user_id')
                ->on('users')
                ->nullOnDelete();

            $table->index('owner_user_id');
        });

        // Backfill por coincidencia exacta de correo.
        $pairs = DB::table('businesses')
            ->join('users', 'users.email', '=', 'businesses.email')
            ->whereNotNull('businesses.email')
            ->select('businesses.business_id', 'users.user_id')
            ->get();

        foreach ($pairs as $pair) {
            DB::table('businesses')
                ->where('business_id', $pair->business_id)
                ->update(['owner_user_id' => $pair->user_id]);
        }
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropForeign(['owner_user_id']);
            $table->dropIndex(['owner_user_id']);
            $table->dropColumn('owner_user_id');
        });
    }
};
