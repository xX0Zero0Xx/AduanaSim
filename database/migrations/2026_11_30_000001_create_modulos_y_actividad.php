<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acceso_modulos', function (Blueprint $table) {
            $table->string('modulo')->primary();
            $table->boolean('activo')->default(true);
        });
        DB::table('acceso_modulos')->insert([['modulo' => 'cove'], ['modulo' => 'doda']]);
        Schema::create('actividad', function (Blueprint $table) {
            $table->id();
            $table->string('usuario');
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('modulo');
            $table->string('accion');
            $table->timestamp('fecha')->index();
        });
        DB::table('actividad')->insertUsing(['usuario', 'usuario_id', 'modulo', 'accion', 'fecha'],
            DB::table('document_events as e')->leftJoin('users as u', 'u.id', '=', 'e.user_id')
                ->selectRaw("COALESCE(u.name, 'Usuario eliminado'), e.user_id, e.document_type, e.action, e.created_at"));
    }

    public function down(): void
    {
        Schema::dropIfExists('actividad');
        Schema::dropIfExists('acceso_modulos');
    }
};
