<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controlados_conciliaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('libro_id')->unique()->constrained('libro_controlados')->restrictOnDelete();
            $table->foreignId('remesa_detalle_id')->nullable()->constrained('remesa_detalle')->restrictOnDelete();
            $table->integer('saldo_anterior');
            $table->unsignedInteger('stock_observado');
            $table->string('motivo', 255);
        });
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared("CREATE TRIGGER conciliaciones_sin_update BEFORE UPDATE ON controlados_conciliaciones FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las conciliaciones no se editan'");
            DB::unprepared("CREATE TRIGGER conciliaciones_sin_delete BEFORE DELETE ON controlados_conciliaciones FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las conciliaciones no se eliminan'");
        } else {
            DB::unprepared("CREATE TRIGGER conciliaciones_sin_update BEFORE UPDATE ON controlados_conciliaciones BEGIN SELECT RAISE(ABORT, 'Las conciliaciones no se editan'); END");
            DB::unprepared("CREATE TRIGGER conciliaciones_sin_delete BEFORE DELETE ON controlados_conciliaciones BEGIN SELECT RAISE(ABORT, 'Las conciliaciones no se eliminan'); END");
        }
    }

    public function down(): void
    {
        if (DB::table('controlados_conciliaciones')->exists()) {
            throw new RuntimeException('No se pueden borrar conciliaciones registradas.');
        }
        Schema::dropIfExists('controlados_conciliaciones');
    }
};
