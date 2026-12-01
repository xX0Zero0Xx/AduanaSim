<?php

namespace App\Http\Controllers;

use App\Models\AiDocument;
use App\Models\DocumentEvent;
use App\Models\Pedimento;
use App\Models\User;
use App\Services\GeminiDocumentValidator;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\View\View;
use Throwable;

class AiDocumentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pedimento_id' => ['required', 'integer', 'exists:pedimentos,id'],
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:15360'],
        ]);
        $pedimento = Pedimento::where('user_id', $request->user()->id)
            ->where('estatus', 'enviado')
            ->findOrFail($data['pedimento_id']);
        $file = $request->file('archivo');
        $path = $file->store('ai-documents', 'local');

        AiDocument::create([
            'pedimento_id' => $pedimento->id,
            'user_id' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
        ]);

        ActivityLogger::record('uploaded', 'Validador IA', 'Adjuntó un archivo para el pedimento '.$pedimento->folio.'.', [
            'pedimento_id' => $pedimento->id,
        ]);

        return redirect()->route('dashboard', ['tab' => 'modulo-ia'])
            ->with('status', 'Archivo enviado. El agente podrá analizarlo con IA desde el historial del capturista.');
    }

    public function analyze(Request $request, AiDocument $aiDocument, GeminiDocumentValidator $validator): RedirectResponse
    {
        $actor = $request->user();
        $pedimento = $aiDocument->pedimento()->with('partidas')->firstOrFail();
        abort_unless($actor->isAdmin() || ($actor->isAgente() && $pedimento->agente_id === $actor->id), 403);
        abort_unless($pedimento->estatus === 'enviado', 422, 'Solo se pueden validar pedimentos enviados.');

        try {
            $analysis = $validator->analyze(
                Storage::disk('local')->path($aiDocument->path),
                $aiDocument->mime_type,
                $pedimento->only([
                    'folio', 'tipo', 'tipo_operacion', 'aduana_clave', 'clave_pedimento', 'regimen_clave',
                    'patente', 'nombre_operador', 'rfc_operador', 'moneda_clave', 'valor_comercial',
                    'valor_aduana', 'valor_dolares', 'pais_origen_clave', 'pais_destino_clave',
                ]) + ['partidas' => $pedimento->partidas->map->only(['secuencia', 'fraccion', 'nico', 'descripcion', 'cantidad', 'unidad', 'valor_comercial'])->all()],
            );
        } catch (Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $aiDocument->update([
            'analysis' => $analysis,
            'analyzed_by' => $actor->id,
            'analyzed_at' => now(),
        ]);
        $aprobado = str_starts_with(ltrim($analysis), 'RESULTADO: APROBADO');
        $nuevoEstatus = $aprobado ? 'validado' : 'devuelto';
        $pedimento->update([
            'estatus' => $nuevoEstatus,
            'validado_at' => $aprobado ? now() : null,
            'revisado_por' => $actor->id,
            'observaciones_revision' => $analysis,
        ]);
        DocumentEvent::create([
            'document_type' => 'pedimento',
            'document_id' => $pedimento->id,
            'user_id' => $actor->id,
            'action' => $aprobado ? 'ai_approved' : 'ai_returned',
            'from_status' => 'enviado',
            'to_status' => $nuevoEstatus,
            'observations' => 'Archivo '.$aiDocument->original_name.' analizado con IA: '.($aprobado ? 'aprobado' : 'requiere correcciones').'.',
        ]);
        ActivityLogger::record('analyzed', 'Validador IA', 'Analizó un archivo del pedimento '.$pedimento->folio.' con IA.', [
            'pedimento_id' => $pedimento->id,
            'ai_document_id' => $aiDocument->id,
        ]);

        return back()->with('status', 'Análisis completado: el pedimento quedó '.($aprobado ? 'validado' : 'devuelto para correcciones').'.');
    }

    public function history(Request $request, User $usuario): View
    {
        $actor = $request->user();
        abort_unless($usuario->isCapturista(), 404);
        abort_unless($actor->isAdmin() || $usuario->agente_id === $actor->id, 403);

        $usuario->load('departamento');
        $pedimentos = Pedimento::where('user_id', $usuario->id)
            ->with(['partidas', 'aiDocuments.analista'])
            ->latest()
            ->get();

        return view('agente.usuarios.show', compact('usuario', 'pedimentos'));
    }

    public function file(Request $request, AiDocument $aiDocument): Response
    {
        $actor = $request->user();
        $pedimento = $aiDocument->pedimento;
        abort_unless($actor->id === $aiDocument->user_id || $actor->isAdmin() || ($actor->isAgente() && $pedimento?->agente_id === $actor->id), 403);
        abort_unless(Storage::disk('local')->exists($aiDocument->path), 404);

        return response()->file(Storage::disk('local')->path($aiDocument->path), [
            'Content-Type' => $aiDocument->mime_type,
            'Content-Disposition' => 'inline; filename="'.str_replace('"', '', $aiDocument->original_name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
