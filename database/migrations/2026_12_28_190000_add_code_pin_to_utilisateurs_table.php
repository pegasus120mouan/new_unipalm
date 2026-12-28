<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('utilisateurs')) {
            return;
        }

        if (! Schema::hasColumn('utilisateurs', 'code_pin')) {
            Schema::table('utilisateurs', function (Blueprint $table) {
                $table->char('code_pin', 4)->default('0000')->after('password');
            });
        }

        DB::table('utilisateurs')
            ->where(function ($query) {
                $query->whereNull('code_pin')->orWhere('code_pin', '');
            })
            ->update(['code_pin' => '0000']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('utilisateurs') || ! Schema::hasColumn('utilisateurs', 'code_pin')) {
            return;
        }

        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->dropColumn('code_pin');
        });
    }
};
