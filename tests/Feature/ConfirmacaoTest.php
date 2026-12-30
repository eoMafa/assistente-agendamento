<?php

use App\Jobs\EnviarConfirmacao;
use App\Mail\ConfirmacaoDeAgendamento;
use App\Models\Agendamento;
use Illuminate\Support\Facades\Mail;

test('envia a confirmação para o e-mail do cliente', function () {
    Mail::fake();
    $agendamento = Agendamento::create(['cliente' => 'Ana', 'email' => 'ana@example.com', 'data' => '2026-12-30', 'horario' => '09:00']);

    (new EnviarConfirmacao($agendamento))->handle();

    Mail::assertSent(ConfirmacaoDeAgendamento::class, fn($email) => $email->hasTo('ana@example.com'));
});

test('o e-mail mostra o nome, o dia e o horário', function () {
    $agendamento = Agendamento::create(['cliente' => 'Ana', 'email' => 'ana@example.com', 'data' => '2026-12-30', 'horario' => '09:00']);

    (new ConfirmacaoDeAgendamento($agendamento->fresh()))
        ->assertSeeInHtml('Ana')
        ->assertSeeInHtml('30/12/2026')
        ->assertSeeInHtml('às 09:00.');
});

test('não envia nada quando o cliente não informou o e-mail', function () {
    Mail::fake();
    $agendamento = Agendamento::create(['cliente' => 'Ana', 'data' => '2026-12-30', 'horario' => '09:00']);

    (new EnviarConfirmacao($agendamento))->handle();

    Mail::assertNothingSent();
});
