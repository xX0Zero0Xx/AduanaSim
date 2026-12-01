<?php

namespace Tests\Feature\Agente;

use App\Models\Cove;
use App\Models\Doda;
use App\Models\Pedimento;
use App\Models\User;
use App\Services\AnalisisDocumentoIa;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use JsonException;
use OpenAI\Exceptions\UnserializableResponse;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat;
use OpenAI\Responses\Chat\CreateResponse;
use Tests\TestCase;

class AnalisisControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_receives_ai_findings_for_a_pedimento_without_changing_its_status(): void
    {
        $agent = $this->createAgent();
        $documento = $this->createDocument('pedimento', $agent);
        config(['openai.api_key' => 'fake-test-key', 'services.openai.model' => 'gemini-2.5-flash']);
        $fake = OpenAI::fake([$this->fakeResponse('revisar')]);

        $response = $this->actingAs($agent)->post(route('agente.documentos.analisis-ia'), [
            'documento' => 'pedimento:'.$documento->id,
        ]);

        $response->assertRedirect()
            ->assertSessionHas('ia_resultado.analisis.conclusion', 'revisar')
            ->assertSessionHas('ia_resultado.tipo', 'Pedimento');
        $this->assertDatabaseHas('pedimentos', ['id' => $documento->id, 'estatus' => 'enviado']);
        $this->assertDatabaseCount('document_events', 0);
        $fake->assertSent(Chat::class, fn (string $method, array $arguments): bool => $method === 'create' && $arguments['model'] === 'gemini-2.5-flash'
        );
    }

    public function test_agent_receives_ai_findings_for_a_cove(): void
    {
        $agent = $this->createAgent();
        $documento = $this->createDocument('cove', $agent);
        config(['openai.api_key' => 'fake-test-key', 'services.openai.model' => 'gemini-2.5-flash']);
        $fake = OpenAI::fake([$this->fakeResponse('no_concluyente')]);

        $this->actingAs($agent)->post(route('agente.documentos.analisis-ia'), [
            'documento' => 'cove:'.$documento->id,
        ])->assertRedirect()->assertSessionHas('ia_resultado.analisis.conclusion', 'no_concluyente');

        $this->assertDatabaseHas('coves', ['id' => $documento->id, 'estatus' => 'enviado']);
        $fake->assertSent(Chat::class);
    }

    public function test_agent_receives_ai_findings_for_a_doda(): void
    {
        $agent = $this->createAgent();
        $documento = $this->createDocument('doda', $agent);
        config(['openai.api_key' => 'fake-test-key', 'services.openai.model' => 'gemini-2.5-flash']);
        $fake = OpenAI::fake([$this->fakeResponse('sin_hallazgos')]);

        $this->actingAs($agent)->post(route('agente.documentos.analisis-ia'), [
            'documento' => 'doda:'.$documento->id,
        ])->assertRedirect()->assertSessionHas('ia_resultado.analisis.conclusion', 'sin_hallazgos');

        $this->assertDatabaseHas('dodas', ['id' => $documento->id, 'estatus' => 'enviado']);
        $fake->assertSent(Chat::class);
    }

    public function test_agent_cannot_analyze_a_document_from_another_agent(): void
    {
        $agent = $this->createAgent();
        $otherAgent = $this->createAgent();
        $documento = $this->createDocument('pedimento', $otherAgent);
        $fake = OpenAI::fake();

        $this->actingAs($agent)->post(route('agente.documentos.analisis-ia'), [
            'documento' => 'pedimento:'.$documento->id,
        ])->assertNotFound();

        $fake->assertNothingSent();
    }

    public function test_capturista_cannot_request_an_ai_analysis(): void
    {
        $capturista = User::factory()->create([
            'rol' => 'capturista',
            'activo' => true,
            'email_verified_at' => now(),
        ]);
        $fake = OpenAI::fake();

        $this->actingAs($capturista)->post(route('agente.documentos.analisis-ia'), [
            'documento' => 'pedimento:1',
        ])->assertForbidden();

        $fake->assertNothingSent();
    }

    public function test_missing_gemini_credentials_are_reported_without_calling_the_provider(): void
    {
        $agent = $this->createAgent();
        $documento = $this->createDocument('pedimento', $agent);
        config(['openai.api_key' => null]);
        $fake = OpenAI::fake();

        $this->actingAs($agent)->from(route('dashboard', ['tab' => 'modulo-ia']))
            ->post(route('agente.documentos.analisis-ia'), [
                'documento' => 'pedimento:'.$documento->id,
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'modulo-ia']))
            ->assertSessionHasErrors('gemini');

        $fake->assertNothingSent();
    }

    public function test_gemini_base_uri_is_normalized_for_sdk_path_concatenation(): void
    {
        $this->assertSame(
            'https://generativelanguage.googleapis.com/v1beta/openai',
            config('openai.base_uri'),
        );
    }

    public function test_unserializable_gemini_response_is_reported_without_showing_an_internal_server_error(): void
    {
        $agent = $this->createAgent();
        $documento = $this->createDocument('pedimento', $agent);
        $exception = new UnserializableResponse(
            new JsonException('Syntax error'),
            new PsrResponse(502, ['Content-Type' => 'text/html'], '<html>upstream error</html>'),
        );

        $this->mock(AnalisisDocumentoIa::class)
            ->expects('analizar')
            ->once()
            ->andThrow($exception);

        $this->actingAs($agent)
            ->from(route('dashboard', ['tab' => 'modulo-ia']))
            ->post(route('agente.documentos.analisis-ia'), [
                'documento' => 'pedimento:'.$documento->id,
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'modulo-ia']))
            ->assertSessionHas('ia_error', 'Gemini devolvió una respuesta con formato inesperado. Verifica GEMINI_BASE_URL y vuelve a intentarlo.');

        $this->assertDatabaseHas('pedimentos', ['id' => $documento->id, 'estatus' => 'enviado']);
    }

    public function test_invalid_ai_response_is_reported_without_approving_the_document(): void
    {
        $agent = $this->createAgent();
        $documento = $this->createDocument('pedimento', $agent);
        config(['openai.api_key' => 'fake-test-key']);
        $fake = OpenAI::fake([
            CreateResponse::fake([
                'choices' => [[
                    'index' => 0,
                    'message' => ['role' => 'assistant', 'content' => 'not-json'],
                    'finish_reason' => 'stop',
                ]],
            ]),
        ]);

        $this->actingAs($agent)->post(route('agente.documentos.analisis-ia'), [
            'documento' => 'pedimento:'.$documento->id,
        ])->assertRedirect()->assertSessionHas('ia_error');

        $this->assertDatabaseHas('pedimentos', ['id' => $documento->id, 'estatus' => 'enviado']);
        $this->assertDatabaseCount('document_events', 0);
        $fake->assertSent(Chat::class);
    }

    public function test_analysis_rejects_invalid_document_identifiers_before_calling_openai(): void
    {
        $agent = $this->createAgent();
        $fake = OpenAI::fake();

        $this->actingAs($agent)->post(route('agente.documentos.analisis-ia'), [
            'documento' => 'usuarios:1',
        ])->assertRedirect(route('dashboard', ['tab' => 'modulo-ia']))
            ->assertSessionHasErrors('documento');

        $fake->assertNothingSent();
    }

    private function createAgent(): User
    {
        return User::factory()->create([
            'rol' => 'agente',
            'activo' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function createDocument(string $tipo, User $agent): Pedimento|Cove|Doda
    {
        return match ($tipo) {
            'pedimento' => Pedimento::create([
                'user_id' => $agent->id,
                'agente_id' => $agent->id,
                'folio' => 'PT-ANALISIS-001',
                'estatus' => 'enviado',
            ]),
            'cove' => Cove::create([
                'user_id' => $agent->id,
                'agente_id' => $agent->id,
                'folio' => 'CV-ANALISIS-001',
                'estatus' => 'enviado',
            ]),
            'doda' => Doda::create([
                'user_id' => $agent->id,
                'agente_id' => $agent->id,
                'folio' => 'DO-ANALISIS-001',
                'estatus' => 'enviado',
            ]),
        };
    }

    private function fakeResponse(string $conclusion): CreateResponse
    {
        return CreateResponse::fake([
            'choices' => [[
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => json_encode([
                        'conclusion' => $conclusion,
                        'resumen' => 'Se recomienda revisar los datos capturados.',
                        'hallazgos' => [[
                            'campo' => 'partidas',
                            'tipo' => 'omision',
                            'severidad' => 'media',
                            'detalle' => 'Hay información que requiere revisión.',
                            'sugerencia' => 'Verifica los datos con el documento de soporte.',
                        ]],
                    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ],
                'finish_reason' => 'stop',
            ]],
        ]);
    }
}
