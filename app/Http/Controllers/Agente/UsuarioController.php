<?php

namespace App\Http\Controllers\Agente;

use App\Http\Controllers\Controller;
use App\Models\Departamento;
use App\Models\AiDocument;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Support\ActivityLogger;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public const DEFAULT_PASSWORD = 'AduanaSim@UPTex2026';

    public function index(Request $request): View
    {
        $departamentoId = $request->get('departamento_id');
        $actor = Auth::user();
        $departamentos = Departamento::where('activo', true)
            ->when(! $actor->isAdmin(), fn ($q) => $q->where('agente_id', $actor->id))
            ->orderBy('clave')
            ->get();

        $capturistas = User::query()
            ->where('rol', 'capturista')
            ->when(! $actor->isAdmin(), fn ($q) => $q->where('agente_id', $actor->id))
            ->with('departamento')
            ->withCount(['pedimentos as pedimentos_por_validar' => fn ($q) => $q->where('estatus', 'enviado')])
            ->when($departamentoId, fn ($q) => $q->where('departamento_id', $departamentoId))
            ->orderBy('name')
            ->get();

        return view('agente.usuarios.index', [
            'departamentos' => $departamentos,
            'capturistas' => $capturistas,
            'departamentoId' => $departamentoId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'primer_nombre' => ['required', 'string', 'max:60'],
            'segundo_nombre' => ['nullable', 'string', 'max:60'],
            'apellido_paterno' => ['required', 'string', 'max:60'],
            'apellido_materno' => ['required', 'string', 'max:60'],
            'departamento_id' => ['required', 'exists:departamentos,id'],
        ], [
            'primer_nombre.required' => 'El primer nombre es obligatorio.',
            'apellido_paterno.required' => 'El apellido paterno es obligatorio.',
            'apellido_materno.required' => 'El apellido materno es obligatorio.',
            'departamento_id.required' => 'Debes asociar el capturista a un departamento.',
        ]);
        $departamento = Departamento::findOrFail($data['departamento_id']);
        $actor = Auth::user();
        abort_unless($actor->isAdmin() || $departamento->agente_id === $actor->id, 403);

        $partesNombre = array_filter([
            trim($data['primer_nombre']),
            trim($data['segundo_nombre'] ?? ''),
            trim($data['apellido_paterno']),
            trim($data['apellido_materno']),
        ]);
        $nombreCompleto = implode(' ', $partesNombre);

        $email = $this->generarEmailUnico(
            $data['primer_nombre'],
            $data['apellido_paterno']
        );

        $capturista = User::create([
            'name' => $nombreCompleto,
            'email' => $email,
            'password' => Hash::make(self::DEFAULT_PASSWORD),
            'rol' => 'capturista',
            'activo' => true,
            'departamento_id' => $data['departamento_id'],
            'agente_id' => $departamento->agente_id,
            'email_verified_at' => now(),
        ]);
        ActivityLogger::record('created', 'Capturistas', 'Creó al capturista «'.$nombreCompleto.'».', ['target_user_id' => $capturista->id]);

        return back()->with(
            'status',
            "Capturista «{$nombreCompleto}» creado. Correo: {$email} · Contraseña inicial: ".self::DEFAULT_PASSWORD
        );
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        abort_unless($usuario->rol === 'capturista', 403);
        $actor = Auth::user();
        abort_unless($actor->isAdmin() || $usuario->agente_id === $actor->id, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'departamento_id' => ['required', 'exists:departamentos,id'],
            'activo' => ['nullable', 'boolean'],
        ]);
        $departamento = Departamento::findOrFail($data['departamento_id']);
        abort_unless($actor->isAdmin() || $departamento->agente_id === $actor->id, 403);

        $usuario->name = $data['name'];
        $usuario->departamento_id = $data['departamento_id'];
        $usuario->agente_id = $departamento->agente_id;
        $usuario->activo = $request->boolean('activo', $usuario->activo);
        $usuario->save();
        ActivityLogger::record('updated', 'Capturistas', 'Editó al capturista «'.$usuario->name.'».', ['target_user_id' => $usuario->id]);

        return back()->with('status', 'Usuario actualizado.');
    }

    public function destroy(User $usuario): RedirectResponse
    {
        abort_unless($usuario->rol === 'capturista', 403);
        $actor = Auth::user();
        abort_unless($actor->isAdmin() || $usuario->agente_id === $actor->id, 403);
        $name = $usuario->name;
        ActivityLogger::record('deleted', 'Capturistas', 'Eliminó al capturista «'.$name.'» y sus documentos asociados.', ['target_user_id' => $usuario->id]);
        AiDocument::where('user_id', $usuario->id)->pluck('path')->each(fn ($path) => Storage::disk('local')->delete($path));
        $usuario->delete();

        return redirect()->route('agente.usuarios.index')->with('status', "Capturista {$name} y sus documentos eliminados.");
    }

    private function generarEmailUnico(string $nombre, string $apellido): string
    {
        $n = Str::of($nombre)->ascii()->lower()->replaceMatches('/[^a-z0-9]/', '')->toString();
        $a = Str::of($apellido)->ascii()->lower()->replaceMatches('/[^a-z0-9]/', '')->toString();

        if ($n === '') {
            $n = 'capturista';
        }
        if ($a === '') {
            $a = 'user';
        }

        $base = "{$n}.{$a}";
        $email = "{$base}@aduanasim.com";
        $i = 1;

        while (User::where('email', $email)->exists()) {
            $email = "{$base}{$i}@aduanasim.com";
            $i++;
        }

        return $email;
    }
}
