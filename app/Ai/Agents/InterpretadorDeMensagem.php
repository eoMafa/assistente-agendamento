<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Laravel\Ai\Attributes\Model;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Enums\Lab;
use Stringable;

#[Provider(Lab::Gemini)]
#[Model('gemini-3.1-flash-lite')]
#[Timeout(15)]

class InterpretadorDeMensagem implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        $hoje = now('America/Sao_Paulo')->locale('pt_BR')->isoFormat('dddd, YYYY-MM-DD');

        return <<<TEXTO
        Hoje é $hoje.
        Você lê a mensagem de um cliente que quer marcar um horário.
        - data: no formato AAAA-MM-DD.
        - horario: no formato HH:MM, de 00:00 a 23:59
        - se o cliente não disser a data ou o horário, devolva null nesse campo. Nunca invente.
        TEXTO;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'data' => $schema->string()->nullable()->required(),
            'horario' => $schema->string()->nullable()->required()
        ];
    }
}
