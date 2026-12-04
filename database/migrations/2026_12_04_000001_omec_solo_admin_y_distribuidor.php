<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Portal OMEC: solo administrador (0) y distribuidor (3). Los demás niveles de venta pasan a distribuidor.
// Sin nivel y nivel 10 (retirado, sin acceso) se quedan igual para no dar acceso a nadie que no lo tenía.
return new class extends Migration
{
    public function up(): void
    {
        // Candado: nunca sobre la base del portal Tramec.
        if (str_contains(strtolower(DB::connection()->getDatabaseName()), 'tramec')) {
            throw new RuntimeException('Esta migración es solo para la base del portal OMEC.');
        }

        DB::table('users')->whereIn('level', [1, 2, 4, 5, 6, 7, 8, 9])->update(['level' => 3]);
    }

    public function down(): void
    {
        // No se puede reconstruir el nivel anterior.
    }
};
