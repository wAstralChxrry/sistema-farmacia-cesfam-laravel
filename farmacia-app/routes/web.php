<?php

use App\Http\Controllers\AlertaController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\CarroParoController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\ControladosController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExistenciaController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\InventarioFisicoController;
use App\Http\Controllers\MostradorController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\RemesaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::middleware('role:administrador')->group(function (): void {
        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
        Route::get('/alertas', [AlertaController::class, 'index'])->name('alertas.index');
        Route::post('/alertas/revisar', [AlertaController::class, 'revisar'])->name('alertas.revisar');
        Route::post('/alertas/{id}/resolver', [AlertaController::class, 'resolver'])->whereNumber('id')->name('alertas.resolver');
        Route::put('/alertas/establecimientos/{id}', [AlertaController::class, 'configurar'])->whereNumber('id')->name('alertas.configurar');
    });
    Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard.acceder')->name('dashboard');
    Route::middleware('role:administrador,quimico_farmaceutico')->group(function (): void {
        Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
        Route::get('/reportes/pdf', [ReporteController::class, 'pdf'])->name('reportes.pdf');
        Route::get('/reportes/excel', [ReporteController::class, 'excel'])->name('reportes.excel');
        Route::get('/reportes/kardex', [ReporteController::class, 'kardex'])->name('reportes.kardex');
        Route::get('/reportes/kardex/exportar', [ReporteController::class, 'exportarKardex'])->name('reportes.kardex.exportar');
    });
    Route::post('/session/keep-alive', fn () => response()->noContent())->name('session.keep-alive');

    Route::middleware(['role:vendedor,tecnico_farmacia,quimico_farmaceutico', 'permission:dispensacion.gestionar'])->group(function (): void {
        Route::get('/mostrador', [MostradorController::class, 'index'])->name('mostrador.index');
        Route::post('/mostrador/buscar', [MostradorController::class, 'buscar'])->name('mostrador.buscar');
        Route::post('/mostrador/pacientes', [MostradorController::class, 'registrarPaciente'])->name('mostrador.paciente.store');
        Route::post('/mostrador', [MostradorController::class, 'store'])->name('mostrador.store');
        Route::post('/mostrador/{id}/comprobante', [MostradorController::class, 'emitir'])->whereNumber('id')->name('mostrador.comprobante');
        Route::get('/mostrador/{id}/imprimir', [MostradorController::class, 'imprimir'])->whereNumber('id')->name('mostrador.imprimir');
        Route::get('/mostrador/{id}/documento-tercero', [MostradorController::class, 'documentoTercero'])->whereNumber('id')->name('mostrador.tercero.documento');
        Route::get('/mostrador/{id}', [MostradorController::class, 'show'])->whereNumber('id')->name('mostrador.show');
    });
    Route::get('/entregas-terceros', [MostradorController::class, 'historialTerceros'])->middleware(['role:tecnico_farmacia', 'permission:dispensacion.gestionar'])->name('terceros.index');
    Route::post('/mostrador/recetas', [MostradorController::class, 'registrarReceta'])->middleware(['role:tecnico_farmacia,quimico_farmaceutico', 'permission:dispensacion.gestionar'])->name('mostrador.receta.store');
    Route::post('/mostrador/cuotas', [MostradorController::class, 'registrarCuota'])->middleware(['role:tecnico_farmacia,quimico_farmaceutico', 'permission:dispensacion.gestionar'])->name('mostrador.cuota.store');
    Route::post('/mostrador/recetas/{id}/productos', [MostradorController::class, 'registrarProductosReceta'])->whereNumber('id')->middleware(['role:tecnico_farmacia,quimico_farmaceutico', 'permission:dispensacion.gestionar'])->name('mostrador.receta.productos');

    Route::middleware(['role:tecnico_farmacia,quimico_farmaceutico', 'permission:carro.consultar'])->group(function (): void {
        Route::get('/carro-paro', [CarroParoController::class, 'index'])->name('carro.index');
        Route::get('/unidosis/{id}/rotulo', [CarroParoController::class, 'rotulo'])->whereNumber('id')->name('unidosis.rotulo');
    });
    Route::middleware(['role:tecnico_farmacia', 'permission:carro.gestionar'])->group(function (): void {
        Route::post('/carro-paro/insumos', [CarroParoController::class, 'crear'])->name('carro.crear');
        Route::put('/carro-paro/insumos/{id}', [CarroParoController::class, 'actualizar'])->whereNumber('id')->name('carro.actualizar');
        Route::post('/carro-paro/insumos/{id}/reponer', [CarroParoController::class, 'reponer'])->whereNumber('id')->name('carro.reponer');
        Route::post('/carro-paro/insumos/{id}/ajustar', [CarroParoController::class, 'ajustar'])->whereNumber('id')->name('carro.ajustar');
        Route::post('/unidosis', [CarroParoController::class, 'preparar'])->name('unidosis.preparar');
        Route::post('/unidosis-controladas/{id}/cancelar', [CarroParoController::class, 'cancelarControlada'])->whereNumber('id')->name('unidosis.cancelar');
    });
    Route::post('/unidosis-controladas/{id}/autorizar', [CarroParoController::class, 'autorizarControlada'])
        ->whereNumber('id')->middleware(['role:quimico_farmaceutico', 'permission:controlados.autorizar'])->name('unidosis.autorizar');

    Route::get('/inventario', [InventarioController::class, 'index'])->middleware(['role:administrador,tecnico_farmacia,quimico_farmaceutico', 'permission:inventario.consultar'])->name('inventario.index');
    Route::post('/inventario/traspasos', [InventarioController::class, 'transferir'])->middleware(['role:administrador,tecnico_farmacia', 'permission:inventario.traspasar'])->name('inventario.traspasar');
    Route::middleware(['role:administrador,tecnico_farmacia,quimico_farmaceutico', 'permission:inventario.consultar'])->group(function (): void {
        Route::get('/inventario-fisico', [InventarioFisicoController::class, 'index'])->name('inventario.fisico.index');
        Route::get('/inventario-fisico/{id}', [InventarioFisicoController::class, 'show'])->whereNumber('id')->name('inventario.fisico.show');
    });
    Route::middleware(['role:administrador', 'permission:productos.gestionar'])->group(function (): void {
        Route::post('/inventario-fisico', [InventarioFisicoController::class, 'crear'])->name('inventario.fisico.crear');
        Route::get('/inventario-fisico/{id}/revisar', [InventarioFisicoController::class, 'revisar'])->whereNumber('id')->name('inventario.fisico.revisar');
        Route::put('/inventario-fisico/{id}', [InventarioFisicoController::class, 'guardar'])->whereNumber('id')->name('inventario.fisico.guardar');
        Route::post('/inventario-fisico/{id}/confirmar', [InventarioFisicoController::class, 'confirmar'])->whereNumber('id')->name('inventario.fisico.confirmar');
    });

    Route::middleware(['role:administrador', 'permission:pedidos.gestionar'])->group(function (): void {
        Route::get('/pedidos', [PedidoController::class, 'index'])->name('pedidos.index');
        Route::get('/pedidos/nuevo', [PedidoController::class, 'create'])->name('pedidos.create');
        Route::get('/pedidos/configuracion', [PedidoController::class, 'configure'])->name('pedidos.configure');
        Route::post('/pedidos/configuracion', [PedidoController::class, 'saveConfiguration'])->name('pedidos.configure.save');
        Route::post('/pedidos', [PedidoController::class, 'store'])->name('pedidos.store');
        Route::get('/pedidos/{id}', [PedidoController::class, 'show'])->whereNumber('id')->name('pedidos.show');
        Route::get('/pedidos/{id}/pdf', [PedidoController::class, 'pdf'])->whereNumber('id')->name('pedidos.pdf');
        Route::post('/pedidos/{id}/estado', [PedidoController::class, 'status'])->whereNumber('id')->name('pedidos.status');
    });

    Route::middleware(['role:tecnico_farmacia', 'permission:remesas.recibir'])->group(function (): void {
        Route::get('/remesas', [RemesaController::class, 'index'])->name('remesas.index');
        Route::get('/remesas/nueva', [RemesaController::class, 'create'])->name('remesas.create');
        Route::post('/remesas', [RemesaController::class, 'store'])->name('remesas.store');
        Route::get('/remesas/{id}', [RemesaController::class, 'show'])->whereNumber('id')->name('remesas.show');
    });

    Route::middleware(['role:administrador', 'permission:usuarios.gestionar'])->group(function (): void {
        Route::resource('users', UserController::class)->except(['destroy']);
        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
    });

    Route::middleware(['role:administrador', 'permission:productos.gestionar'])->group(function (): void {
        Route::get('/productos', [CatalogoController::class, 'index'])->name('productos.index');
        Route::get('/productos/nuevo', [CatalogoController::class, 'create'])->name('productos.create');
        Route::post('/productos', [CatalogoController::class, 'save'])->name('productos.store');
        Route::get('/productos/{id}/editar', [CatalogoController::class, 'edit'])->whereNumber('id')->name('productos.edit');
        Route::put('/productos/{id}', [CatalogoController::class, 'save'])->whereNumber('id')->name('productos.update');
        Route::patch('/productos/{id}/estado', [CatalogoController::class, 'toggleStatus'])->whereNumber('id')->name('productos.status');
        Route::post('/categorias', [CatalogoController::class, 'category'])->name('categorias.store');
        Route::put('/categorias/{id}', [CatalogoController::class, 'updateCategory'])->whereNumber('id')->name('categorias.update');
        Route::get('/categorias/{id}/eliminar', [CatalogoController::class, 'confirmCategoryDeletion'])->whereNumber('id')->name('categorias.delete.confirm');
        Route::post('/categorias/{id}/eliminar/confirmar', [CatalogoController::class, 'reviewCategoryDeletion'])->whereNumber('id')->name('categorias.delete.review');
        Route::delete('/categorias/{id}', [CatalogoController::class, 'deleteCategory'])->whereNumber('id')->name('categorias.destroy');
        Route::get('/existencias', [ExistenciaController::class, 'index'])->name('existencias.index');
        Route::post('/establecimientos', [ExistenciaController::class, 'site'])->name('establecimientos.store');
        Route::post('/existencias', [ExistenciaController::class, 'store'])->name('existencias.store');
        Route::get('/existencias/{lote}/{establecimiento}/{ubicacion}/corregir', [ExistenciaController::class, 'edit'])->whereNumber(['lote', 'establecimiento'])->whereIn('ubicacion', ['BODEGA', 'VITRINA'])->name('existencias.edit');
        Route::post('/existencias/{lote}/{establecimiento}/{ubicacion}/corregir', [ExistenciaController::class, 'correct'])->whereNumber(['lote', 'establecimiento'])->whereIn('ubicacion', ['BODEGA', 'VITRINA'])->name('existencias.correct');
    });

    Route::get('/controlados', [ControladosController::class, 'libro'])
        ->middleware(['role:administrador,quimico_farmaceutico', 'permission:controlados.consultar'])
        ->name('controlled-ledger.index');
    Route::middleware(['role:quimico_farmaceutico', 'permission:controlados.autorizar'])->group(function (): void {
        Route::get('/autorizaciones', [ControladosController::class, 'pendientes'])->name('controlados.pendientes');
        Route::get('/autorizaciones/{id}', [ControladosController::class, 'detalle'])->whereNumber('id')->name('controlados.detalle');
        Route::post('/autorizaciones/{id}', [ControladosController::class, 'autorizar'])->whereNumber('id')->name('controlados.autorizar');
    });
    Route::middleware(['role:quimico_farmaceutico', 'permission:controlados.corregir'])->group(function (): void {
        Route::post('/controlados/conciliar', [ControladosController::class, 'conciliar'])->name('controlados.conciliar');
        Route::post('/controlados/apertura', [ControladosController::class, 'apertura'])->name('controlados.apertura');
        Route::get('/controlados/{id}/corregir', [ControladosController::class, 'correccion'])->whereNumber('id')->name('controlados.correccion');
        Route::post('/controlados/{id}/corregir', [ControladosController::class, 'corregir'])->whereNumber('id')->name('controlados.corregir');
    });
});

require __DIR__.'/auth.php';
