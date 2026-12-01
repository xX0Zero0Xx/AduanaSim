<?php

namespace App\Http\Controllers\Agente;

use App\Http\Controllers\Controller;
use App\Models\Departamento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

        Departamento::create([
            'clave' => strtoupper(trim($data['clave'])),
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'] ?? null,
            'activo' => true,
            'created_by' => Auth::id(),
            'agente_id' => Auth::user()->isAdmin() ? null : Auth::id(),
        ]);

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

        return back()->with('status', 'Departamento actualizado.');
    }

    public function destroy(Departamento $departamento): RedirectResponse
    {
        DB::transaction(function () use ($departamento) {
            $departamento = Departamento::lockForUpdate()->findOrFail($departamento->id);
            $actor = Auth::user();
            abort_unless($actor->isAdmin() || $departamento->agente_id === $actor->id, 403);
            $departamento->capturistas()
                ->when(! $actor->isAdmin(), fn ($query) => $query->where('agente_id', $actor->id))
                ->delete();
            $departamento->delete();
        });

        return redirect()->route('agente.usuarios.index')->with('status', 'Departamento y capturistas eliminados.');
    }
}
