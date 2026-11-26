<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['Medicamentos', 'Dispositivos médicos', 'Insumos dentales'] as $nombre) {
            DB::table('categorias')->insertOrIgnore(['nombre' => $nombre, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Las familias pueden haber adquirido productos; no se borran al revertir.
    }
};
