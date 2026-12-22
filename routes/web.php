<?php

use App\Models\Agendamento;
use Illuminate\Support\Facades\Route;
use App\Services\Agenda;
use Illuminate\Http\Request;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/disponibilidade', function (Request $request, Agenda $agenda) {
    $request->validate([
        'data' => ['required', 'date_format:Y-m-d'],
        'horario' => ['required', 'date_format:H:i,G:i']
    ]);

    $ocupados = Agendamento::where('data', $request->query('data'))->pluck('horario')->all();

    return ['disponivel' => $agenda->estaDisponivel($request->query('horario'), $ocupados)];
});
