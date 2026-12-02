<?php

namespace App\Http\Middleware;

use App\Models\ModuleSetting;
use App\Models\Pedimento;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();
        abort_unless(in_array($module, ['cove', 'doda'], true), 404);

        if ($user?->isCapturista()
            && ! ModuleSetting::enabled($module)
            && ! Pedimento::where('user_id', $user->id)->where('estatus', 'validado')->exists()) {
            abort(403, 'Este módulo está desactivado hasta completar y validar un pedimento.');
        }

        return $next($request);
    }
}
