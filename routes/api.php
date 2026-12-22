<?php

use App\Http\Controllers\AgendamentoController;
use Illuminate\Support\Facades\Route;

Route::get('/disponibilidade', [AgendamentoController::class, 'disponibilidade']);

Route::post('/agendamentos', [AgendamentoController::class, 'store']);
