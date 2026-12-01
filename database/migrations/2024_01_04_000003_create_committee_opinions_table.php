<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_opinions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('panel_id')->unique()->constrained('random_panels')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('published_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_opinions');
    }
};
