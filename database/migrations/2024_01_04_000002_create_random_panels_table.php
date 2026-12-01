<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Meccanismo generico di pannello sorteggiato: usato dalle commissioni
     * tecniche qui (Fase 6) e, se servirà, dalla moderazione AI (Fase 11) —
     * stessa tabella, "purpose" diverso.
     */
    public function up(): void
    {
        Schema::create('random_panels', function (Blueprint $table) {
            $table->id();
            $table->string('purpose')->default('committee_opinion');
            // Riferimento polimorfico: 'issue' + issues.id per le commissioni.
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('status')->default('convened');
            $table->timestamp('convened_at')->useCurrent();
            $table->timestamp('decided_at')->nullable();

            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('random_panel_members', function (Blueprint $table) {
            $table->foreignId('panel_id')->constrained('random_panels')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->timestamp('selected_at')->useCurrent();

            $table->primary(['panel_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('random_panel_members');
        Schema::dropIfExists('random_panels');
    }
};
