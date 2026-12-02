<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RegistrarActividad
{
    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->user();
        $response = $next($request);
        $actor ??= $request->user();
        if (! $actor || $request->isMethodSafe() || $response->getStatusCode() >= 400
            || array_intersect(['error', 'errors'], $request->session()->get('_flash.new', []))) {
            return $response;
        }
        $ruta = $request->route()?->getName();
        $partes = explode('.', $ruta ?? '');
        $accion = array_pop($partes);
        $modulo = array_pop($partes) ?? 'sesión';
        DB::table('actividad')->insert([
            'usuario_id' => $actor->id, 'usuario' => $actor->name,
            'modulo' => $modulo,
            'accion' => match ($accion) {
                'store' => 'Creación', 'update' => 'Edición', 'destroy' => 'Eliminación',
                'login' => 'Inicio de sesión', 'logout' => 'Cierre de sesión', 'suspend' => 'Suspensión', 'activate' => 'Reactivación',
                default => $accion ?: 'Acceso',
            },
            'fecha' => now(),
        ]);

        return $response;
    }
}
