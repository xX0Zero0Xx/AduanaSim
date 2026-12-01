<?php

namespace Tests\Feature;

use App\Models\Cove;
use App\Models\Departamento;
use App\Models\Doda;
use App\Models\Pedimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRoleModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_can_access_the_ai_validation_module(): void
    {
        $agent = User::factory()->create([
            'rol' => 'agente',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($agent)
            ->get(route('dashboard', ['tab' => 'modulo-ia']))
            ->assertOk()
            ->assertSeeText('Módulo IA')
            ->assertSeeText('Validación asistida por IA')
            ->assertSeeText('Analizar con Gemini')
            ->assertSee(':disabled="documentosDisponibles.length === 0"', false)
            ->assertDontSee(':disabled="documentosDisponibles.length === 0 || enviando"', false);
    }

    public function test_agent_ai_filters_only_include_submitted_documents_from_its_organization(): void
    {
        $agent = User::factory()->create([
            'rol' => 'agente',
            'activo' => true,
            'email_verified_at' => now(),
        ]);
        $otherAgent = User::factory()->create([
            'rol' => 'agente',
            'activo' => true,
            'email_verified_at' => now(),
        ]);
        $department = Departamento::create([
            'clave' => 'IA01',
            'nombre' => 'Departamento IA',
            'activo' => true,
            'created_by' => $agent->id,
            'agente_id' => $agent->id,
        ]);
        $capturista = User::factory()->create([
            'rol' => 'capturista',
            'activo' => true,
            'departamento_id' => $department->id,
            'agente_id' => $agent->id,
            'email_verified_at' => now(),
        ]);
        Pedimento::create([
            'user_id' => $capturista->id,
            'agente_id' => $agent->id,
            'departamento_id' => $department->id,
            'folio' => 'PT-IA-FILTRO-001',
            'estatus' => 'enviado',
        ]);
        Cove::create([
            'user_id' => $capturista->id,
            'agente_id' => $agent->id,
            'departamento_id' => $department->id,
            'folio' => 'CV-IA-FILTRO-001',
            'estatus' => 'enviado',
        ]);
        Doda::create([
            'user_id' => $capturista->id,
            'agente_id' => $agent->id,
            'departamento_id' => $department->id,
            'folio' => 'DO-IA-FILTRO-001',
            'estatus' => 'enviado',
        ]);
        Pedimento::create([
            'user_id' => $capturista->id,
            'agente_id' => $agent->id,
            'departamento_id' => $department->id,
            'folio' => 'PT-IA-BORRADOR-001',
            'estatus' => 'borrador',
        ]);
        Pedimento::create([
            'user_id' => $otherAgent->id,
            'agente_id' => $otherAgent->id,
            'folio' => 'PT-IA-OTRO-001',
            'estatus' => 'enviado',
        ]);

        $this->actingAs($agent)
            ->get(route('dashboard', ['tab' => 'modulo-ia']))
            ->assertOk()
            ->assertSeeText('Filtrar por departamento')
            ->assertSeeText('Filtrar por capturista')
            ->assertSeeText('Seleccionar documento enviado')
            ->assertSee('PT-IA-FILTRO-001', false)
            ->assertSee('CV-IA-FILTRO-001', false)
            ->assertSee('DO-IA-FILTRO-001', false)
            ->assertDontSee('PT-IA-BORRADOR-001', false)
            ->assertDontSee('PT-IA-OTRO-001', false);
    }

    public function test_capturista_does_not_see_the_ai_validation_module(): void
    {
        $capturista = User::factory()->create([
            'rol' => 'capturista',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($capturista)
            ->get(route('dashboard', ['tab' => 'modulo-ia']))
            ->assertOk()
            ->assertDontSeeText('Módulo IA')
            ->assertDontSeeText('Validación asistida por IA');
    }
}
