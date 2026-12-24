<?php


use App\Http\Controllers\Bancos\BancoConciliacionController;
use App\Http\Controllers\Bancos\BancoController;
use App\Http\Controllers\Bancos\BancoFlujoNetoController;
use App\Http\Controllers\Bancos\BancoMovimientoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\Cxc\CxcCashFlowController;
use App\Http\Controllers\Cxc\CxcController;
use App\Http\Controllers\Cxc\CxcImportSaldoController;
use App\Http\Controllers\Cxc\CxcPagoController;
use App\Http\Controllers\Cxc\CxcReporteController;
use App\Http\Controllers\Cxp\CxpController;
use App\Http\Controllers\Cxp\CxpDteImportController;
use App\Http\Controllers\Cxp\CxpPagoController;
use App\Http\Controllers\Cxp\CxpReporteController;
use App\Http\Controllers\Iva\CorrelativoDteController;
use App\Http\Controllers\Iva\EmisorDteController;
use App\Http\Controllers\Iva\ReporteVentasDiariasController;
use App\Http\Controllers\Iva\LibroVentasController;
use App\Http\Controllers\Inventario\OrdenDespachoController;
use App\Http\Controllers\Inventario\InventarioInicialController;
use App\Http\Controllers\Inventario\EtiquetaPiezaController;
use App\Http\Controllers\Inventario\ReporteInventarioController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Inventario\UbicacionController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Inventario\EmpresaController;
use App\Http\Controllers\Inventario\CostosController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\ContabilidadConfigController;
use App\Http\Controllers\AsientoController;
use App\Http\Controllers\DemoContabilidadController;
use App\Http\Controllers\MayorizacionController;
use App\Http\Controllers\CierreContableController;
use App\Http\Controllers\Inventario\FamiliaController;
use App\Http\Controllers\Inventario\ModuloController;
use App\Http\Controllers\Inventario\ProductoController;
use App\Http\Controllers\Inventario\TareaController;
use App\Http\Controllers\Inventario\CierreInventarioController;
use App\Http\Controllers\Inventario\InventarioController;
use App\Http\Controllers\Inventario\CompraController;
use App\Http\Controllers\Inventario\UsuarioController;
use App\Http\Controllers\Inventario\RolController;
use App\Http\Controllers\Inventario\ProveedorController;
use App\Http\Controllers\Inventario\InventarioProductoController;
use App\Http\Controllers\Inventario\InventarioAjusteController;
use App\Http\Controllers\Inventario\CompraCostoController;



Route::get('/demo-contabilidad', [DemoContabilidadController::class, 'generarDemo'])
     ->name('contabilidad.demo');

Route::get('/login', [LoginController::class, 'mostrarLogin'])->name('login');
Route::post('/login', [LoginController::class, 'procesarLogin']);
Route::get('/logout', [LoginController::class, 'logout']);
Route::post('/cambiar-empresa', [LoginController::class, 'cambiarEmpresa'])->name('cambiar.empresa');


Route::middleware('auth.custom')->group(function () {
    Route::get('/dashboard', function () {
        return view('inicio');
        })->name('dashboard'); // 👈 AGREGA ESTO AQUÍ
    });




// Productos
Route::get('/productos', fn() => 'lista productos')->name('productos.lista');
Route::get('/productos/nuevo', fn() => 'nuevo producto')->name('productos.nuevo');

// Proveedores
Route::get('/proveedores', fn() => 'lista proveedores')->name('proveedores.lista');

// Usuarios
Route::get('/usuarios', fn() => 'lista usuarios')->name('usuarios.lista');
Route::get('/usuarios/nuevo', fn() => 'nuevo usuario')->name('usuarios.nuevo');

// Inventario
Route::get('/inventario', fn() => 'inventario')->name('inventario.form');
// Usuarios
Route::get('/usuarios', fn() => 'lista usuarios')->name('usuarios.lista');
Route::get('/usuarios/nuevo', fn() => 'nuevo usuario')->name('usuarios.nuevo');


// Mostrar formulario
Route::get('/empresa/nueva', [EmpresaController::class, 'crear'])
    ->name('empresa.nueva');

// Guardar datos
Route::post('/empresa/insertar', [EmpresaController::class, 'insertar'])
    ->name('empresa.insertar');

// Listado
Route::get('/empresa/lista/', [EmpresaController::class, 'lista'])
    ->name('empresa.lista');

route::get('/empresa/editar/{id}', [EmpresaController::class, 'editar'])
    ->name('empresa.editar');

Route::put('/empresa/actualizar/{id}', [EmpresaController::class, 'actualizar'])
    ->name('empresa.actualizar');

Route::delete('/empresa/eliminar/{id}', [EmpresaController::class, 'eliminar'])
    ->name('empresa.eliminar');
// -------- FORMULARIOS ----------
Route::get('/familia/nueva', fn() => 'Formulario: Nueva Familia')->name('familia.nueva');
Route::get('/modulo/nuevo', fn() => 'Formulario: Nuevo Modulo')->name('modulo.nuevo');
Route::get('/producto/nuevo', fn() => 'Formulario: Nuevo Producto')->name('producto.nuevo');
Route::get('/usuario/nuevo', fn() => 'Formulario: Nuevo Usuario')->name('usuario.nuevo');
Route::get('/compra/nueva', fn() => 'Formulario: Nueva Compra')->name('compra.nueva');
Route::get('/inventario/nuevo', fn() => 'Formulario: Inventario')->name('inventario.nuevo');
Route::get('/inventario/manual', fn() => 'Formulario: Inventario Manual')->name('inventario.manual');



Route::get('/cuentas/importar', [CuentaController::class, 'importarForm'])
    ->name('cuentas.importar');
Route::post('/cuentas/importar/previsualizar', [CuentaController::class, 'previsualizarImportacion'])
    ->name('cuentas.importar.previsualizar');
Route::post('/cuentas/importar/confirmar', [CuentaController::class, 'confirmarImportacion'])
    ->name('cuentas.importar.confirmar');
Route::resource('cuentas', CuentaController::class);
Route::get('/contabilidad/matriz', [ContabilidadConfigController::class, 'index'])
    ->name('contabilidad.config.index');
Route::post('/contabilidad/matriz', [ContabilidadConfigController::class, 'update'])
    ->name('contabilidad.config.update');
Route::post('/contabilidad/matriz/autovincular', [ContabilidadConfigController::class, 'autovincular'])
    ->name('contabilidad.config.autovincular');
Route::post('/asientos/aprobar-lote', [AsientoController::class, 'aprobarLote'])
    ->name('asientos.aprobar_lote');
Route::post('/asientos/{id}/aprobar', [AsientoController::class, 'aprobar'])
    ->name('asientos.aprobar');
Route::resource('asientos', AsientoController::class);

Route::get('/mayorizacion', [MayorizacionController::class, 'index'])
    ->name('mayorizacion.index');

Route::post('/mayorizacion/generar', [MayorizacionController::class, 'generar'])
    ->name('mayorizacion.generar');

Route::get('/cierre', [CierreContableController::class, 'index'])->name('cierre.index');
Route::post('/cierre/generar', [CierreContableController::class, 'cerrarMes'])->name('cierre.generar');

Route::resource('asientos', AsientoController::class)
    ->middleware('bloquear.mes');

Route::get('/costo/nuevo', [CostosController::class, 'crear'])->name('costo.nuevo');
Route::post('/costo/insertar', [CostosController::class, 'insertar'])->name('costo.insertar');
Route::get('/costo/lista', [CostosController::class, 'lista'])->name('costo.lista');
Route::get('/costo/editar/{id}', [CostosController::class, 'editar'])->name('costo.editar');
Route::put('costo/actualizar/{id}', [CostosController::class, 'actualizar'])
    ->name('costo.actualizar');

Route::delete('/costo/eliminar/{id}', [CostosController::class, 'eliminar'])->name('costo.eliminar');



Route::get('/familia/lista', [FamiliaController::class, 'index'])->name('familia.lista');
Route::get('/familia/nueva', [FamiliaController::class, 'crear'])->name('familia.nueva');
Route::post('/familia/insertar', [FamiliaController::class, 'insertar'])->name('familia.insertar');

Route::get('/familia/editar/{id}', [FamiliaController::class, 'editar'])->name('familia.editar');
Route::put('familia/actualizar/{id}', [FamiliaController::class, 'actualizar'])
    ->name('familia.actualizar');


Route::delete('/familia/eliminar/{id}', [FamiliaController::class, 'eliminar'])->name('familia.eliminar');


Route::get('/modulo/lista', [ModuloController::class, 'index'])->name('modulo.lista');
Route::get('/modulo/nuevo', [ModuloController::class, 'crear'])->name('modulo.nuevo');
Route::post('/modulo/insertar', [ModuloController::class, 'insertar'])->name('modulo.insertar');

Route::get('/modulo/editar/{id}', [ModuloController::class, 'editar'])->name('modulo.editar');
Route::put('/modulo/actualizar/{id}', [ModuloController::class, 'actualizar'])->name('modulo.actualizar');

Route::delete('/modulo/eliminar/{id}', [ModuloController::class, 'eliminar'])->name('modulo.eliminar');

// === PRODUCTOS ===
/* PRODUCTOS */
Route::get('producto/lista', [ProductoController::class, 'index'])->name('producto.lista');
Route::get('producto/nuevo', [ProductoController::class, 'crear'])->name('producto.nuevo');
Route::post('producto/insertar', [ProductoController::class, 'insertar'])->name('producto.insertar');

Route::get('producto/editar/{id}', [ProductoController::class, 'editar'])->name('producto.editar');

/* ESTA ES LA IMPORTANTE */
Route::put('producto/actualizar/{id}', [ProductoController::class, 'actualizar'])->name('producto.actualizar');

Route::delete('producto/eliminar/{id}', [ProductoController::class, 'eliminar'])->name('producto.eliminar');

Route::get(
    'productos/por-familia/{id}',
    [ProductoController::class, 'porFamilia']
)->name('productos.porFamilia');

/* TAREAS */
Route::prefix('tarea')->group(function () {

    // LISTA
    Route::get('/lista', [TareaController::class, 'index'])
        ->name('tarea.lista');

    // NUEVO FORMULARIO
    Route::get('/nuevo', [TareaController::class, 'crear'])
        ->name('tarea.nueva');

    // INSERTAR
    Route::post('/insertar', [TareaController::class, 'insertar'])
        ->name('tarea.insertar');

    // EDITAR FORMULARIO
    Route::get('/editar/{id}', [TareaController::class, 'editar'])
        ->name('tarea.editar');

    // ACTUALIZAR (usa PUT)
    Route::put('/actualizar/{id}', [TareaController::class, 'actualizar'])
        ->name('tarea.actualizar');

    // ELIMINAR
    Route::delete('/eliminar/{id}', [TareaController::class, 'eliminar'])
        ->name('tarea.eliminar');

});

Route::prefix('inventario')->group(function () {

    // Cierre Diario
    Route::get('/cierre-diario', [CierreInventarioController::class, 'vistaCierreDiario'])
        ->name('inventario.cierre.diario');

    Route::post('/cierre-diario/ejecutar', [CierreInventarioController::class, 'ejecutarCierreDiario'])
        ->name('inventario.cierre.diario.ejecutar');

    // Cierre Mensual
    Route::get('/cierre-mensual', [CierreInventarioController::class, 'vistaCierreMensual'])
        ->name('inventario.cierre.mensual');

    Route::post('/cierre-mensual/ejecutar', [CierreInventarioController::class, 'ejecutarCierreMensual'])
        ->name('inventario.cierre.mensual.ejecutar');

    Route::post('/inventario/reconstruir', [OrdenDespachoController::class, 'reconstruirInventario'])
    ->name('inventario.reconstruir');

    // Centro de Reportes de Inventario (PDF y Excel)
    Route::prefix('inventario/reportes')->name('inventario.reportes.')->group(function () {
        Route::get('/', [ReporteInventarioController::class, 'index'])->name('index');
        Route::get('/pdf', [ReporteInventarioController::class, 'exportPdf'])->name('pdf');
        Route::get('/excel', [ReporteInventarioController::class, 'exportExcel'])->name('excel');
    });
});

 /*
    |--------------------------------------------------------------------------
    | Inventario
    |--------------------------------------------------------------------------
    */
   Route::prefix('inventario')->name('inventario.')->group(function () {

    // Formulario automático
    Route::get('/automatico', [InventarioController::class, 'automatico'])
        ->name('automatico');

    // AJAX detalle compra
    Route::get('/compra/{id}/detalle', [InventarioController::class, 'detalleCompra'])
        ->name('detalle-compra');

    // Validar código lote
    Route::get('/verificar-codigo-lote', [InventarioController::class, 'verificarCodigoLote'])
        ->name('verificar-codigo-lote');

    // Guardar inventario
    Route::post('/automatico/guardar', [InventarioController::class, 'guardarAutomatico'])
        ->name('guardar-automatico');

    // Borradores de inventario
    Route::post('/borrador/guardar', [InventarioController::class, 'guardarBorrador'])
        ->name('borrador-guardar');
    Route::delete('/borrador/eliminar/{id}', [InventarioController::class, 'eliminarBorrador'])
        ->name('borrador-eliminar');

    // CORREGIDO: Quitamos el prefijo repetido y cerramos el grupo
    Route::get('/producto/{idProducto}/siguiente-lote', [InventarioController::class, 'siguienteCodigoLote'])
        ->name('siguiente-lote');

                // Entrada (sidebar)
       Route::get(
    '/inventario/consulta',
    [InventarioProductoController::class, 'index']
)->name('inventario.consulta');

Route::get('/inventario/consulta', [InventarioProductoController::class, 'index'])
    ->name('inventario.productos.index');
                // Detalle producto
       Route::get(
    '/inventario/producto/{id_producto}',
    [InventarioProductoController::class, 'ver']
)->name('inventario.producto');


Route::get('inventario/ubicaciones', [UbicacionController::class, 'index'])->name('ubicaciones.index');
Route::get('inventario/ubicaciones/crear', [UbicacionController::class, 'create'])->name('ubicaciones.create');
Route::post('inventario/ubicaciones', [UbicacionController::class, 'store'])->name('ubicaciones.store');
Route::get('inventario/ubicaciones/{id}/editar', [UbicacionController::class, 'edit'])->name('ubicaciones.edit');
Route::put('inventario/ubicaciones/{id}', [UbicacionController::class, 'update'])->name('ubicaciones.update');
Route::delete('inventario/ubicaciones/{id}', [UbicacionController::class, 'destroy'])->name('ubicaciones.destroy');

Route::get(
    '/piezas-por-producto/{id_producto}',
    [OrdenDespachoController::class, 'piezasPorProducto']
)->name('piezas.producto');


Route::get(
    '/inventario/producto/piezas/{id_producto}',
    [InventarioProductoController::class, 'piezasPorProducto']
)->name('inventario.producto.piezas');

}); // <--- ESTO ES LO QUE TE FALTABA CERRAR (Línea 361)
/*
    |--------------------------------------------------------------------------
    | COMPRAS
    |--------------------------------------------------------------------------
    */



Route::prefix('compras')->group(function () {

    Route::get('/', [CompraController::class, 'index'])
        ->name('compras.index');

    Route::get('/nueva', [CompraController::class, 'create'])
        ->name('compras.nueva');

    Route::post('/guardar', [CompraController::class, 'store'])
        ->name('compras.store');

    Route::post('/borrador/guardar', [CompraController::class, 'guardarBorrador'])
        ->name('compras.borrador.guardar');

    Route::post('/productos/pesos', [CompraController::class, 'pesosProductos'])
        ->name('compras.productos.pesos');

    Route::delete('/borrador/eliminar/{id}', [CompraController::class, 'eliminarBorrador'])
        ->name('compras.borrador.eliminar');

    Route::get('/borrador/{id}/pdf', [CompraController::class, 'exportarBorradorPdf'])
        ->name('compras.borrador.pdf');
    Route::get('/borrador/{id}/excel', [CompraController::class, 'exportarBorradorExcel'])
        ->name('compras.borrador.excel');

    // 1. Ver el detalle de una compra (ESTA ES LA QUE TE FALTA)
    Route::get('/compras/{id}', [CompraController::class, 'show'])->name('compras.show');
    Route::get('/compras/{id}/pdf', [CompraController::class, 'exportarCompraPdf'])->name('compras.pdf');
    Route::get('/compras/{id}/excel', [CompraController::class, 'exportarCompraExcel'])->name('compras.excel');

    // 2. Formulario de edición
    Route::get('/compras/{id}/editar', [CompraController::class, 'edit'])->name('compras.edit');

    // 3. Guardar cambios de edición
    Route::put('/compras/{id}', [CompraController::class, 'update'])->name('compras.update');

    // 4. Sincronizar peso_lb_mts directamente en BD (solo compras no descargadas a bodega)
    Route::post('/compras/{id}/sincronizar-pesos', [CompraController::class, 'sincronizarPesosCompra'])
        ->name('compras.sincronizar.pesos');

});


    //USUARIOS
// 🔒 Cambiamos 'sesion' por el combo que detecta al usuario y luego valida al ADMIN
// 🔒 Cambiamos 'sesion' por el combo que detecta al usuario y luego valida al ADMIN
Route::middleware(['auth.custom', 'admin'])->group(function () {

    Route::get('/usuarios',           [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::get('/usuarios/crear',      [UsuarioController::class, 'create'])->name('usuarios.create');
    Route::post('/usuarios',           [UsuarioController::class, 'store'])->name('usuarios.store');

    Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit');
    Route::put('/usuarios/{usuario}',         [UsuarioController::class, 'update'])->name('usuarios.update');

    Route::delete('/usuarios/{usuario}',      [UsuarioController::class, 'destroy'])->name('usuarios.destroy');

Route::get('/roles', [RolController::class, 'index'])
        ->name('roles.index');

    // CREAR
    Route::get('/roles/crear', [RolController::class, 'create'])
        ->name('roles.create');

    Route::post('/roles', [RolController::class, 'store'])
        ->name('roles.store');

    // EDITAR
    Route::get('/roles/{id}/editar', [RolController::class, 'edit'])
        ->name('roles.edit');

    Route::put('/roles/{id}', [RolController::class, 'update'])
        ->name('roles.update');

    // ELIMINAR (LÓGICO)
    Route::delete('/roles/{id}', [RolController::class, 'destroy'])
        ->name('roles.destroy');


});
//Roles


///¿PROVEEDORE

Route::middleware('sesion')->group(function () {

    // LISTADO
    Route::get('/proveedores', [ProveedorController::class, 'index'])
        ->name('proveedores.index');

    // CREAR
    Route::get('/proveedores/crear', [ProveedorController::class, 'create'])
        ->name('proveedores.create');

    Route::post('/proveedores', [ProveedorController::class, 'store'])
        ->name('proveedores.store');

    // EDITAR
    Route::get('/proveedores/{id}/editar', [ProveedorController::class, 'edit'])
        ->name('proveedores.edit');

    Route::put('/proveedores/{id}', [ProveedorController::class, 'update'])
        ->name('proveedores.update');

    // ELIMINAR (LÓGICO)
    Route::delete('/proveedores/{id}', [ProveedorController::class, 'destroy'])
        ->name('proveedores.destroy');

});

/////////////
Route::get(
    '/inventario/despacho/nuevo',
    [OrdenDespachoController::class, 'create']
)->name('inventario.despacho.create');

Route::post(
    '/inventario/despacho/guardar',
    [OrdenDespachoController::class, 'store']
)->name('inventario.despacho.store');

Route::get(
    '/inventario/despacho',
    [OrdenDespachoController::class, 'index']
)->name('inventario.despacho.index');

Route::get(
    '/inventario/despacho/{id}',
    [OrdenDespachoController::class, 'show']
)->name('inventario.despacho.show');

// Ruta para la misión de anulación
Route::post('/inventario/despacho/anular/{id}', [OrdenDespachoController::class, 'anular'])
    ->name('inventario.despacho.anular');

// Ruta para convertir cotización a orden de despacho
Route::post('/inventario/despacho/convertir/{id}', [OrdenDespachoController::class, 'convertirADespacho'])
    ->name('inventario.despacho.convertir');

// Ruta para imprimir cotización valorizada
Route::get('/inventario/despacho/{id}/imprimir-cotizacion', [OrdenDespachoController::class, 'imprimirCotizacion'])
    ->name('inventario.despacho.imprimir_cotizacion');

// Módulo de IVA — Reportes y Mantenimiento de Correlativos DTE
Route::prefix('iva/reportes')->name('iva.reportes.')->group(function () {
    Route::get('/ventas-diarias', [ReporteVentasDiariasController::class, 'index'])
        ->name('ventas_diarias');
    Route::get('/ventas-diarias/pdf', [ReporteVentasDiariasController::class, 'exportPdf'])
        ->name('ventas_diarias.pdf');
    Route::get('/ventas-diarias/excel', [ReporteVentasDiariasController::class, 'exportExcel'])
        ->name('ventas_diarias.excel');
});

// Libros de Ventas (Normativa Ministerio de Hacienda - F07 DTE) — Admin y Contador
Route::middleware(['auth.custom', 'acceso.cxc'])->prefix('iva/reportes')->name('iva.reportes.')->group(function () {
    Route::get('/libro-ventas', [LibroVentasController::class, 'index'])
        ->name('libro_ventas');
    Route::get('/libro-ventas/pdf', [LibroVentasController::class, 'exportPdf'])
        ->name('libro_ventas.pdf');
    Route::get('/libro-ventas/excel', [LibroVentasController::class, 'exportExcel'])
        ->name('libro_ventas.excel');
    Route::get('/libro-ventas/csv-anexo1', [LibroVentasController::class, 'exportCsvAnexo1'])
        ->name('libro_ventas.csv_anexo1');
    Route::get('/libro-ventas/csv-anexo2', [LibroVentasController::class, 'exportCsvAnexo2'])
        ->name('libro_ventas.csv_anexo2');
});

Route::prefix('iva/correlativos')->name('iva.correlativos.')->group(function () {
    Route::get('/', [CorrelativoDteController::class, 'index'])
        ->name('index');
    Route::post('/', [CorrelativoDteController::class, 'store'])
        ->name('store');
    Route::put('/{id}', [CorrelativoDteController::class, 'update'])
        ->name('update');
    Route::post('/inicializar-anio', [CorrelativoDteController::class, 'inicializarAnio'])
        ->name('inicializar_anio');
});

// Mantenimiento de Emisores DTE (exclusivo para Superusuario id_rol = 4)
Route::middleware(['auth.custom', 'superadmin'])->prefix('iva/emisores')->name('iva.emisores.')->group(function () {
    Route::get('/', [EmisorDteController::class, 'index'])->name('index');
    Route::get('/crear', [EmisorDteController::class, 'create'])->name('create');
    Route::post('/', [EmisorDteController::class, 'store'])->name('store');
    Route::get('/{id}/editar', [EmisorDteController::class, 'edit'])->name('edit');
    Route::put('/{id}', [EmisorDteController::class, 'update'])->name('update');
    Route::post('/{id}/probar', [EmisorDteController::class, 'probar'])->name('probar');
    Route::post('/{id}/probar-correo', [EmisorDteController::class, 'probarCorreo'])->name('probar_correo');
    Route::post('/{id}/limpiar-token', [EmisorDteController::class, 'limpiarToken'])->name('limpiar_token');
});

Route::get(
    '/inventario/productos-por-familia/{id_familia}',
    [App\Http\Controllers\Inventario\OrdenDespachoController::class, 'productosPorFamilia']
)->name('inventario.productos.familia');

Route::get(
    '/inventario/lotes-por-producto/{id_producto}',
    [App\Http\Controllers\Inventario\OrdenDespachoController::class, 'lotesPorProducto']
)->name('inventario.lotes.producto');

Route::get(
    '/inventario/piezas-por-lote/{id_lote}',
    [App\Http\Controllers\Inventario\OrdenDespachoController::class, 'piezasPorLote']
)->name('inventario.piezas.lote');

// --- ETIQUETAS DE PIEZAS (VIÑETAS) ---
Route::get('/inventario/etiquetas', [EtiquetaPiezaController::class, 'index'])->name('inventario.etiquetas.index');
Route::get('/inventario/etiquetas/ajax/productos/{id_familia?}', [EtiquetaPiezaController::class, 'ajaxProductos'])->name('inventario.etiquetas.ajax.productos');
Route::get('/inventario/etiquetas/ajax/lotes/{id_producto?}', [EtiquetaPiezaController::class, 'ajaxLotes'])->name('inventario.etiquetas.ajax.lotes');
Route::get('/inventario/etiquetas/ajax/piezas/{id_lote?}', [EtiquetaPiezaController::class, 'ajaxPiezas'])->name('inventario.etiquetas.ajax.piezas');
Route::match(['get', 'post'], '/inventario/etiquetas/imprimir', [EtiquetaPiezaController::class, 'imprimir'])->name('inventario.etiquetas.imprimir');

////Inventario inicial

// Ruta para el reingreso de piezas nuevas desde retales
Route::post('/inventario/reingreso/store', [App\Http\Controllers\Inventario\InventarioAjusteController::class, 'storeReingreso'])->name('inventario.reingreso.store');



Route::resource('clientes', ClienteController::class);

// =========================================================================
// MÓDULO DE CUENTAS POR COBRAR (CxC) — Exclusivo Contador y Administración
// =========================================================================
// Endpoint AJAX del semáforo de crédito (restringido temporalmente a Superusuario id_rol = 4)
Route::middleware(['auth.custom', 'superadmin'])
    ->get('/cxc/ajax/credito-cliente/{id_cliente}', [CxcController::class, 'estadoCreditoAjax'])
    ->name('cxc.ajax.credito_cliente');

Route::middleware(['auth.custom', 'superadmin'])->prefix('cxc')->name('cxc.')->group(function () {
    // Cartera principal y sincronizador DTE
    Route::get('/', [CxcController::class, 'index'])->name('index');
    Route::post('/sincronizar-dte', [CxcController::class, 'sincronizarDte'])->name('sincronizar_dte');

    // Saldos iniciales y cargos manuales (individual y carga masiva Excel/CSV)
    Route::get('/cargos/nuevo', [CxcController::class, 'createCargo'])->name('cargos.create');
    Route::post('/cargos', [CxcController::class, 'storeCargo'])->name('cargos.store');
    Route::get('/cargos/importar', [CxcImportSaldoController::class, 'index'])->name('cargos.importar');
    Route::get('/cargos/importar/plantilla', [CxcImportSaldoController::class, 'descargarPlantilla'])->name('cargos.importar.plantilla');
    Route::post('/cargos/importar/previsualizar', [CxcImportSaldoController::class, 'previsualizar'])->name('cargos.importar.previsualizar');
    Route::post('/cargos/importar/confirmar', [CxcImportSaldoController::class, 'confirmar'])->name('cargos.importar.confirmar');

    // Ficha individual de factura / cuenta por cobrar
    Route::get('/cuentas/{id}', [CxcController::class, 'showCuenta'])->name('cuentas.show');
    Route::post('/cuentas/{id}/anular', [CxcController::class, 'anularCuenta'])->name('cuentas.anular');

    // Endpoint AJAX de facturas pendientes FIFO para pantalla de cobro
    Route::get('/ajax/facturas-pendientes/{id_cliente}', [CxcController::class, 'facturasPendientesAjax'])->name('ajax.facturas_pendientes');

    // Recibos de Caja / Abonos
    Route::get('/pagos', [CxcPagoController::class, 'index'])->name('pagos.index');
    Route::get('/pagos/nuevo', [CxcPagoController::class, 'create'])->name('pagos.create');
    Route::post('/pagos', [CxcPagoController::class, 'store'])->name('pagos.store');
    Route::get('/pagos/pdf', [CxcPagoController::class, 'exportPdf'])->name('pagos.pdf');
    Route::get('/pagos/excel', [CxcPagoController::class, 'exportExcel'])->name('pagos.excel');
    Route::get('/pagos/{id}', [CxcPagoController::class, 'show'])->name('pagos.show');
    Route::get('/pagos/{id}/recibo-pdf', [CxcPagoController::class, 'reciboPdf'])->name('pagos.recibo_pdf');
    Route::post('/pagos/{id}/anular', [CxcPagoController::class, 'anular'])->name('pagos.anular');

    // Reportes: Antigüedad de Saldos y Estado de Cuenta por Cliente
    Route::get('/reportes/antiguedad', [CxcReporteController::class, 'antiguedad'])->name('reportes.antiguedad');
    Route::get('/reportes/antiguedad/pdf', [CxcReporteController::class, 'antiguedadPdf'])->name('reportes.antiguedad.pdf');
    Route::get('/reportes/antiguedad/excel', [CxcReporteController::class, 'antiguedadExcel'])->name('reportes.antiguedad.excel');

    Route::get('/estado-cuenta/{id_cliente?}', [CxcReporteController::class, 'estadoCuenta'])->name('reportes.estado_cuenta');
    Route::get('/estado-cuenta/{id_cliente}/pdf', [CxcReporteController::class, 'estadoCuentaPdf'])->name('reportes.estado_cuenta.pdf');
    Route::get('/estado-cuenta/{id_cliente}/excel', [CxcReporteController::class, 'estadoCuentaExcel'])->name('reportes.estado_cuenta.excel');

    // Cash Flow, Alertas de Próximos a Vencer y Promesas de Pago
    Route::get('/cash-flow', [CxcCashFlowController::class, 'index'])->name('cash_flow.index');
    Route::get('/cash-flow/pdf', [CxcCashFlowController::class, 'exportPdf'])->name('cash_flow.pdf');
    Route::get('/cash-flow/excel', [CxcCashFlowController::class, 'exportExcel'])->name('cash_flow.excel');
    Route::get('/promesas', [CxcCashFlowController::class, 'promesas'])->name('promesas.index');
    Route::post('/promesas', [CxcCashFlowController::class, 'storePromesa'])->name('promesas.store');
    Route::post('/promesas/{id}/cancelar', [CxcCashFlowController::class, 'cancelarPromesa'])->name('promesas.cancelar');
});

/*
|--------------------------------------------------------------------------
| MÓDULO DE BANCOS Y TESORERÍA (Contador y Administración)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'superadmin'])->prefix('bancos')->name('bancos.')->group(function () {
    Route::get('/', [BancoController::class, 'index'])->name('index');
    Route::post('/cuentas', [BancoController::class, 'storeCuenta'])->name('cuentas.store');
    Route::put('/cuentas/{id}', [BancoController::class, 'updateCuenta'])->name('cuentas.update');
    Route::post('/chequeras', [BancoController::class, 'storeChequera'])->name('chequeras.store');

    // Libro Auxiliar de Bancos y Traspasos
    Route::get('/movimientos', [BancoMovimientoController::class, 'index'])->name('movimientos.index');
    Route::post('/movimientos', [BancoMovimientoController::class, 'store'])->name('movimientos.store');
    Route::post('/movimientos/traspaso', [BancoMovimientoController::class, 'storeTraspaso'])->name('movimientos.traspaso');
    Route::post('/movimientos/{id}/cheque-estado', [BancoMovimientoController::class, 'actualizarCheque'])->name('movimientos.cheque_estado');
    Route::post('/movimientos/{id}/anular', [BancoMovimientoController::class, 'anular'])->name('movimientos.anular');
    Route::get('/movimientos/excel', [BancoMovimientoController::class, 'exportExcel'])->name('movimientos.excel');
    Route::get('/movimientos/pdf', [BancoMovimientoController::class, 'exportPdf'])->name('movimientos.pdf');

    // Remesas de Caja General -> Banco
    Route::get('/remesas', [BancoController::class, 'remesas'])->name('remesas.index');
    Route::post('/remesas', [BancoController::class, 'storeRemesa'])->name('remesas.store');

    // Conciliación Bancaria (Manual + Importación de Extracto Excel/CSV + Acta PDF/Excel)
    Route::get('/conciliacion', [BancoConciliacionController::class, 'index'])->name('conciliacion.index');
    Route::post('/conciliacion/guardar', [BancoConciliacionController::class, 'guardarBorrador'])->name('conciliacion.guardar');
    Route::post('/conciliacion/importar-extracto', [BancoConciliacionController::class, 'importarExtracto'])->name('conciliacion.importar_extracto');
    Route::post('/conciliacion/registrar-ajuste', [BancoConciliacionController::class, 'registrarAjusteRapido'])->name('conciliacion.registrar_ajuste');
    Route::post('/conciliacion/{id}/cerrar', [BancoConciliacionController::class, 'cerrar'])->name('conciliacion.cerrar');
    Route::post('/conciliacion/{id}/reabrir', [BancoConciliacionController::class, 'reabrir'])->name('conciliacion.reabrir');
    Route::get('/conciliacion/{id}/pdf', [BancoConciliacionController::class, 'exportPdf'])->name('conciliacion.pdf');
    Route::get('/conciliacion/{id}/excel', [BancoConciliacionController::class, 'exportExcel'])->name('conciliacion.excel');

    // Cash Flow Neto Consolidado (Tesorería 360°: Bancos + CxC - CxP)
    Route::get('/flujo-neto', [BancoFlujoNetoController::class, 'index'])->name('flujo_neto.index');
    Route::get('/flujo-neto/pdf', [BancoFlujoNetoController::class, 'exportPdf'])->name('flujo_neto.pdf');
    Route::get('/flujo-neto/excel', [BancoFlujoNetoController::class, 'exportExcel'])->name('flujo_neto.excel');
});

/*
|--------------------------------------------------------------------------
| MÓDULO DE CUENTAS POR PAGAR (CxP — Proveedores y Gastos)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'superadmin'])->prefix('cxp')->name('cxp.')->group(function () {
    Route::get('/', [CxpController::class, 'index'])->name('index');
    Route::post('/sincronizar-compras', [CxpController::class, 'sincronizarCompras'])->name('sincronizar_compras');
    Route::get('/cargos/nuevo', [CxpController::class, 'createCargo'])->name('cargos.create');
    Route::post('/cargos', [CxpController::class, 'storeCargo'])->name('cargos.store');
    Route::get('/importar-dte', [CxpDteImportController::class, 'index'])->name('dte.importar');
    Route::post('/importar-dte/previsualizar', [CxpDteImportController::class, 'previsualizar'])->name('dte.importar.previsualizar');
    Route::post('/importar-dte/confirmar', [CxpDteImportController::class, 'confirmar'])->name('dte.importar.confirmar');
    Route::post('/cuentas/{id}/anular', [CxpController::class, 'anularCuenta'])->name('cuentas.anular');
    Route::get('/ajax/facturas-pendientes/{id_proveedor}', [CxpController::class, 'facturasPendientesAjax'])->name('ajax.facturas_pendientes');

    // Comprobantes de Egreso / Pagos a Proveedores
    Route::get('/pagos', [CxpPagoController::class, 'index'])->name('pagos.index');
    Route::get('/pagos/nuevo', [CxpPagoController::class, 'create'])->name('pagos.create');
    Route::post('/pagos', [CxpPagoController::class, 'store'])->name('pagos.store');
    Route::get('/pagos/{id}', [CxpPagoController::class, 'show'])->name('pagos.show');
    Route::get('/pagos/{id}/pdf', [CxpPagoController::class, 'comprobantePdf'])->name('pagos.pdf');
    Route::post('/pagos/{id}/anular', [CxpPagoController::class, 'anular'])->name('pagos.anular');

    // Reportes CxP
    Route::get('/reportes/antiguedad', [CxpReporteController::class, 'antiguedad'])->name('reportes.antiguedad');
    Route::get('/reportes/antiguedad/excel', [CxpReporteController::class, 'antiguedadExcel'])->name('reportes.antiguedad.excel');
    Route::get('/estado-cuenta/{id_proveedor?}', [CxpReporteController::class, 'estadoCuenta'])->name('reportes.estado_cuenta');
});

// Esta ruta es solo para VER. No usa JS, no usa AJAX.
Route::get('/inventario/consulta-factura/{id}', [InventarioController::class, 'verFacturaTerminada'])->name('inventario.consulta');




// Usamos POST para mayor seguridad en la anulación
Route::post('/compras/{id}/anular', [CompraController::class, 'anular'])->name('compras.anular');

    Route::post('/compra/procesar-costos', [CompraCostoController::class, 'procesarCostos'])
    ->name('compra.procesar.costos');


    Route::get('/individual', [InventarioAjusteController::class, 'index'])->name('inventario.ajuste.index');

    // Rutas para la cascada de búsqueda (AJAX)
    Route::get('/lotes/{id_producto}', [InventarioAjusteController::class, 'getLotes']);
    Route::get('/piezas/{id_lote}', [InventarioAjusteController::class, 'getPiezas']);

    // Rutas de acción
    Route::get('/buscar', [InventarioAjusteController::class, 'buscarPieza'])->name('inventario.ajuste.buscar');
    Route::post('/guardar', [InventarioAjusteController::class, 'store'])->name('inventario.ajuste.store');

// Agrega esta línea en el grupo de rutas de inventario
Route::get('/piezas/por-lote/{id}', [OrdenDespachoController::class, 'piezasPorLote']);

// --- BLOQUE CORREGIDO PARA AJUSTES DE INVENTARIO ---
// --- BLOQUE ÚNICO Y DEFINITIVO PARA AJUSTES Y KARDEX ---
    Route::prefix('inventario/ajustes')->group(function () {


    Route::get('/inicial', [InventarioInicialController::class, 'index'])->name('inventario.inicial.index');
    Route::post('/inicial/store', [InventarioInicialController::class, 'store'])->name('inventario.inicial.store');
    Route::post('/inicial/importar-csv', [InventarioInicialController::class, 'importarCSV'])->name('inventario.inicial.importar_csv');
    Route::post('/inicial/leer-hojas', [InventarioInicialController::class, 'leerHojasExcel'])->name('inventario.inicial.leer_hojas');
    Route::get('/inicial/buscar-productos', [InventarioInicialController::class, 'buscarProductos'])->name('inventario.inicial.buscar_productos');
    // Formulario de Ajuste Individual
    Route::get('/individual', [InventarioAjusteController::class, 'index'])
        ->name('inventario.ajuste.index');
    // Agrégala cerca de las otras rutas de inventario inicial
    Route::get('/inventario/inicial/productos/{id_familia}', [App\Http\Controllers\Inventario\InventarioInicialController::class, 'getProductosPorFamilia']);

    // Búsqueda AJAX (Lotes y Piezas)
    Route::get('/lotes/{id_producto}', [InventarioAjusteController::class, 'getLotes']);
    Route::get('/piezas/{id_lote}', [InventarioAjusteController::class, 'getPiezas']);

    // Acciones de búsqueda y guardado
    Route::get('/buscar', [InventarioAjusteController::class, 'buscarPieza'])
        ->name('inventario.ajuste.buscar');

    Route::post('/guardar', [InventarioAjusteController::class, 'store'])
        ->name('inventario.ajuste.store');

    Route::post('/lotes/eliminar', [InventarioAjusteController::class, 'eliminarLote'])
        ->name('inventario.ajuste.eliminar_lote');

    // EL KARDEX PARA EL DEMO
    Route::get('/kardex', [InventarioAjusteController::class, 'indexKardex'])
        ->name('inventario.ajuste.kardex');

    Route::get('/kardex/exportar/{id}', [InventarioAjusteController::class, 'exportarKardex'])
        ->name('inventario.ajuste.exportar');

        // Agrega esta línea para que el botón de PDF tenga "vida"
    Route::get('/inventario/ajustes/kardex/pdf', [App\Http\Controllers\Inventario\InventarioAjusteController::class, 'exportarKardexPdf'])
        ->name('inventario.ajuste.exportar_pdf');


});

// RUTAS DE APOYO PARA CONSULTA (Pégalas al final de web.php)
// RUTAS AJAX PARA CONSULTA - FUERA DE CUALQUIER GRUPO
Route::get('/ajax/productos/{id_familia}', [App\Http\Controllers\Inventario\OrdenDespachoController::class, 'productosPorFamilia'])
    ->name('ajax.consulta.productos');

Route::get('/ajax/piezas/{id_producto}', [App\Http\Controllers\Inventario\OrdenDespachoController::class, 'piezasPorProducto'])
    ->name('ajax.consulta.piezas');

// Esta ruta es NUEVA y solo para la consulta. No afecta al despacho.
Route::get('/inventario/ajax/piezas-con-medidas/{id_producto}', [App\Http\Controllers\Inventario\InventarioProductoController::class, 'piezasPorProducto'])
    ->name('consulta.piezas.medidas');

// RUTA PARA FILTRAR LA TABLA (Exclusiva de consulta)
Route::get('/inventario/consulta/filtrar', [App\Http\Controllers\Inventario\InventarioProductoController::class, 'filtrarInventario'])
    ->name('acerosal.filtrar');

    Route::get('/inventario/consulta/lotes/{id}', [App\Http\Controllers\Inventario\InventarioProductoController::class, 'piezasPorProducto'])->name('acerosal.lotes');

    Route::get('/inventario/consulta', [InventarioProductoController::class, 'index'])->name('inventario.inventario.consulta');
    // Esta es la pieza que le falta al rompecabezas
Route::get('/inventario/inventario/filtrar', [InventarioProductoController::class, 'filtrar'])->name('inventario.inventario.filtrar');

// 2. La ruta del detalle (Aseguramos que el URI sea el que tu Blade espera)
Route::get('/inventario/producto/{id}', [InventarioProductoController::class, 'ver'])->name('inventario.inventario.producto');


Route::get('/inventario/productos-familia/{id_familia}', [InventarioProductoController::class, 'productosPorFamilia'])->name('inventario.productos.familia');

// 2. Ruta para filtrar (Botón CONSULTAR)
Route::get('/inventario/filtrar', [InventarioProductoController::class, 'filtrar'])->name('inventario.filtrar');

// 3. Ruta para el detalle (El que daba 404)
Route::get('/inventario/producto/{id}', [InventarioProductoController::class, 'ver'])->name('inventario.inventario.producto');

// 4. Ruta para las piezas (Selector #3) - Asegúrate de que este nombre coincida con tu JS
Route::get('/inventario/piezas-medidas/{id_producto}', [InventarioProductoController::class, 'piezasPorProducto'])->name('consulta.piezas.medidas');

// Cambia 'AjusteController' por el nombre real de tu clase
use Illuminate\Support\Facades\DB;
use App\Models\Producto;

Route::get('/reparar-stock', function () {
    // 1. Aumentamos el tiempo de ejecución por si son muchos datos
    set_time_limit(300);

    $resultados = [];

    // 2. Traemos todos los productos activos
    $productos = DB::table('productos')->where('eliminado', 0)->get();

    foreach ($productos as $prod) {
        // 3. Calculamos la realidad física consultando la tabla de PIEZAS
        // Solo contamos piezas que NO estén eliminadas y que tengan material (metros > 0)
        $datosReales = DB::table('piezas')
            ->where('id_producto', $prod->id_producto)
            ->where('eliminado', 0)
            ->where('cantidad_metros_actual', '>', 0) // Ignoramos las agotadas
            ->selectRaw('COUNT(*) as total_piezas, SUM(peso_libras_actual) as total_peso')
            ->first();

        $stockReal = $datosReales->total_piezas ?? 0;
        $pesoReal  = $datosReales->total_peso ?? 0;

        // 4. Actualizamos el maestro de productos
        DB::table('productos')
            ->where('id_producto', $prod->id_producto)
            ->update([
                'stock_actual' => $stockReal,
                'peso_total_libras' => $pesoReal
            ]);

        $resultados[] = "Producto {$prod->codigo}: Stock ajustado a {$stockReal} | Peso ajustado a {$pesoReal}";
    }


    return response()->json([
        'mensaje' => '¡Sincronización completada con éxito!',
        'detalles' => $resultados
    ]);
});

// --- RUTA TEMPORAL DE EMERGENCIA PARA DESTRABAR BASE DE DATOS Y LIMPIAR BASURA ---
Route::get('/limpiar-bd', function () {
    try {
        // 1. Matar procesos atascados
        $procesos = DB::select('SHOW PROCESSLIST');
        $matados = 0;
        foreach($procesos as $p) {
            if($p->Time > 10 && $p->Id != DB::select('SELECT CONNECTION_ID() as id')[0]->id) { 
                DB::statement("KILL {$p->Id}"); 
                $matados++;
            }
        }

        // 2. Limpiar registros basura creados hoy por error
        $hoy = now()->format('Y-m-d');
        
        // Identificar los lotes creados hoy por el CSV
        $lotesHoy = DB::table('lotes')
            ->where('id_empresa', session('idEmpresa'))
            ->whereDate('created_at', $hoy)
            ->where('codigo', 'LIKE', 'INI-%')
            ->pluck('id_lote');

        $lotesBorrados = 0;
        $piezasBorradas = 0;
        $movimientosBorrados = 0;

        if ($lotesHoy->count() > 0) {
            // Borrar kárdex
            $movimientosBorrados = DB::table('movimientos_inventario')
                ->where('id_empresa', session('idEmpresa'))
                ->where('origen', 'INICIAL')
                ->whereDate('created_at', $hoy)
                ->delete();

            // Borrar piezas
            $piezasBorradas = DB::table('piezas')
                ->whereIn('id_lote', $lotesHoy)
                ->delete();

            // Borrar lotes
            $lotesBorrados = DB::table('lotes')
                ->whereIn('id_lote', $lotesHoy)
                ->delete();
        }

        return response()->json([
            'status' => 'success',
            'mensaje' => "¡Limpieza Profunda Exitosa!",
            'detalles' => [
                'Procesos atascados matados' => $matados,
                'Lotes basura eliminados' => $lotesBorrados,
                'Piezas basura eliminadas' => $piezasBorradas,
                'Movimientos de kárdex eliminados' => $movimientosBorrados
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'mensaje' => 'No se pudo limpiar la base de datos.',
            'error' => $e->getMessage()
        ], 500);
    }
});
