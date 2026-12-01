<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ModuleSetting;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function update(Request $request, string $module): RedirectResponse
    {
        abort_unless(in_array($module, ['cove', 'doda'], true), 404);
        $enabled = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];

        ModuleSetting::updateOrCreate(
            ['module' => $module],
            ['enabled' => (bool) $enabled, 'updated_by' => $request->user()->id],
        );

        ActivityLogger::record(
            'module_updated',
            'Módulos',
            'Cambió el acceso al módulo '.strtoupper($module).' a '.((bool) $enabled ? 'activo' : 'inactivo').'.',
            ['module' => $module, 'enabled' => (bool) $enabled],
        );

        return redirect()->route('dashboard', ['tab' => 'modulos'])
            ->with('status', 'Disponibilidad del módulo actualizada.');
    }
}
