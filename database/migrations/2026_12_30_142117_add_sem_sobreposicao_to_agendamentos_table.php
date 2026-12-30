<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE agendamentos
            ADD CONSTRAINT agendamentos_sem_sobreposicao
            EXCLUDE USING gist (
                tsrange(data + horario, data + horario + interval '30 minutes') WITH &&
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE agendamentos DROP CONSTRAINT agendamentos_sem_sobreposicao');
    }
};
