<?php

use App\Ai\Agents\InterpretadorDeMensagem;
use App\Jobs\EnviarConfirmacao;
use App\Models\Agendamento;
use App\Models\Conversa;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Exceptions\RateLimitedException;

beforeEach(function () {
    Queue::fake();
    $this->travelTo(Carbon::parse('2026-12-28 08:00:00', 'America/Sao_Paulo'));
});

test('marca o horário que o cliente pediu na mensagem', function () {
    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-28', 'horario' => '09:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar dia 28 às 9h',
    ]);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', [
        'cliente' => 'Maria',
        'data' => '2026-12-28',
        'horario' => '09:00',
    ]);
    Queue::assertPushed(EnviarConfirmacao::class);
});

test('pergunta o horário quando o cliente não informa', function () {
    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-28', 'horario' => null],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar dia 28',
    ]);

    $resposta->assertStatus(422);
    $resposta->assertJson(['message' => 'Qual horário você prefere?']);
    $this->assertDatabaseCount('agendamentos', 0);
});

test('avisa o cliente que o horário não está disponível', function () {
    Agendamento::create(['cliente' => 'Pedro', 'data' => '2026-12-28', 'horario' => '09:00']);

    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-28', 'horario' => '09:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar dia 28 às 9 da manhã',
    ]);

    $resposta->assertStatus(409);
    $resposta->assertJson(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?']);
    $this->assertDatabaseCount('agendamentos', 1);
});

test('pergunta o dia para o cliente caso ele não informe', function () {
    InterpretadorDeMensagem::fake([
        ['data' => null, 'horario' => '10:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Pedro',
        'mensagem' => 'quero marcar para as 10 horas',
    ]);

    $resposta->assertStatus(422);
    $resposta->assertJson(['message' => 'Qual o dia?']);
    $this->assertDatabaseCount('agendamentos', 0);
});

test('recusa uma data que não dá para marcar', function (string $data) {
    InterpretadorDeMensagem::fake([
        ['data' => $data, 'horario' => '09:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar às 9h',
    ]);

    $resposta->assertStatus(422);
    $this->assertDatabaseCount('agendamentos', 0);
})->with([
    'dia que já passou' => '2026-12-27',
    'dia que não existe' => '2027-02-31',
]);

test('recusa um horário de hoje que já passou', function () {
    // 1. agora são 14:00 do dia 28 (só neste teste)
    $this->travelTo(Carbon::parse('2026-12-28 14:00:00', 'America/Sao_Paulo'));

    // 2. a IA entende: dia 28 às 09:00
    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-28', 'horario' => '09:00'],
    ]);

    // 3. o cliente manda a mensagem
    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar hoje às 9h',
    ]);

    // 4. recusou, avisou e não gravou nada
    $resposta->assertStatus(422);
    $resposta->assertJson(['message' => 'Esse horário já passou, escolha outro!']);
    $this->assertDatabaseCount('agendamentos', 0);
});

test('avisa o cliente quando a IA não responde', function () {
    InterpretadorDeMensagem::fake(function () {
        throw RateLimitedException::forProvider('gemini');
    });

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Eduardo',
        'mensagem' => 'quero marcar dia 31 as 14h',
    ]);

    $resposta->assertStatus(503);
    $resposta->assertJson(['message' => 'No momento não conseguimos marcar seu agendamento, tente novamente mais tarde']);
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

    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-28', 'horario' => '09:00']
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Pedro',
        'mensagem' => 'gostaria de marcar para dia 28 às 9 horas',
    ]);

    $resposta->assertStatus(409);
    $resposta->assertJson(['message' => 'Esse horário já está ocupado, poderia escolher outro por favor?']);
    Queue::assertNothingPushed();
});

test('guarda o que entendeu quando falta o horário', function () {
    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-30', 'horario' => null],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar dia 30',
    ]);

    $conversa = Conversa::sole();

    $resposta->assertStatus(422);
    $resposta->assertJson(['conversa_id' => $conversa->id]);
    expect($conversa->data)->toBe('2026-12-30');
});

test('não guarda uma data que não existe', function () {
    InterpretadorDeMensagem::fake([
        ['data' => '2026-02-31', 'horario' => null],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'quero marcar dia 31 de fevereiro',
    ]);

    $resposta->assertStatus(422);
    $resposta->assertJson(['message' => 'Dia ou horário inválido, tente novamente!']);
    $this->assertDatabaseCount('conversas', 0);
});

test('completa o pedido com o que já estava na conversa', function () {
    $conversa = Conversa::create(['data' => '2026-12-30', 'horario' => null]);

    InterpretadorDeMensagem::fake([
        ['data' => null, 'horario' => '09:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'às 9h',
        'conversa_id' => $conversa->id,
    ]);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', [
        'cliente' => 'Maria',
        'data' => '2026-12-30',
        'horario' => '09:00',
    ]);
});

test('responde o horário sem os segundos quando ele veio da conversa', function () {
    $conversa = Conversa::create(['data' => null, 'horario' => '10:00']);

    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-30', 'horario' => null],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'marque dia 30',
        'conversa_id' => $conversa->id,
    ]);

    $resposta->assertStatus(201);
    $resposta->assertJson(['horario' => '10:00']);
    $this->assertDatabaseCount('conversas', 0);
});

test('tenta marcar em um horário que a clinica não está aberta', function () {
    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-30', 'horario' => '03:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Maria',
        'mensagem' => 'marque dia 30 às 3h',
    ]);

    $resposta->assertStatus(422);
    $resposta->assertJson(['message' => 'Desculpe, atendemos de segunda a sexta, das 08:00 às 12:00 e das 13:30 às 18:00.']);
    $this->assertDatabaseCount('agendamentos', 0);
});

test('lembra da conversa quando o horário pedido é recusado', function (string $horario, int $codigo) {
    Agendamento::create(['cliente' => 'Pedro', 'data' => '2026-12-30', 'horario' => '09:00']);

    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-30', 'horario' => $horario],
        ['data' => null, 'horario' => '10:00'],
    ]);

    $recusa = $this->postJson('/api/mensagens', [
        'cliente' => 'Ana',
        'mensagem' => 'quero marcar dia 30',
    ]);

    $recusa->assertStatus($codigo);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Ana',
        'mensagem' => 'então às 10h',
        'conversa_id' => $recusa->json('conversa_id'),
    ]);

    $resposta->assertStatus(201);
    $resposta->assertJson(['data' => '2026-12-30', 'horario' => '10:00']);
    $this->assertDatabaseCount('conversas', 0);
})->with([
    'ocupado' => ['09:00', 409],
    'na hora do almoço' => ['12:30', 422],
]);

test('guarda o email do cliente', function () {
    InterpretadorDeMensagem::fake([
        ['data' => '2026-12-30', 'horario' => '09:00'],
    ]);

    $resposta = $this->postJson('/api/mensagens', [
        'cliente' => 'Ana',
        'email' => 'ana@example.com',
        'mensagem' => 'marque dia 30 as 9h',
    ]);

    $resposta->assertStatus(201);
    $this->assertDatabaseHas('agendamentos', [
        'cliente' => 'Ana',
        'data' => '2026-12-30',
        'horario' => '09:00',
        'email' => 'ana@example.com',
    ]);
});
