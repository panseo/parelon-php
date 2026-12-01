<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('members')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['issue_id', 'requested_by']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_requests');
    }
};
