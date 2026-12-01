<?php

namespace Tests\Feature;

use App\Models\Cove;
use App\Models\Departamento;
use App\Models\Doda;
use App\Models\Pedimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentHierarchyTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $rol, ?Departamento $departamento = null): User
    {
        return User::factory()->create([
            'rol' => $rol,
            'activo' => true,
            'email_verified_at' => now(),
            'departamento_id' => $departamento?->id,
        ]);
    }

    public function test_agents_are_isolated_and_cannot_open_another_agents_document(): void
    {
        $agentOne = $this->createUser('agente');
        $agentTwo = $this->createUser('agente');
        $departmentOne = Departamento::create([
            'clave' => 'ONE',
            'nombre' => 'Departamento uno',
            'activo' => true,
            'created_by' => $agentOne->id,
            'agente_id' => $agentOne->id,
        ]);
        $departmentTwo = Departamento::create([
            'clave' => 'TWO',
            'nombre' => 'Departamento dos',
            'activo' => true,
            'created_by' => $agentTwo->id,
            'agente_id' => $agentTwo->id,
        ]);
        $capturistaTwo = $this->createUser('capturista', $departmentTwo);
        $capturistaTwo->update(['agente_id' => $agentTwo->id]);

        $document = Pedimento::create([
            'user_id' => $capturistaTwo->id,
            'agente_id' => $agentTwo->id,
            'departamento_id' => $departmentTwo->id,
            'folio' => 'PT-TEST-0001',
            'estatus' => 'borrador',
        ]);

        $this->actingAs($agentOne)
            ->get(route('agente.revisiones.show', ['pedimento', $document->id]))
            ->assertNotFound();
    }

    public function test_capturista_can_save_empty_drafts_for_all_document_types(): void
    {
        $agent = $this->createUser('agente');
        $department = Departamento::create([
            'clave' => 'DRAFT',
            'nombre' => 'Borradores',
            'activo' => true,
            'created_by' => $agent->id,
            'agente_id' => $agent->id,
        ]);
        $capturista = $this->createUser('capturista', $department);
        $capturista->update(['agente_id' => $agent->id]);

        $this->actingAs($capturista)->post(route('capturista.pedimentos.store'), [
            'accion' => 'borrador',
            'tipo' => '',
            'tipo_operacion' => '',
            'valor_comercial' => '',
            'valor_aduana' => '',
            'valor_dolares' => '',
            'precio_pagado' => '',
            'val_seguros' => '',
            'seguros' => '',
            'fletes' => '',
            'embalajes' => '',
            'otros_incrementables' => '',
        ])->assertRedirect();
        $this->actingAs($capturista)->post(route('capturista.coves.store'), ['accion' => 'borrador'])->assertRedirect();
        $this->actingAs($capturista)->post(route('capturista.dodas.store'), ['accion' => 'borrador'])->assertRedirect();

        $this->assertDatabaseCount('pedimentos', 1);
        $this->assertDatabaseCount('coves', 1);
        $this->assertDatabaseCount('dodas', 1);
        $this->assertDatabaseHas('pedimentos', ['estatus' => 'borrador', 'agente_id' => $agent->id]);
        $this->assertDatabaseHas('coves', ['estatus' => 'borrador', 'agente_id' => $agent->id]);
        $this->assertDatabaseHas('dodas', ['estatus' => 'borrador', 'agente_id' => $agent->id]);
        $this->assertDatabaseHas('pedimentos', [
            'estatus' => 'borrador',
            'tipo' => 'tradicional',
            'tipo_operacion' => 'importacion',
            'valor_dolares' => 0,
            'precio_pagado' => 0,
        ]);
    }

    public function test_submission_requires_document_fields(): void
    {
        $agent = $this->createUser('agente');
        $department = Departamento::create([
            'clave' => 'SEND',
            'nombre' => 'Envios',
            'activo' => true,
            'created_by' => $agent->id,
            'agente_id' => $agent->id,
        ]);
        $capturista = $this->createUser('capturista', $department);
        $capturista->update(['agente_id' => $agent->id]);

        $this->actingAs($capturista)->post(route('capturista.pedimentos.store'), ['accion' => 'validar'])->assertSessionHasErrors();
        $this->actingAs($capturista)->post(route('capturista.coves.store'), ['accion' => 'validar'])->assertSessionHasErrors();
        $this->actingAs($capturista)->post(route('capturista.dodas.store'), ['accion' => 'validar'])->assertSessionHasErrors();

        $this->assertDatabaseCount('pedimentos', 0);
        $this->assertDatabaseCount('coves', 0);
        $this->assertDatabaseCount('dodas', 0);
    }

    public function test_team_routes_are_not_available(): void
    {
        $agent = $this->createUser('agente');
        $this->actingAs($agent)->get('/agente/equipos')->assertNotFound();
        $this->actingAs($agent)->get('/capturista/equipo')->assertNotFound();
    }

    public function test_both_agents_cannot_access_each_others_departments_capturistas_and_documents(): void
    {
        $agentOne = $this->createUser('agente');
        $agentTwo = $this->createUser('agente');
        $departmentOne = Departamento::create([
            'clave' => 'MSC1',
            'nombre' => 'Departamento uno',
            'activo' => true,
            'created_by' => $agentOne->id,
            'agente_id' => $agentOne->id,
        ]);
        $departmentTwo = Departamento::create([
            'clave' => 'MSC2',
            'nombre' => 'Departamento dos',
            'activo' => true,
            'created_by' => $agentTwo->id,
            'agente_id' => $agentTwo->id,
        ]);
        $capturistaOne = $this->createUser('capturista', $departmentOne);
        $capturistaOne->update(['agente_id' => $agentOne->id]);
        $capturistaTwo = $this->createUser('capturista', $departmentTwo);
        $capturistaTwo->update(['agente_id' => $agentTwo->id]);

        foreach ([
            [$agentOne, $departmentTwo, $capturistaTwo, $agentTwo],
            [$agentTwo, $departmentOne, $capturistaOne, $agentOne],
        ] as [$actor, $foreignDepartment, $foreignCapturista, $foreignAgent]) {
            $this->actingAs($actor)
                ->get(route('agente.usuarios.index', ['departamento_id' => $foreignDepartment->id]))
                ->assertOk()
                ->assertDontSee($foreignCapturista->name);

            $this->actingAs($actor)
                ->put(route('agente.departamentos.update', $foreignDepartment), [
                    'nombre' => 'Manipulado',
                    'activo' => true,
                ])
                ->assertForbidden();

            $this->actingAs($actor)
                ->put(route('agente.usuarios.update', $foreignCapturista), [
                    'name' => 'Manipulado',
                    'departamento_id' => $foreignDepartment->id,
                    'activo' => true,
                ])
                ->assertForbidden();

            $pedimento = Pedimento::create([
                'user_id' => $foreignCapturista->id,
                'agente_id' => $foreignAgent->id,
                'departamento_id' => $foreignDepartment->id,
                'folio' => 'PT-FOREIGN-'.$foreignAgent->id,
                'estatus' => 'enviado',
                'enviado_at' => now(),
                'enviado_por' => $foreignCapturista->id,
            ]);

            $this->actingAs($actor)
                ->get(route('agente.revisiones.show', ['pedimento', $pedimento->id]))
                ->assertNotFound();
            $this->actingAs($actor)
                ->post(route('agente.revisiones.validar', ['pedimento', $pedimento->id]), [
                    'dictamen' => 'validado',
                ])
                ->assertNotFound();
            $this->actingAs($actor)
                ->post(route('agente.revisiones.devolver', ['pedimento', $pedimento->id]), [
                    'dictamen' => 'devuelto',
                    'observaciones_revision' => 'Observacion ajena',
                ])
                ->assertNotFound();
        }
    }

    public function test_agent_must_choose_valid_before_approving_a_document(): void
    {
        $agent = $this->createUser('agente');
        $capturista = $this->createUser('capturista');
        $pedimento = Pedimento::create([
            'user_id' => $capturista->id,
            'agente_id' => $agent->id,
            'folio' => 'PT-DICTAMEN-VALIDAR',
            'estatus' => 'enviado',
        ]);

        $this->actingAs($agent)
            ->get(route('agente.revisiones.show', ['pedimento', $pedimento->id]))
            ->assertOk()
            ->assertSeeText('Válido')
            ->assertSeeText('No válido')
            ->assertSeeText('Selecciona primero si el documento es válido o no válido.')
            ->assertSee('name="observaciones_revision"', false);

        $this->actingAs($agent)
            ->from(route('agente.revisiones.show', ['pedimento', $pedimento->id]))
            ->post(route('agente.revisiones.validar', ['pedimento', $pedimento->id]))
            ->assertRedirect(route('agente.revisiones.show', ['pedimento', $pedimento->id]))
            ->assertSessionHasErrors('dictamen');

        $this->assertDatabaseHas('pedimentos', ['id' => $pedimento->id, 'estatus' => 'enviado']);
        $this->assertDatabaseCount('document_events', 0);
    }

    public function test_agent_must_choose_no_valid_before_returning_a_document(): void
    {
        $agent = $this->createUser('agente');
        $capturista = $this->createUser('capturista');
        $pedimento = Pedimento::create([
            'user_id' => $capturista->id,
            'agente_id' => $agent->id,
            'folio' => 'PT-DICTAMEN-DEVOLVER',
            'estatus' => 'enviado',
        ]);

        $this->actingAs($agent)
            ->post(route('agente.revisiones.devolver', ['pedimento', $pedimento->id]), [
                'observaciones_revision' => 'Debe corregirse la captura',
            ])
            ->assertSessionHasErrors('dictamen');

        $this->assertDatabaseHas('pedimentos', ['id' => $pedimento->id, 'estatus' => 'enviado']);
        $this->assertDatabaseCount('document_events', 0);
    }

    public function test_admin_keeps_global_access_to_foreign_departments_capturistas_and_documents(): void
    {
        $admin = $this->createUser('admin');
        $agent = $this->createUser('agente');
        $department = Departamento::create([
            'clave' => 'GLOBAL',
            'nombre' => 'Departamento global',
            'activo' => true,
            'created_by' => $agent->id,
            'agente_id' => $agent->id,
        ]);
        $capturista = $this->createUser('capturista', $department);
        $capturista->update(['agente_id' => $agent->id]);
        $pedimento = Pedimento::create([
            'user_id' => $capturista->id,
            'agente_id' => $agent->id,
            'departamento_id' => $department->id,
            'folio' => 'PT-GLOBAL',
            'estatus' => 'enviado',
            'enviado_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('agente.usuarios.index', ['departamento_id' => $department->id]))
            ->assertOk()
            ->assertSee($capturista->name);
        $this->actingAs($admin)
            ->get(route('agente.revisiones.show', ['pedimento', $pedimento->id]))
            ->assertOk();
    }

    public function test_partial_drafts_can_be_recovered_edited_and_submitted_after_completion(): void
    {
        $agent = $this->createUser('agente');
        $department = Departamento::create([
            'clave' => 'FLOW',
            'nombre' => 'Flujo documental',
            'activo' => true,
            'created_by' => $agent->id,
            'agente_id' => $agent->id,
        ]);
        $capturista = $this->createUser('capturista', $department);
        $capturista->update(['agente_id' => $agent->id]);

        $this->actingAs($capturista)
            ->post(route('capturista.pedimentos.store'), [
                'accion' => 'borrador',
                'nombre_operador' => 'Operador parcial',
                'valor_dolares' => '',
            ])
            ->assertRedirect();
        $pedimento = Pedimento::firstOrFail();
        $this->assertSame('borrador', $pedimento->estatus);
        $this->actingAs($capturista)
            ->put(route('capturista.pedimentos.update', $pedimento), [
                'accion' => 'borrador',
                'nombre_operador' => 'Operador parcial editado',
                'tipo' => '',
                'tipo_operacion' => '',
                'valor_dolares' => '',
            ])
            ->assertRedirect();
        $pedimento->refresh();
        $this->assertSame('borrador', $pedimento->estatus);
        $this->assertSame('Operador parcial editado', $pedimento->nombre_operador);
        $this->assertDatabaseHas('pedimentos', [
            'id' => $pedimento->id,
            'tipo' => 'tradicional',
            'tipo_operacion' => 'importacion',
            'valor_dolares' => 0,
        ]);
        $this->actingAs($capturista)
            ->get(route('capturista.pedimentos.edit', $pedimento))
            ->assertOk();
        $this->actingAs($capturista)
            ->post(route('capturista.pedimentos.enviar', $pedimento))
            ->assertSessionHasErrors();

        $this->actingAs($capturista)
            ->put(route('capturista.pedimentos.update', $pedimento), [
                'accion' => 'validar',
                'tipo' => 'tradicional',
                'tipo_operacion' => 'importacion',
                'aduana_clena' => '160',
                'aduana_clave' => '160',
                'patente' => '1234',
                'rfc_operador' => 'XAXX010101000',
                'nombre_operador' => 'Operador completo',
                'medio_transporte_clave' => '7',
                'moneda_clave' => 'MXN',
                'partidas' => [[
                    'fraccion' => '0101.21.01',
                    'descripcion' => 'Mercancia',
                    'cantidad' => 1,
                    'valor_comercial' => 100,
                    'valor_aduana' => 100,
                ]],
            ])
            ->assertRedirect();

        $pedimento->refresh();
        $this->assertSame('enviado', $pedimento->estatus);
        $this->assertNotNull($pedimento->enviado_at);
        $this->assertSame($capturista->id, $pedimento->enviado_por);
        $this->assertDatabaseHas('document_events', [
            'document_type' => 'pedimento',
            'document_id' => $pedimento->id,
            'user_id' => $capturista->id,
            'action' => 'submitted',
            'to_status' => 'enviado',
        ]);

        $this->actingAs($agent)
            ->post(route('agente.revisiones.devolver', ['pedimento', $pedimento->id]), [
                'dictamen' => 'devuelto',
                'observaciones_revision' => 'Agregar documento soporte',
            ])
            ->assertRedirect();
        $pedimento->refresh();
        $this->assertSame('devuelto', $pedimento->estatus);
        $this->assertSame('Agregar documento soporte', $pedimento->observaciones_revision);

        $this->actingAs($capturista)
            ->post(route('capturista.pedimentos.enviar', $pedimento))
            ->assertRedirect();
        $pedimento->refresh();
        $this->assertSame('enviado', $pedimento->estatus);

        $this->actingAs($agent)
            ->post(route('agente.revisiones.validar', ['pedimento', $pedimento->id]), [
                'dictamen' => 'validado',
                'observaciones_revision' => 'Correcto',
            ])
            ->assertRedirect();
        $pedimento->refresh();
        $this->assertSame('validado', $pedimento->estatus);
        $this->assertSame($agent->id, $pedimento->revisado_por);
        $this->assertNotNull($pedimento->validado_at);
    }

    public function test_cove_and_doda_empty_partial_submission_and_history_flow(): void
    {
        $agent = $this->createUser('agente');
        $department = Departamento::create([
            'clave' => 'FLOW23',
            'nombre' => 'Flujo COVE DODA',
            'activo' => true,
            'created_by' => $agent->id,
            'agente_id' => $agent->id,
        ]);
        $capturista = $this->createUser('capturista', $department);
        $capturista->update(['agente_id' => $agent->id]);

        $this->actingAs($capturista)->post(route('capturista.coves.store'), [
            'accion' => 'borrador',
            'emisor_nombre' => 'Emisor parcial',
        ])->assertRedirect();
        $cove = Cove::firstOrFail();
        $this->assertSame('borrador', $cove->estatus);
        $this->actingAs($capturista)->get(route('capturista.coves.edit', $cove))->assertOk();
        $this->actingAs($capturista)->post(route('capturista.coves.enviar', $cove))
            ->assertSessionHasErrors();

        $this->actingAs($capturista)->post(route('capturista.dodas.store'), [
            'accion' => 'borrador',
            'numero_operacion' => 'OP-PARCIAL',
        ])->assertRedirect();
        $doda = Doda::firstOrFail();
        $this->assertSame('borrador', $doda->estatus);
        $this->actingAs($capturista)->get(route('capturista.dodas.edit', $doda))->assertOk();
        $this->actingAs($capturista)->post(route('capturista.dodas.enviar', $doda))
            ->assertSessionHasErrors();

        $this->actingAs($capturista)->put(route('capturista.coves.update', $cove), [
            'accion' => 'validar',
            'emisor_rfc' => 'XAXX010101000',
            'emisor_nombre' => 'Emisor completo',
            'destinatario_rfc' => 'XAXX010101001',
            'destinatario_nombre' => 'Destinatario completo',
            'moneda_clave' => 'MXN',
            'facturas' => [[
                'numero_factura' => 'F001',
                'fecha_factura' => '2026-11-29',
                'valor' => 100,
                'moneda_clave' => 'MXN',
            ]],
        ])->assertRedirect();
        $cove->refresh();
        $this->assertSame('enviado', $cove->estatus);
        $this->assertNotNull($cove->enviado_at);

        $pedimento = Pedimento::create([
            'user_id' => $capturista->id,
            'agente_id' => $agent->id,
            'departamento_id' => $department->id,
            'folio' => 'PT-DODA-1',
            'estatus' => 'borrador',
        ]);
        $this->actingAs($capturista)->put(route('capturista.dodas.update', $doda), [
            'accion' => 'validar',
            'aduana_clave' => '160',
            'patente' => '1234',
            'numero_operacion' => 'OP-COMPLETA',
            'fecha_operacion' => '2026-11-29',
            'medio_transporte_clave' => '7',
            'placa_o_identificacion' => 'ABC-123',
            'pedimento_ids' => [$pedimento->id],
        ])->assertRedirect();
        $doda->refresh();
        $this->assertSame('enviado', $doda->estatus);
        $this->assertNotNull($doda->enviado_at);

        $this->assertDatabaseHas('document_events', [
            'document_type' => 'cove',
            'document_id' => $cove->id,
            'to_status' => 'enviado',
        ]);
        $this->assertDatabaseHas('document_events', [
            'document_type' => 'doda',
            'document_id' => $doda->id,
            'to_status' => 'enviado',
        ]);
    }
}
