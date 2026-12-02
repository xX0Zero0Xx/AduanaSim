<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiDocumentValidator
{
    public function analyze(string $path, string $mimeType, array $pedimento): string
    {
        $apiKey = (string) config('services.gemini.key');
        if ($apiKey === '') {
            throw new RuntimeException('Falta configurar GEMINI_API_KEY en el archivo .env.');
        }

        $bytes = file_get_contents($path);
        if ($bytes === false) {
            throw new RuntimeException('No se pudo leer el archivo privado para analizarlo.');
        }

        $prompt = 'Analiza el archivo adjunto como ejercicio académico de pedimento aduanal y compáralo con estos datos capturados: '
            .json_encode($pedimento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            .'. Responde en español con: conclusión, inconsistencias verificables, campos faltantes y sugerencias. '
            .'No inventes requisitos legales ni afirmes validez oficial. Señala incertidumbre y cita la página o campo cuando sea posible. '
            .'Empieza la respuesta exactamente con una de estas líneas: RESULTADO: APROBADO o RESULTADO: REQUIERE_CORRECCION. Usa APROBADO solo si no detectas inconsistencias importantes ni campos esenciales faltantes.';

        $model = rawurlencode((string) config('services.gemini.model', 'gemini-2.5-flash'));
        $response = Http::timeout(90)
            ->acceptJson()
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=".rawurlencode($apiKey), [
                'contents' => [[
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => ['mime_type' => $mimeType, 'data' => base64_encode($bytes)]],
                    ],
                ]],
                'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 1800],
            ]);

        if (! $response->successful()) {
            $message = $response->json('error.message') ?: 'El servicio de IA no respondió correctamente.';
            throw new RuntimeException('No se pudo analizar el documento: '.$message);
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('La IA devolvió una respuesta vacía. Intenta de nuevo.');
        }

        return trim($text);
    }
}
