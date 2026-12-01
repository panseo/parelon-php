<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('members')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();

            // admission -> discussion -> voting -> (ballottaggio) -> finished
            // oppure admission -> rejected (quorum non raggiunto)
            $table->string('phase')->default('admission');
            $table->timestamp('phase_started_at')->nullable();
            $table->timestamp('phase_deadline_at')->nullable();

            // Popolazione dell'area congelata all'ingresso in admission,
            // e quorum richiesto calcolato da quella popolazione.
            $table->unsignedInteger('population_snapshot')->nullable();
            $table->unsignedInteger('quorum_required')->nullable();

            $table->unsignedTinyInteger('voting_round')->default(1);

            // Coda FIFO: solo le issue "active" contano nel limite di
            // concorrenza dell'area (config parelon.max_concurrent_issues_per_area).
            $table->string('state')->default('queued');
            $table->timestamp('queue_entered_at')->useCurrent();

            // Niente FK qui: "initiatives" non esiste ancora (dipendenza
            // circolare issues <-> initiatives). Il vincolo arriva con la
            // migrazione 2024_01_02_000002_add_winning_initiative_foreign.
            $table->unsignedBigInteger('winning_initiative_id')->nullable();

            $table->timestamps();

            $table->index(['area_id', 'state']);
            $table->index(['phase', 'phase_deadline_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issues');
    }
};
