<?php

namespace App\Jobs;

use App\Models\Agendamento;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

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
        sleep(5);

        Log::info("Confirmação enviada para {$this->agendamento->cliente}");
    }
}
