<?php

use App\Http\Controllers\AgendamentoController;
use App\Http\Controllers\MensagemController;
use Illuminate\Support\Facades\Route;

Route::get('/disponibilidade', [AgendamentoController::class, 'disponibilidade']);

Route::post('/agendamentos', [AgendamentoController::class, 'store']);

Route::post('/mensagens', [MensagemController::class, 'store']);