<?php

use Illuminate\Support\Facades\Route;
use App\Services\Agenda;
use Illuminate\Http\Request;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/disponibilidade', function (Request $request, Agenda $agenda) {
    $ocupados = ['09:00', '14:00'];

    return ['disponivel' => $agenda->estaDisponivel($request->query('horario'), $ocupados)];
});
