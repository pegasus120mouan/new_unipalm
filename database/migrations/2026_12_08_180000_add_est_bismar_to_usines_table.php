<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('usines')) {
            return;
        }

        if (! Schema::hasColumn('usines', 'est_bismar')) {
            Schema::table('usines', function (Blueprint $table) {
                $table->boolean('est_bismar')->default(false)->after('nom_usine');
            });
        }

        // Conserve le comportement historique : PALMCI BOUBO est BISMAR.
        DB::table('usines')
            ->whereRaw("UPPER(REPLACE(REPLACE(TRIM(nom_usine), '  ', ' '), '  ', ' ')) = ?", ['PALMCI BOUBO'])
            ->orWhereRaw("UPPER(TRIM(nom_usine)) = ?", ['PALMCI BOUBO'])
            ->update(['est_bismar' => true]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('usines') || ! Schema::hasColumn('usines', 'est_bismar')) {
            return;
        }

        Schema::table('usines', function (Blueprint $table) {
            $table->dropColumn('est_bismar');
        });
    }
};
