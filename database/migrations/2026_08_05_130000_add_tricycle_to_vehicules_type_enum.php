<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vehicules') || ! Schema::hasColumn('vehicules', 'type_vehicule')) {
            return;
        }

        if ($this->enumHasTricycle()) {
            return;
        }

        DB::statement("ALTER TABLE vehicules MODIFY COLUMN type_vehicule ENUM('moto', 'voiture', 'tricycle') NOT NULL DEFAULT 'voiture'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('vehicules') || ! Schema::hasColumn('vehicules', 'type_vehicule')) {
            return;
        }

        DB::table('vehicules')
            ->where('type_vehicule', 'tricycle')
            ->update(['type_vehicule' => 'voiture']);

        DB::statement("ALTER TABLE vehicules MODIFY COLUMN type_vehicule ENUM('moto', 'voiture') NOT NULL DEFAULT 'voiture'");
    }

    private function enumHasTricycle(): bool
    {
        $column = DB::selectOne("SHOW COLUMNS FROM vehicules LIKE 'type_vehicule'");
        $type = strtolower((string) ($column->Type ?? ''));

        return str_contains($type, "'tricycle'");
    }
};
