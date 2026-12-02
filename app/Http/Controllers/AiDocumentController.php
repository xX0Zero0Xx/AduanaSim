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
use Illuminate\Support\Facades\DB;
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

        try {
            DB::transaction(function () use ($pedimento, $request, $file, $path) {
                $actual = Pedimento::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($pedimento->id);
                abort_unless($actual->estatus === 'enviado', 409, 'Este pedimento ya fue revisado.');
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
                DocumentEvent::create([
                    'document_type' => 'pedimento', 'document_id' => $actual->id, 'user_id' => $request->user()->id,
                    'action' => 'evidence_uploaded', 'from_status' => 'enviado', 'to_status' => 'enviado',
                ]);
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return redirect()->route('dashboard', ['tab' => 'modulo-ia'])
            ->with('status', 'Archivo enviado. El agente podrá analizarlo con IA desde el historial del capturista.');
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
