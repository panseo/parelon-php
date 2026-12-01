<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            // null = astensione
            $table->foreignId('initiative_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('round')->default(1);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['issue_id', 'member_id', 'round']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
    }
};
