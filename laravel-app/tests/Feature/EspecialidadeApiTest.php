<?php

namespace Tests\Feature;

use App\Models\Especialidade;
use App\Models\Medico;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EspecialidadeApiTest extends TestCase
{
    use RefreshDatabase;

    private function autenticar(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_visitante_nao_acessa_especialidades(): void
    {
        $this->getJson('/api/v1/especialidades')->assertUnauthorized();
    }

    public function test_lista_especialidades_em_ordem_alfabetica(): void
    {
        $this->autenticar();
        Especialidade::create(['nome' => 'Pediatria']);
        Especialidade::create(['nome' => 'Cardiologia']);

        $this->getJson('/api/v1/especialidades')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nome', 'Cardiologia');
    }

    public function test_cria_especialidade(): void
    {
        $this->autenticar();

        $this->postJson('/api/v1/especialidades', ['nome' => 'Dermatologia'])
            ->assertCreated()
            ->assertJsonPath('data.nome', 'Dermatologia');

        $this->assertDatabaseHas('especialidades', ['nome' => 'Dermatologia']);
    }

    public function test_criar_sem_nome_retorna_422(): void
    {
        $this->autenticar();

        $this->postJson('/api/v1/especialidades', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nome']);
    }

    public function test_nao_permite_nome_duplicado(): void
    {
        $this->autenticar();
        Especialidade::create(['nome' => 'Cardiologia']);

        $this->postJson('/api/v1/especialidades', ['nome' => 'Cardiologia'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nome']);
    }

    public function test_mostra_uma_especialidade(): void
    {
        $this->autenticar();
        $esp = Especialidade::create(['nome' => 'Ortopedia']);

        $this->getJson("/api/v1/especialidades/{$esp->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $esp->id);
    }

    public function test_atualiza_mantendo_o_proprio_nome(): void
    {
        $this->autenticar();
        $esp = Especialidade::create(['nome' => 'Ortopedia']);

        $this->putJson("/api/v1/especialidades/{$esp->id}", ['nome' => 'Ortopedia'])
            ->assertOk();

        $this->putJson("/api/v1/especialidades/{$esp->id}", ['nome' => 'Traumatologia'])
            ->assertOk()
            ->assertJsonPath('data.nome', 'Traumatologia');
    }

    public function test_exclui_especialidade_sem_medicos(): void
    {
        $this->autenticar();
        $esp = Especialidade::create(['nome' => 'Neurologia']);

        $this->deleteJson("/api/v1/especialidades/{$esp->id}")->assertNoContent();

        $this->assertDatabaseMissing('especialidades', ['id' => $esp->id]);
    }

    public function test_nao_exclui_especialidade_com_medicos(): void
    {
        $this->autenticar();
        $esp = Especialidade::create(['nome' => 'Cardiologia']);
        Medico::factory()->create(['especialidade_id' => $esp->id]);

        $this->deleteJson("/api/v1/especialidades/{$esp->id}")->assertStatus(409);

        $this->assertDatabaseHas('especialidades', ['id' => $esp->id]);
    }
}