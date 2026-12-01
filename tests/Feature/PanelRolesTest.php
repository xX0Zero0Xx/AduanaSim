<?php

namespace Tests\Feature;

use App\Http\Controllers\PanelAdminController;
use App\Models\Departamento;
use App\Models\Pedimento;
use App\Models\User;
use Database\Seeders\CatalogosCompletosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PanelRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_tracks_session_and_pedimento_changes_with_actor_and_time(): void
    {
        $user = User::factory()->create(['rol' => 'capturista']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->post(route('capturista.pedimentos.store'), ['accion' => 'borrador'])->assertRedirect();
        $doc = $user->pedimentos()->firstOrFail();
        $this->put(route('capturista.pedimentos.update', $doc), ['nombre_operador' => 'Operador de prueba'])->assertRedirect();
        $this->post('/logout')->assertRedirect();
        foreach (['Inicio de sesión', 'Creación', 'Edición', 'Cierre de sesión'] as $accion) {
            $this->assertDatabaseHas('actividad', ['usuario_id' => $user->id, 'usuario' => $user->name, 'accion' => $accion]);
        }
    }

    public function test_admin_controls_early_access_and_serves_every_catalog_inline(): void
    {
        $admin = User::factory()->create(['rol' => 'admin', 'activo' => true]);
        $user = User::factory()->create(['rol' => 'capturista', 'activo' => true]);
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        foreach (['cove', 'doda'] as $modulo) {
            $this->actingAs($admin)->put(route('admin.modulos.update', $modulo), ['activo' => 0])->assertRedirect();
            $this->actingAs($user)->get(route("capturista.{$modulo}s.create"))->assertForbidden();
        }
        Pedimento::create(['user_id' => $user->id, 'folio' => 'TEST-OK', 'estatus' => 'validado']);
        foreach (['cove', 'doda'] as $modulo) {
            $this->get(route("capturista.{$modulo}s.create"))->assertOk();
        }
        $this->seed(CatalogosCompletosSeeder::class);
        foreach (array_keys(PanelAdminController::CATALOGOS) as $catalogo) {
            $pdf = $this->actingAs($admin)->get(route('admin.catalogos.pdf', $catalogo));
            $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('inline', $pdf->headers->get('content-disposition'));
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        }
    }

    public function test_capturista_can_review_pdf_without_changing_its_status(): void
    {
        $user = User::factory()->create(['rol' => 'capturista', 'activo' => true]);
        $doc = Pedimento::create(['user_id' => $user->id, 'folio' => 'TEST-PDF', 'estatus' => 'borrador']);
        foreach (['simplificado', 'tradicional'] as $formato) {
            $pdf = $this->actingAs($user)->get(route('capturista.pedimentos.pdf', [$doc, $formato]));
            $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        }
        config(['services.gemini.key' => 'prueba']);
        Http::fake(['*' => Http::response(['candidates' => [[
            'finishReason' => 'STOP',
            'content' => ['parts' => [['text' => '{"valido":false,"observaciones":"Faltan partidas"}']]],
        ]]])]);
        $this->post(route('capturista.ia'), [
            'tipo' => 'pedimento', 'archivo' => UploadedFile::fake()->createWithContent('captura.pdf', $pdf->getContent()),
        ])->assertSessionHas('dictamen.observaciones', 'Faltan partidas');
        Http::assertSentCount(1);
        $this->assertEquals('borrador', $doc->fresh()->estatus);
    }

    public function test_agent_cannot_delete_another_department_and_ia_failure_keeps_queue(): void
    {
        $agent = User::factory()->create(['rol' => 'agente', 'activo' => true]);
        $other = User::factory()->create(['rol' => 'agente', 'activo' => true]);
        $dept = Departamento::create(['clave' => 'A', 'nombre' => 'Grupo A', 'agente_id' => $agent->id, 'created_by' => $agent->id]);
        $user = User::factory()->create(['rol' => 'capturista', 'agente_id' => $agent->id, 'departamento_id' => $dept->id]);
        $doc = Pedimento::create(['user_id' => $user->id, 'agente_id' => $agent->id, 'folio' => 'TEST-IA', 'estatus' => 'enviado']);
        $this->actingAs($other)->delete(route('agente.departamentos.destroy', $dept))->assertForbidden();
        $this->actingAs($agent)->get(route('agente.usuarios.historial', $user))->assertOk()->assertSee('TEST-IA');
        config(['services.gemini.key' => 'prueba']);
        Http::fake(['*' => Http::response([], 429)]);
        $this->post(route('agente.revisiones.validar', ['pedimento', $doc]))->assertSessionHasErrors('ia');
        $this->assertEquals('enviado', $doc->fresh()->estatus);
        $this->delete(route('agente.departamentos.destroy', $dept))->assertRedirect();
        $this->assertModelMissing($dept);
        $this->assertModelMissing($user);
        $this->assertDatabaseHas('actividad', ['usuario_id' => $agent->id, 'modulo' => 'departamentos', 'accion' => 'Eliminación']);
    }
}
