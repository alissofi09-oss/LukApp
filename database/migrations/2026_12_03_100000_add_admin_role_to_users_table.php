<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roles de administración: super (supremo), admin, soporte, analista.
 * Cualquier cuenta sigue siendo usuario; admin_role le da además acceso al panel de administración.
 * Los administradores que ya existían pasan a ser administradores supremos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_role', 20)->nullable()->index()->after('role');
        });

        DB::table('users')->where('role', 'admin')->update(['admin_role' => 'super']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['admin_role']);
            $table->dropColumn('admin_role');
        });
    }
};
