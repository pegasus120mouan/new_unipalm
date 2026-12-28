<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('commissions_groupe') || Schema::hasColumn('commissions_groupe', 'id_usine')) {
            return;
        }

        Schema::table('commissions_groupe', function (Blueprint $table) {
            $table->integer('id_usine')->after('id');
            $table->index(['id_usine', 'date_debut', 'date_fin']);
            $table->foreign('id_usine')
                ->references('id_usine')
                ->on('usines')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('commissions_groupe') || ! Schema::hasColumn('commissions_groupe', 'id_usine')) {
            return;
        }

        Schema::table('commissions_groupe', function (Blueprint $table) {
            $table->dropForeign(['id_usine']);
            $table->dropIndex(['id_usine', 'date_debut', 'date_fin']);
            $table->dropColumn('id_usine');
        });
    }
};
