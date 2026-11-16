<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('terceros_retiro', function (Blueprint $table): void {
            $table->string('documento_disco', 20)->default('local');
        });
    }

    public function down(): void
    {
        if (DB::table('terceros_retiro')->where('documento_disco', '!=', 'local')->exists()) {
            throw new RuntimeException('No se puede eliminar el disco mientras existan respaldos fuera del almacenamiento local.');
        }
        Schema::table('terceros_retiro', function (Blueprint $table): void {
            $table->dropColumn('documento_disco');
        });
    }
};
