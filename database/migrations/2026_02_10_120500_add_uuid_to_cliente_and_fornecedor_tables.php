<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm.cliente', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
        });

        Schema::table('crm.fornecedor', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
        });

        DB::statement('UPDATE crm.cliente SET uuid = gen_random_uuid() WHERE uuid IS NULL');
        DB::statement('UPDATE crm.fornecedor SET uuid = gen_random_uuid() WHERE uuid IS NULL');

        DB::statement('ALTER TABLE crm.cliente ALTER COLUMN uuid SET NOT NULL');
        DB::statement('ALTER TABLE crm.cliente ALTER COLUMN uuid SET DEFAULT gen_random_uuid()');

        DB::statement('ALTER TABLE crm.fornecedor ALTER COLUMN uuid SET NOT NULL');
        DB::statement('ALTER TABLE crm.fornecedor ALTER COLUMN uuid SET DEFAULT gen_random_uuid()');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE crm.cliente ALTER COLUMN uuid DROP DEFAULT');
        DB::statement('ALTER TABLE crm.cliente ALTER COLUMN uuid DROP NOT NULL');

        DB::statement('ALTER TABLE crm.fornecedor ALTER COLUMN uuid DROP DEFAULT');
        DB::statement('ALTER TABLE crm.fornecedor ALTER COLUMN uuid DROP NOT NULL');

        Schema::table('crm.cliente', function (Blueprint $table) {
            $table->dropColumn('uuid');
        });

        Schema::table('crm.fornecedor', function (Blueprint $table) {
            $table->dropColumn('uuid');
        });
    }
};
