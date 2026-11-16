<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('controlados_aperturas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->unique()->constrained('productos')->restrictOnDelete();
            $table->foreignId('qf_usuario_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('saldo_inicial');
            $table->string('observacion', 255);
            $table->dateTime('fecha_hora');
        });
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            \Illuminate\Support\Facades\DB::unprepared("CREATE TRIGGER aperturas_sin_update BEFORE UPDATE ON controlados_aperturas FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las aperturas no se editan'");
            \Illuminate\Support\Facades\DB::unprepared("CREATE TRIGGER aperturas_sin_delete BEFORE DELETE ON controlados_aperturas FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las aperturas no se eliminan'");
        } else {
            \Illuminate\Support\Facades\DB::unprepared("CREATE TRIGGER aperturas_sin_update BEFORE UPDATE ON controlados_aperturas BEGIN SELECT RAISE(ABORT, 'Las aperturas no se editan'); END");
            \Illuminate\Support\Facades\DB::unprepared("CREATE TRIGGER aperturas_sin_delete BEFORE DELETE ON controlados_aperturas BEGIN SELECT RAISE(ABORT, 'Las aperturas no se eliminan'); END");
        }
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('controlados_aperturas')->exists()) {
            throw new RuntimeException('No se pueden borrar aperturas registradas.');
        }
        Schema::dropIfExists('controlados_aperturas');
    }
};
