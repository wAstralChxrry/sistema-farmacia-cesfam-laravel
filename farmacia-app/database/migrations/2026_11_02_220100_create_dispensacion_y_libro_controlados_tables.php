<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['mysql', 'sqlite'], true)) {
            throw new RuntimeException('El libro de controlados requiere protección contra edición y borrado para este motor.');
        }

        if ($driver === 'mysql') {
            $privileges = DB::select("SELECT PRIVILEGE_TYPE FROM information_schema.SCHEMA_PRIVILEGES WHERE DATABASE() LIKE TABLE_SCHEMA AND GRANTEE = CONCAT(QUOTE(SUBSTRING_INDEX(CURRENT_USER(), '@', 1)), '@', QUOTE(SUBSTRING_INDEX(CURRENT_USER(), '@', -1))) UNION SELECT PRIVILEGE_TYPE FROM information_schema.USER_PRIVILEGES WHERE GRANTEE = CONCAT(QUOTE(SUBSTRING_INDEX(CURRENT_USER(), '@', 1)), '@', QUOTE(SUBSTRING_INDEX(CURRENT_USER(), '@', -1)))");
            $privileges = array_map(fn ($row) => strtoupper((string) $row->PRIVILEGE_TYPE), $privileges);
            $configuration = DB::selectOne('SELECT @@GLOBAL.log_bin AS binary_log, @@GLOBAL.log_bin_trust_function_creators AS trust_creators');
            if (! in_array('TRIGGER', $privileges, true)) {
                throw new RuntimeException('La cuenta de migración necesita el privilegio TRIGGER para proteger el libro de controlados. No se crearon tablas.');
            }
            if ((int) $configuration->binary_log === 1 && (int) $configuration->trust_creators === 0 && ! in_array('SUPER', $privileges, true)) {
                throw new RuntimeException('MySQL tiene registro binario activo y no permite crear los triggers del libro con esta cuenta. Configura la cuenta o el servidor antes de migrar; no se crearon tablas.');
            }
        }

        Schema::create('dispensaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('receta_id')->constrained('recetas')->restrictOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('qf_autoriza_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('fecha_autorizacion')->nullable();
            $table->string('justificacion_cuota', 255)->nullable();
            $table->string('estado', 30);
            $table->string('numero_comprobante', 30)->nullable()->unique();
            $table->decimal('total', 10, 2);
            $table->dateTime('fecha_hora');
        });

        Schema::create('dispensacion_detalle', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dispensacion_id')->constrained('dispensaciones')->restrictOnDelete();
            $table->foreignId('lote_id')->constrained('lotes')->restrictOnDelete();
            $table->integer('cantidad');
            $table->decimal('valor_unitario', 10, 2);
        });

        Schema::create('terceros_retiro', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dispensacion_id')->unique()->constrained('dispensaciones')->restrictOnDelete();
            $table->string('rut', 12);
            $table->string('nombre', 100);
            $table->string('relacion', 40);
            $table->string('documento_ruta', 255)->nullable();
        });

        Schema::create('libro_controlados', function (Blueprint $table): void {
            $table->id();
            $table->enum('tipo', ['SALIDA', 'CORRECCION']);
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('lote_id')->constrained('lotes')->restrictOnDelete();
            $table->foreignId('dispensacion_detalle_id')->nullable()->unique()->constrained('dispensacion_detalle')->restrictOnDelete();
            $table->foreignId('corrige_id')->nullable()->constrained('libro_controlados')->restrictOnDelete();
            $table->foreignId('qf_usuario_id')->constrained('users')->restrictOnDelete();
            $table->integer('cantidad');
            $table->integer('saldo_resultante');
            $table->dateTime('fecha_hora');
        });

        if ($driver === 'mysql') {
            DB::unprepared("CREATE TRIGGER libro_controlados_sin_update BEFORE UPDATE ON libro_controlados FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El libro de controlados solo permite inserciones'");
            DB::unprepared("CREATE TRIGGER libro_controlados_sin_delete BEFORE DELETE ON libro_controlados FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El libro de controlados solo permite inserciones'");
        } else {
            DB::unprepared("CREATE TRIGGER libro_controlados_sin_update BEFORE UPDATE ON libro_controlados BEGIN SELECT RAISE(ABORT, 'El libro de controlados solo permite inserciones'); END");
            DB::unprepared("CREATE TRIGGER libro_controlados_sin_delete BEFORE DELETE ON libro_controlados BEGIN SELECT RAISE(ABORT, 'El libro de controlados solo permite inserciones'); END");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('libro_controlados');
        Schema::dropIfExists('terceros_retiro');
        Schema::dropIfExists('dispensacion_detalle');
        Schema::dropIfExists('dispensaciones');
    }
};
