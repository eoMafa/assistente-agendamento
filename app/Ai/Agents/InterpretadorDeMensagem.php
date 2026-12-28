<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

class InterpretadorDeMensagem implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        $hoje = now('America/Sao_Paulo')->format('Y-m-d');

        return "Hoje é $hoje.";
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'data' => $schema->string()->nullable()->required(),
            'horario' => $schema->string()->nullable()->required()
        ];
    }
}
