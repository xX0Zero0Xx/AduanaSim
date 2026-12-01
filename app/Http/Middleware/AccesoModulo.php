<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AccesoModulo
{
    public function handle(Request $request, Closure $next, string $modulo): Response
    {
        $user = $request->user();
        abort_if($user->isCapturista()
            && ! DB::table('acceso_modulos')->where('modulo', $modulo)->value('activo')
            && ! $user->pedimentos()->where('estatus', 'validado')->exists(), 403,
            'Este módulo requiere un pedimento validado mientras el acceso anticipado está desactivado.');

        return $next($request);
    }
}
