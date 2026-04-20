<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('comercial.pipeline', 'visualizada')) {
            return;
        }

        Schema::table('comercial.pipeline', function (Blueprint $table) {
            $table->boolean('visualizada')->default(false);
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('comercial.pipeline', 'visualizada')) {
            return;
        }

        Schema::table('comercial.pipeline', function (Blueprint $table) {
            $table->dropColumn('visualizada');
        });
    }
};
