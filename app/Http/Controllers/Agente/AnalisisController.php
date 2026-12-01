<?php

namespace App\Http\Controllers\Agente;

use App\Http\Controllers\Controller;
use App\Models\Cove;
use App\Models\Doda;
use App\Models\Pedimento;
use App\Models\User;
use App\Services\AnalisisDocumentoIa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use JsonException;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Exceptions\RateLimitException;
use OpenAI\Exceptions\TransporterException;
use OpenAI\Exceptions\UnserializableResponse;
use UnexpectedValueException;

class AnalisisController extends Controller
{
    public function store(Request $request, AnalisisDocumentoIa $analisisDocumentoIa): RedirectResponse
    {
        $validator = Validator::make($request->only('documento'), [
            'documento' => ['required', 'string', 'regex:/^(pedimento|cove|doda):[1-9][0-9]*$/'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('dashboard', ['tab' => 'modulo-ia'])
                ->withInput()
                ->withErrors($validator);
        }

        $data = $validator->validated();
        [$tipo, $id] = explode(':', $data['documento'], 2);
        $documento = $this->obtenerDocumento($request->user(), $tipo, (int) $id);

        if ($documento->estatus !== 'enviado') {
            return redirect()->route('dashboard', ['tab' => 'modulo-ia'])->withInput()->withErrors([
                'documento' => 'Solo se pueden analizar documentos enviados a revisión.',
            ]);
        }

        if (blank(config('openai.api_key'))) {
            return redirect()->route('dashboard', ['tab' => 'modulo-ia'])->withInput()->withErrors([
                'gemini' => 'Configura GEMINI_API_KEY en el entorno del servidor para habilitar el análisis.',
            ]);
        }

        try {
            $resultado = $analisisDocumentoIa->analizar($documento);
        } catch (ErrorException|RateLimitException $exception) {
            Log::warning('Gemini rechazó el análisis de un documento.', [
                'tipo_documento' => $tipo,
                'status' => $exception->response->getStatusCode(),
            ]);

            return redirect()->route('dashboard', ['tab' => 'modulo-ia'])
                ->withInput()
                ->with('ia_error', 'Gemini no pudo completar el análisis. Verifica la disponibilidad y el acceso de la API e inténtalo de nuevo.');
        } catch (TransporterException $exception) {
            Log::warning('No fue posible conectar con Gemini para analizar un documento.', [
                'tipo_documento' => $tipo,
            ]);

            return redirect()->route('dashboard', ['tab' => 'modulo-ia'])
                ->withInput()
                ->with('ia_error', 'No se pudo conectar con Gemini. Inténtalo de nuevo más tarde.');
        } catch (UnserializableResponse $exception) {
            Log::warning('Gemini devolvió una respuesta que no pudo interpretarse.', [
                'tipo_documento' => $tipo,
                'status' => $exception->response->getStatusCode(),
                'content_type' => $exception->response->getHeaderLine('Content-Type'),
            ]);

            return redirect()->route('dashboard', ['tab' => 'modulo-ia'])
                ->withInput()
                ->with('ia_error', 'Gemini devolvió una respuesta con formato inesperado. Verifica GEMINI_BASE_URL y vuelve a intentarlo.');
        } catch (JsonException|UnexpectedValueException $exception) {
            Log::warning('Gemini devolvió un resultado inválido para el análisis documental.', [
                'tipo_documento' => $tipo,
            ]);

            return redirect()->route('dashboard', ['tab' => 'modulo-ia'])
                ->withInput()
                ->with('ia_error', 'La respuesta de Gemini no pudo validarse. El documento no fue aprobado ni modificado.');
        }

        return redirect()->route('dashboard', ['tab' => 'modulo-ia'])->with('ia_resultado', [
            'tipo' => ucfirst($tipo),
            'folio' => $documento->folio,
            'analisis' => $resultado,
        ]);
    }

    private function obtenerDocumento(User $user, string $tipo, int $id): Pedimento|Cove|Doda
    {
        // El scope de cada modelo impide que un agente analice documentos asignados a otra organización.
        return match ($tipo) {
            'pedimento' => Pedimento::visiblesPara($user)->with('partidas')->findOrFail($id),
            'cove' => Cove::visiblesPara($user)->with(['facturas', 'mercancias', 'pedimento'])->findOrFail($id),
            'doda' => Doda::visiblesPara($user)->with('pedimentos')->findOrFail($id),
        };
    }
}
