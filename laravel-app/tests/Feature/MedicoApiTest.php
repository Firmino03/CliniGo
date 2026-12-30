<?php

namespace Tests\Feature;

use App\Models\Consulta;
use App\Models\Especialidade;
use App\Models\Medico;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MedicoApiTest extends TestCase
{
    use RefreshDatabase;

    private Especialidade $especialidade;

    protected function setUp(): void
    {
        parent::setUp();
        $this->especialidade = Especialidade::create(['nome' => 'Cardiologia']);
    }

    private function autenticar(string $role = 'admin'): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => $role]));
    }

    private function dadosValidos(array $extra = []): array
    {
        return array_merge([
            'name'             => 'Dra. Ana Lima',
            'email'            => 'ana.lima@clinigo.test',
            'password'         => 'senha-segura-123',
            'especialidade_id' => $this->especialidade->id,
            'crm'              => 'PE-1234',
        ], $extra);
    }

    public function test_visitante_nao_acessa_medicos(): void
    {
        $this->getJson('/api/v1/medicos')->assertUnauthorized();
    }

    public function test_recepcao_nao_pode_criar_medico(): void
    {
        $this->autenticar('recepcao');

        $this->postJson('/api/v1/medicos', $this->dadosValidos())->assertForbidden();
    }

    public function test_admin_cria_medico_com_usuario_de_perfil_medico(): void
    {
        $this->autenticar();

        $this->postJson('/api/v1/medicos', $this->dadosValidos())
            ->assertCreated()
            ->assertJsonPath('data.nome', 'Dra. Ana Lima')
            ->assertJsonPath('data.especialidade.nome', 'Cardiologia')
            ->assertJsonMissingPath('data.password');

        $this->assertDatabaseHas('users', ['email' => 'ana.lima@clinigo.test', 'role' => 'medico']);
        $this->assertDatabaseHas('medicos', ['crm' => 'PE-1234']);
    }

    public function test_criar_sem_dados_retorna_422(): void
    {
        $this->autenticar();

        $this->postJson('/api/v1/medicos', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password', 'especialidade_id', 'crm']);
    }

    public function test_nao_permite_email_ou_crm_duplicados(): void
    {
        $this->autenticar();
        Medico::factory()->create(['crm' => 'PE-1234']);
        User::factory()->create(['email' => 'ana.lima@clinigo.test']);

        $this->postJson('/api/v1/medicos', $this->dadosValidos())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'crm']);
    }

    public function test_nao_aceita_especialidade_inexistente(): void
    {
        $this->autenticar();

        $this->postJson('/api/v1/medicos', $this->dadosValidos(['especialidade_id' => 9999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['especialidade_id']);
    }

    public function test_lista_e_busca_medicos_por_nome(): void
    {
        $this->autenticar();
        $this->postJson('/api/v1/medicos', $this->dadosValidos())->assertCreated();
        $this->postJson('/api/v1/medicos', $this->dadosValidos([
            'name' => 'Dr. Bruno Souza', 'email' => 'bruno@clinigo.test', 'crm' => 'PE-5678',
        ]))->assertCreated();

        $this->getJson('/api/v1/medicos')->assertOk()->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/medicos?busca=Bruno')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.crm', 'PE-5678');
    }

    public function test_mostra_um_medico(): void
    {
        $this->autenticar();
        $medico = Medico::factory()->create();

        $this->getJson("/api/v1/medicos/{$medico->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $medico->id);
    }

    public function test_atualiza_medico_mantendo_o_proprio_crm_e_email(): void
    {
        $this->autenticar();
        $medico = Medico::factory()->create(['crm' => 'PE-1111']);

        $this->putJson("/api/v1/medicos/{$medico->id}", [
            'name'  => 'Nome Atualizado',
            'email' => $medico->user->email,
            'crm'   => 'PE-1111',
        ])
            ->assertOk()
            ->assertJsonPath('data.nome', 'Nome Atualizado');

        $this->assertDatabaseHas('users', ['id' => $medico->user_id, 'name' => 'Nome Atualizado']);
    }

    public function test_exclui_medico_sem_vinculos_e_remove_o_usuario(): void
    {
        $this->autenticar();
        $medico = Medico::factory()->create();

        $this->deleteJson("/api/v1/medicos/{$medico->id}")->assertNoContent();

        $this->assertDatabaseMissing('medicos', ['id' => $medico->id]);
        $this->assertDatabaseMissing('users', ['id' => $medico->user_id]);
    }

    public function test_nao_exclui_medico_com_consultas(): void
    {
        $this->autenticar();
        $medico = Medico::factory()->create();
        Consulta::create([
            'paciente_id' => Paciente::factory()->create()->id,
            'medico_id'   => $medico->id,
            'inicio'      => now()->addDay(),
            'fim'         => now()->addDay()->addHour(),
            'status'      => 'agendada',
        ]);

        $this->deleteJson("/api/v1/medicos/{$medico->id}")->assertStatus(409);

        $this->assertDatabaseHas('medicos', ['id' => $medico->id]);
    }
}