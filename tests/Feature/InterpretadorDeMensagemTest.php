<?php

use App\Ai\Agents\InterpretadorDeMensagem;
use Illuminate\Support\Carbon;

test('informa para a IA o dia de hoje no Brasil', function () {
    $this->travelTo(Carbon::parse('2026-12-28 22:30', 'America/Sao_Paulo'));

    $instrucoes = (new InterpretadorDeMensagem)->instructions();

    expect($instrucoes)->toContain('2026-12-28');
});