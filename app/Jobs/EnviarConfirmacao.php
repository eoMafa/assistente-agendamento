<?php

namespace App\Jobs;

use App\Mail\ConfirmacaoDeAgendamento;
use App\Models\Agendamento;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class EnviarConfirmacao implements ShouldQueue
{
    use Queueable;

    public $tries = 3;
    public $backoff = 5;

    /**
     * Create a new job instance.
     */
    public function __construct(public Agendamento $agendamento)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->agendamento->email === null) {
            return;
        }

        Mail::to($this->agendamento->email)->send(new ConfirmacaoDeAgendamento($this->agendamento));
    }
}
