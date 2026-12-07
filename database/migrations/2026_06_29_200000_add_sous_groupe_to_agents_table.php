<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('agents') || Schema::hasColumn('agents', 'sous_groupe')) {
            return;
        }

        Schema::table('agents', function (Blueprint $table) {
            $table->string('sous_groupe', 20)
                ->default('particulier')
                ->after('id_chef');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('agents') || ! Schema::hasColumn('agents', 'sous_groupe')) {
            return;
        }

        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn('sous_groupe');
        });
    }
};
