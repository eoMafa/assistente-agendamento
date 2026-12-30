<?php

use App\Models\Agendamento;
use App\Jobs\EnviarConfirmacao;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    $this->travelTo(Carbon::parse('2026-12-28 07:00:00', 'America/Sao_Paulo'));
});

test('cria um agendamento', function () {
    $dados = ['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00'];

    $resposta = $this->postJson('/api/agendamentos', $dados);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', $dados);
});

test('recusa um horário já ocupado', function () {
    Agendamento::create(['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00']);

    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Pedro',
        'data' => '2026-12-28',
        'horario' => '09:00',
    ]);

    $resposta->assertStatus(409);
    $resposta->assertJson(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?']);
    $this->assertDatabaseCount('agendamentos', 1);
});

test('guarda o horário sempre com o zero na frente', function () {
    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Maria',
        'data' => '2026-12-28',
        'horario' => '9:00'
    ]);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', ['horario' => '09:00']);
});

test('recusa um horário já preenchido sem o zero na frente', function () {
    $this->postJson('/api/agendamentos', [
        'cliente' => 'Maria',
        'data' => '2026-12-28',
        'horario' => '9:00'
    ]);

    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Pedro',
        'data' => '2026-12-28',
        'horario' => '09:00'
    ]);

    $resposta->assertStatus(409);
    $this->assertDatabaseCount('agendamentos', 1);
});

test('coloca a confirmação na fila para criar um agendamento', function () {
    $this->postJson('/api/agendamentos', [
        'cliente' => 'Maria',
        'data' => '2026-12-28',
        'horario' => '08:00'
    ]);

    Queue::assertPushed(EnviarConfirmacao::class);
});

test('recusa um horário de hoje que já passou', function () {
    $this->travelTo(Carbon::parse('2026-12-28 14:00:00', 'America/Sao_Paulo'));

    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Jose',
        'data' => '2026-12-28',
        'horario' => '09:00'
    ]);

    $resposta->assertStatus(422);
    $resposta->assertJson(['message' => 'Esse horário já passou, escolha outro!']);
    $this->assertDatabaseCount('agendamentos', 0);
});

test('avisa que está ocupado quando outra pessoa marca no mesmo instante', function () {
    Agendamento::creating(function () {
        DB::table('agendamentos')->insert([
            'cliente' => 'Maria',
            'data' => '2026-12-28',
            'horario' => '09:00',
        ]);
    });

    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Pedro',
        'data' => '2026-12-28',
        'horario' => '09:00',
    ]);

    $resposta->assertStatus(409);
    Queue::assertNothingPushed();
});

test('tenta marcar em um horário que a clinica não está aberta', function () {
    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Pedro',
        'data' => '2027-01-02',
        'horario' => '09:00',
    ]);

    $resposta->assertStatus(422);
    $resposta->assertJson(['message' => 'Desculpe, atendemos de segunda a sexta, das 08:00 às 12:00 e das 13:30 às 18:00.']);
    Queue::assertNothingPushed();
});

test('considera os 30 minutos de cada consulta', function (string $horario, int $codigo) {
    Agendamento::create(['cliente' => 'Maria', 'data' => '2026-12-28', 'horario' => '09:00']);

    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Pedro',
        'data' => '2026-12-28',
        'horario' => $horario,
    ]);

    $resposta->assertStatus($codigo);
})->with([
    'termina quando a outra começa' => ['08:30', 201],
    'termina no meio da outra' => ['08:45', 409],
    'começa no meio da outra' => ['09:15', 409],
    'começa quando a outra termina' => ['09:30', 201],
]);

test('recusa a consulta que se atropela com outra marcada no mesmo instante', function () {
    Agendamento::creating(function () {
        DB::table('agendamentos')->insert([
            'cliente' => 'Maria',
            'data' => '2026-12-28',
            'horario' => '09:00',
        ]);
    });

    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Pedro',
        'data' => '2026-12-28',
        'horario' => '09:15',
    ]);

    $resposta->assertStatus(409);
    Queue::assertNothingPushed();
});

test('guarda o e-mail do cliente', function () {
    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Ana',
        'email' => 'ana@example.com',
        'data' => '2026-12-28',
        'horario' => '09:00',
    ]);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', [
        'cliente' => 'Ana',
        'email' => 'ana@example.com',
    ]);
});

test('recusa um email inválido para confirmação', function () {
    $resposta = $this->postJson('/api/agendamentos', [
        'cliente' => 'Ana',
        'email' => 'ana.example.com',
        'data' => '2026-12-28',
        'horario' => '09:00',
    ]);

    $resposta->assertStatus(422);
    $this->assertDatabaseCount('agendamentos', 0);
});
