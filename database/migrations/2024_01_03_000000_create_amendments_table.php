<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amendments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initiative_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('members')->cascadeOnDelete();
            $table->text('body');
            // null = non ancora deciso; decide solo l'autore della initiative.
            $table->boolean('accepted')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
        });

        Schema::create('amendment_support', function (Blueprint $table) {
            $table->foreignId('amendment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->timestamps();

            $table->primary(['amendment_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amendment_support');
        Schema::dropIfExists('amendments');
    }
};
