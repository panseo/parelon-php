<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('initiatives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('members')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
        });

        Schema::create('initiative_supporters', function (Blueprint $table) {
            $table->foreignId('initiative_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['initiative_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('initiative_supporters');
        Schema::dropIfExists('initiatives');
    }
};
