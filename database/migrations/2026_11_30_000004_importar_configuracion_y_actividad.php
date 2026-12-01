<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('module_settings')->get() as $setting) {
            DB::table('acceso_modulos')->where('modulo', $setting->module)->update(['activo' => $setting->enabled]);
        }
        DB::table('actividad')->insertUsing(['usuario', 'usuario_id', 'modulo', 'accion', 'fecha'],
            DB::table('activity_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')
                ->selectRaw("COALESCE(u.name, 'Usuario eliminado'), a.user_id, a.module, a.action, a.created_at"));
    }

    public function down(): void
    {
        // El historial importado se conserva.
    }
};
