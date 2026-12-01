<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ricerca full-text nativa di PostgreSQL: nessuna tabella dedicata,
     * una colonna generata + un indice GIN per issues e initiatives.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE issues ADD COLUMN search_vector tsvector
                GENERATED ALWAYS AS (
                    to_tsvector('italian', coalesce(title, '') || ' ' || coalesce(description, ''))
                ) STORED
        SQL);
        DB::statement('CREATE INDEX issues_search_vector_idx ON issues USING GIN (search_vector)');

        DB::statement(<<<'SQL'
            ALTER TABLE initiatives ADD COLUMN search_vector tsvector
                GENERATED ALWAYS AS (
                    to_tsvector('italian', coalesce(title, '') || ' ' || coalesce(body, ''))
                ) STORED
        SQL);
        DB::statement('CREATE INDEX initiatives_search_vector_idx ON initiatives USING GIN (search_vector)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS issues_search_vector_idx');
        DB::statement('ALTER TABLE issues DROP COLUMN IF EXISTS search_vector');

        DB::statement('DROP INDEX IF EXISTS initiatives_search_vector_idx');
        DB::statement('ALTER TABLE initiatives DROP COLUMN IF EXISTS search_vector');
    }
};
