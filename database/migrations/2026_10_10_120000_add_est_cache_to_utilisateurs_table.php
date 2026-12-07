<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('utilisateurs') || Schema::hasColumn('utilisateurs', 'est_cache')) {
            return;
        }

        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->boolean('est_cache')->default(false)->after('statut_compte');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('utilisateurs') || ! Schema::hasColumn('utilisateurs', 'est_cache')) {
            return;
        }

        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->dropColumn('est_cache');
        });
    }
};
