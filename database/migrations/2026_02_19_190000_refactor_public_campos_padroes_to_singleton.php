<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Remove legacy constraints/indexes tied to empresa_uuid if they still exist.
        DB::statement(<<<'SQL'
DO $$
DECLARE
    constraint_name text;
BEGIN
    FOR constraint_name IN
        SELECT c.conname
        FROM pg_constraint c
        JOIN pg_class t ON t.oid = c.conrelid
        JOIN pg_namespace n ON n.oid = t.relnamespace
        JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = ANY (c.conkey)
        WHERE n.nspname = 'public'
          AND t.relname = 'campos_padroes'
          AND a.attname = 'empresa_uuid'
    LOOP
        EXECUTE format('ALTER TABLE public.campos_padroes DROP CONSTRAINT IF EXISTS %I', constraint_name);
    END LOOP;
END $$;
SQL);

        DB::statement('DROP INDEX IF EXISTS public.campos_padroes_empresa_uuid_unique_active');
        DB::statement('DROP INDEX IF EXISTS public.campos_padroes_empresa_uuid_index');
        DB::statement('ALTER TABLE public.campos_padroes DROP COLUMN IF EXISTS empresa_uuid');

        // Keep only the most recent active row before enforcing singleton.
        DB::statement(<<<'SQL'
WITH ranked AS (
    SELECT
        uuid,
        ROW_NUMBER() OVER (
            ORDER BY
                updated_at DESC NULLS LAST,
                created_at DESC NULLS LAST,
                uuid DESC
        ) AS rn
    FROM public.campos_padroes
    WHERE deleted_at IS NULL
)
UPDATE public.campos_padroes cp
SET deleted_at = NOW(),
    updated_at = NOW()
FROM ranked r
WHERE cp.uuid = r.uuid
  AND r.rn > 1;
SQL);

        // Enforce singleton row among active records.
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS campos_padroes_singleton_active ON public.campos_padroes ((1)) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS public.campos_padroes_singleton_active');
        DB::statement('ALTER TABLE public.campos_padroes ADD COLUMN IF NOT EXISTS empresa_uuid uuid');
        DB::statement('CREATE INDEX IF NOT EXISTS campos_padroes_empresa_uuid_index ON public.campos_padroes (empresa_uuid)');
    }
};
