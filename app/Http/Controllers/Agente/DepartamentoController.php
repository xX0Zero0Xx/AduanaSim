<?php

namespace App\Http\Controllers\Agente;

use App\Http\Controllers\Controller;
use App\Models\Departamento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\ActivityLogger;

class DepartamentoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'clave' => ['required', 'string', 'max:40', 'unique:departamentos,clave', 'regex:/^[A-Za-z0-9\-]+$/'],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'clave.regex' => 'La clave solo puede contener letras, números y guiones.',
            'clave.unique' => 'Ya existe un departamento con esa clave.',
        ]);

        $departamento = Departamento::create([
            'clave' => strtoupper(trim($data['clave'])),
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'] ?? null,
            'activo' => true,
            'created_by' => Auth::id(),
            'agente_id' => Auth::user()->isAdmin() ? null : Auth::id(),
        ]);
        ActivityLogger::record('created', 'Departamentos', 'Creó el departamento «'.$departamento->clave.'».', ['department_id' => $departamento->id]);

        return back()->with('status', "Departamento {$data['clave']} creado.");
    }

    public function update(Request $request, Departamento $departamento): RedirectResponse
    {
        $actor = Auth::user();
        abort_unless($actor->isAdmin() || $departamento->agente_id === $actor->id, 403);
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $departamento->update([
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'] ?? null,
            'activo' => $request->boolean('activo', $departamento->activo),
        ]);
        ActivityLogger::record('updated', 'Departamentos', 'Editó el departamento «'.$departamento->clave.'».', ['department_id' => $departamento->id]);

        return back()->with('status', 'Departamento actualizado.');
    }

    public function destroy(Departamento $departamento): RedirectResponse
    {
        $actor = Auth::user();
        abort_unless($actor->isAdmin() || $departamento->agente_id === $actor->id, 403);
        $clave = $departamento->clave;
        $capturistas = $departamento->capturistas()->count();
        ActivityLogger::record('deleted', 'Departamentos', 'Eliminó el departamento «'.$clave.'»; '.$capturistas.' capturista(s) quedaron sin departamento.', ['department_id' => $departamento->id]);
        $departamento->delete();

        return redirect()->route('agente.usuarios.index')->with('status', "Departamento {$clave} eliminado. Las cuentas de capturista y sus pedimentos se conservaron.");
    }
}
