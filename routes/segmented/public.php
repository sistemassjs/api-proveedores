<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TipoEmpresaController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProductoImagenController;
use App\Http\Controllers\UnidadMedidaController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\ProveedorPublicController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\MetricasLookerstudioController;
use App\Http\Controllers\ApiStatusController;
use App\Http\Controllers\Catalogo\CatalogoPublicoController;
use App\Http\Controllers\Cotizacion\CotizadorPublicoController;
use App\Http\Controllers\Cotizacion\ProveedorSolicitudCotizacionController;

/*
|--------------------------------------------------------------------------
| RUTAS PÚBLICAS
|--------------------------------------------------------------------------
| Estas rutas no requieren autenticación
*/

Route::get('status', ApiStatusController::class);

/**
 * CATÁLOGOS PÚBLICOS
 */
Route::get('roles-index', [RoleController::class, 'index']);
Route::get('tipos-empresa-index', [TipoEmpresaController::class, 'index']);

// // Catálogos generales
Route::get('proveedores', [ProveedorController::class, 'index']);
Route::get('sucursales', [SucursalController::class, 'index']);
Route::get('productos', [ProductoController::class, 'index']);
Route::get('imagenes', [ProductoImagenController::class, 'index']);
Route::get('unidades-medida', [UnidadMedidaController::class, 'index']);
Route::get('categorias', [CategoriaController::class, 'index']);
Route::get('marcas', [MarcaController::class, 'index']);
Route::get('tipos-empresa', [TipoEmpresaController::class, 'index']);

/**
 * CONSULTAS PÚBLICAS ESPECIALIZADAS
 */
Route::middleware(['throttle:60,1'])->group(function () {
    // Webhook para actualizaciones de tracking (transportistas)
    Route::post('pedidos/{pedido}/tracking-update', [PedidoController::class, 'trackingUpdate'])
        ->name('pedidos.tracking-update');

    // Consulta pública de estado de pedido (con token)
    Route::get('pedidos/{pedido}/status/{token}', [PedidoController::class, 'publicStatus'])
        ->name('pedidos.public-status');
});



Route::get(
    'public/proveedor/{id}/compartir-constancia',
    [ProveedorPublicController::class, 'compartirConstancia']
);

/**
 * PERFIL PÚBLICO DE EMPRESA (enlace compartido sin autenticación)
 */
Route::middleware(['throttle:60,1'])->group(function () {
    Route::get(
        'public/perfil/{token}',
        [ProveedorPublicController::class, 'perfilPublico']
    );
});

/**
 * VALIDACIÓN PÚBLICA DE DOCUMENTOS (sello / QR, sin autenticación)
 */
Route::middleware(['throttle:60,1'])->group(function () {
    Route::get(
        'public/documentos/{token}',
        [\App\Http\Controllers\DocumentoValidadoPublicController::class, 'show']
    );
    Route::get(
        'public/documentos/{token}/pdf',
        [\App\Http\Controllers\DocumentoValidadoPublicController::class, 'pdf']
    );
});

/**
 * PRESUPUESTOS PÚBLICOS (enlace compartido sin autenticación)
 */
Route::middleware(['throttle:60,1'])->group(function () {
    Route::get('public/presupuestos/{token}', [\App\Http\Controllers\PresupuestoPublicController::class, 'show']);
    Route::get('public/presupuestos/{token}/pdf', [\App\Http\Controllers\PresupuestoPublicController::class, 'descargarPdf']);
    Route::post('public/presupuestos/{token}/aceptar', [\App\Http\Controllers\PresupuestoPublicController::class, 'aceptar']);
    Route::post('public/presupuestos/{token}/rechazar', [\App\Http\Controllers\PresupuestoPublicController::class, 'rechazar']);
});

/**
 * REPORTES - DESCARGA PÚBLICA DE FACTURAS
 */
Route::get(
    'construcc/reportes/descargar-facturas-multiple/{spp_ids}/{tipo?}',
    [\App\Http\Controllers\ConstruccReportesController::class, 'descargarFacturasMultiple']
)->name('construcc.reportes.descargar-facturas-multiple')
    ->middleware(['throttle:60,1']);


/**
 * REPORTES - DESCARGA PÚBLICA DE COMPROBANTES DE PAGO
 */
Route::get(
    'construcc/reportes/descargar-comprobantes-pago/{pago_id}',
    [\App\Http\Controllers\ConstruccReportesController::class, 'descargarComprobantesPago']
)->name('construcc.reportes.descargar-comprobantes-pago')
    ->middleware(['throttle:60,1']);

/**
 * CATÁLOGO PÚBLICO ABIERTO (modo tienda) — sin autenticación
 * Fuente: empresas is_proveedor_catalogo + productos mostrar_en_catalogo_publico
 */
Route::middleware(['throttle:60,1'])->prefix('public/catalogo')->group(function () {
    Route::get('empresas', [CatalogoPublicoController::class, 'empresas']);
    Route::get('empresas/{proveedor}', [CatalogoPublicoController::class, 'showEmpresa']);
    Route::get('empresas/{proveedor}/productos/facets', [CatalogoPublicoController::class, 'facets']);
    Route::get('empresas/{proveedor}/productos/{producto}', [CatalogoPublicoController::class, 'showProducto']);
    Route::get('empresas/{proveedor}/productos', [CatalogoPublicoController::class, 'productos']);
});

/**
 * COTIZADOR PÚBLICO — empresas + sugerencias + alta de solicitud
 */
Route::middleware(['throttle:30,1'])->prefix('public/cotizador')->group(function () {
    Route::get('empresas', [CotizadorPublicoController::class, 'empresas']);
    Route::get('empresas/{proveedor}/productos/sugerencias', [CotizadorPublicoController::class, 'sugerencias']);
    Route::post('empresas/{proveedor}/solicitudes', [CotizadorPublicoController::class, 'store'])
        ->middleware(['throttle:10,1']);
});

/**
 * TEMP (pruebas navegador): preview PDF de solicitud sin auth.
 * Quitar antes de producción. La ruta autenticada sigue en gerente.php.
 */
Route::middleware(['throttle:60,1'])->prefix('public/solicitudes-cotizacion')->group(function () {
    Route::get('{proveedor}/{solicitudCotizacion}/pdf', [ProveedorSolicitudCotizacionController::class, 'previewPdf']);
});

/**
 * FORMULARIO DE CONTACTO
 */
Route::post('contacto/enviar', [ContactoController::class, 'enviarContacto'])
    ->name('contacto.enviar')
    ->middleware(['throttle:5,1']); // Máximo 5 envíos por minuto por IP


/**
 * Metricas públicas para dashboard (sin autenticación)
 */
Route::get('metricas/lookerstudio', [MetricasLookerstudioController::class, 'metricasLookerstudio'])
    ->name('metricas.lookerstudio');


// Route::get('test', function () {

//     $numero = '5216688564515';
//     $correoSms = $numero . '@itelcel.com';

//     Mail::raw('Tu código es 1234', function ($message) use ($correoSms) {
//         $message->to($correoSms)
//             ->subject('SMS');
//     });
// });
