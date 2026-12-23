<?php

use App\Services\Agenda;

test('reconhece o horário ocupado mesmo quando o banco devolve os segundos', function () {
    $agenda = new Agenda();

    expect($agenda->estaDisponivel('09:00', ['09:00:00']))->toBeFalse();
});
