<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->decimal('committee_quorum_percent', 4, 1)->default(3)->after('quorum_percent');
            $table->unsignedSmallInteger('panel_size')->default(5)->after('committee_quorum_percent');
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn(['committee_quorum_percent', 'panel_size']);
        });
    }
};
