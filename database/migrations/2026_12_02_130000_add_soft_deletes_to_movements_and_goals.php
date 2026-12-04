<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Papelera de movimientos y metas: al eliminar se llena deleted_at (borrado suave)
 * y durante 30 días se pueden restaurar o borrar definitivamente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->softDeletes()->index();
        });
        Schema::table('goals', function (Blueprint $table) {
            $table->softDeletes()->index();
        });
    }

    public function down(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
        Schema::table('goals', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
