<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\HerramientaController;
use App\Http\Controllers\ProyectoController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\DespachoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\PedidosController;
use App\Http\Controllers\CotizacionController;
use App\Http\Controllers\TareasController;
use App\Http\Controllers\ComercialController;
use App\Http\Controllers\OtrosiController;
use App\Http\Controllers\CarteraController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\CalendarioController;
use App\Http\Controllers\AlmacenController;
use App\Http\Controllers\InsumosController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\CobroController;
use App\Http\Controllers\PlanillaController;
use App\Http\Controllers\NovedadesController;


Route::get('/', function () {
    return view('auth.login');
});

Route::get('firmarContrato/{id}', [ComercialController::class, 'firmarContrato'])->name('firmarContrato');
Route::post('guardarFirma', [ComercialController::class, 'guardarFirma'])->name('guardarFirma');
Route::get('contratoPdf/{id}', [ProyectoController::class, 'contratoPdf'])->name('contratoPdf');

Route::get('firmarOtroSi/{id}', [OtrosiController::class, 'firmarOtroSi'])->name('firmarOtroSi');
Route::post('guardarFirmaOtroSi', [OtrosiController::class, 'guardarFirmaOtroSi'])->name('guardarFirmaOtroSi');
Route::get('otroSiPdfPublic/{id}', [OtrosiController::class, 'otroSiPdfPublic'])->name('otroSiPdfPublic');

Route::get('selectUser', [UserController::class, 'selectUser'])->name('selectUser');
Route::get('selectProyecto/{id}', [UserController::class, 'selectProyecto'])->name('selectProyecto');
Route::post('saveOtrosi', [UserController::class, 'saveOtrosi'])->name('saveOtrosi');


// routes/web.php
Route::get('/sw.js', function () {
    return response()->view('sw')
        ->header('Content-Type', 'application/javascript')
        ->header('Cache-Control', 'no-cache, must-revalidate');
});

Route::get('/csrf-refresh', function () {
    return response()->json(['token' => csrf_token()]);
})->middleware('throttle:30,1')->name('csrf.refresh');


Route::get('/web', function () {
    return view('web');
})->name('web');


Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/descargar-db', function () {
        $backupDir = env('BACKUP_PATH', storage_path('app/backups'));

        if (!File::exists($backupDir)) {
            return response()->json([
                'error' => 'La carpeta de backups no existe'
            ], 404);
        }

        // Busca recursivamente porque los backups están organizados en subcarpetas por fecha
        $files = collect(File::allFiles($backupDir))
            ->filter(fn($file) =>
                str_ends_with($file->getFilename(), '.sql') ||
                str_ends_with($file->getFilename(), '.sql.gz')
            )
            ->sortByDesc(fn($file) => $file->getMTime());

        if ($files->isEmpty()) {
            return response()->json([
                'error' => 'No hay backups disponibles'
            ], 404);
        }

        $latest = $files->first();
        return response()->download(
            $latest->getRealPath(),
            $latest->getFilename()
        );
    })->name('descargar.db');

    Route::prefix('documento')->name('documento.')->group(function () {
        Route::post('/save', [DocumentoController::class, 'save'])->name('save');
        Route::get('/view', [DocumentoController::class, 'view'])->name('view');
        Route::delete('/destroy', [DocumentoController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('tracking')->name('tracking.')->middleware('role:tracking')->middleware(['auth'])->group(function () {
        Route::get('/index',    [TrackingController::class, 'index'])->name('index');
        Route::get('/realtime', [TrackingController::class, 'realtime'])->name('realtime');
        Route::get('/history',  [TrackingController::class, 'history'])->name('history');
        Route::get('/asination',  [TrackingController::class, 'asination'])->name('asination');
    });

    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('user')->name('user.')->middleware('role:user')->group(function () {
        Route::get('/index', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::get('/editStatus/{id}', [UserController::class, 'editStatus'])->name('editStatus');
        Route::get('/edit/{id}', [UserController::class, 'edit'])->name('edit');
        Route::post('/save', [UserController::class, 'save'])->name('save');
    });

    Route::prefix('comercial')->name('comercial.')->middleware('role:comercial')->group(function () {
        Route::get('/index', [ComercialController::class, 'index'])->name('index');
        Route::get('/create', [ComercialController::class, 'create'])->name('create');
        Route::get('/edit/{id}', [ComercialController::class, 'edit'])->name('edit');
        Route::post('/save', [ComercialController::class, 'save'])->name('save');
        Route::post('/sendLinkByEmail', [ComercialController::class, 'sendLinkByEmail'])->name('sendLinkByEmail');
        Route::post('/configEntre', [ComercialController::class, 'configEntre'])->name('configEntre');
    });

    Route::prefix('herramienta')->name('herramienta.')->middleware('role:herramienta')->group(function () {
        Route::get('/index', [HerramientaController::class, 'index'])->name('index');
        Route::get('/create', [HerramientaController::class, 'create'])->name('create');
        Route::get('/edit/{id}', [HerramientaController::class, 'edit'])->name('edit');
        Route::post('/save', [HerramientaController::class, 'save'])->name('save');
        Route::get('/listPrestamos', [HerramientaController::class, 'listPrestamos'])->name('listPrestamos');
        Route::post('/savePrestamo', [HerramientaController::class, 'savePrestamo'])->name('savePrestamo');
    });

    Route::prefix('proyecto')->name('proyecto.')->middleware('role:proyecto')->group(function () {
        Route::get('/index', [ProyectoController::class, 'index'])->name('index');
        Route::post('/begin', [ProyectoController::class, 'begin'])->name('begin');
        Route::post('/editStatus/{id}', [ProyectoController::class, 'editStatus'])->name('editStatus');
        Route::post('/saveTarea', [ProyectoController::class, 'saveTarea'])->name('saveTarea');
        Route::get('/editTarea/{id}', [ProyectoController::class, 'editTarea'])->name('editTarea');
        Route::delete('/deleteTarea', [ProyectoController::class, 'deleteTarea'])->name('deleteTarea');
        Route::get('/listAvances', [ProyectoController::class, 'listAvances'])->name('listAvances');
        Route::post('/saveAvance', [ProyectoController::class, 'saveAvance'])->name('saveAvance');
        Route::delete('/deleteAvance', [ProyectoController::class, 'deleteAvance'])->name('deleteAvance');
        Route::get('/listaDespachos', [ProyectoController::class, 'listaDespachos'])->name('listaDespachos');
        Route::get('/pdfDespachos', [ProyectoController::class, 'pdfDespachos'])->name('pdfDespachos');
        Route::get('/pdfDespacho', [ProyectoController::class, 'pdfDespacho'])->name('pdfDespacho');
        Route::get('/listComparativo', [ProyectoController::class, 'listComparativo'])->name('listComparativo');
        Route::get('/contratoPdf/{id}', [ProyectoController::class, 'contratoPdf'])->name('contratoPdf');
        Route::get('/excelDespachoProyecto/{id}', [ProyectoController::class, 'excelDespachoProyecto'])->name('excelDespachoProyecto');
        Route::get('/excelDespachosGeneral', [ProyectoController::class, 'excelDespachosGeneral'])->name('excelDespachosGeneral');
        Route::get('/trataDatosPDF/{id}', [ProyectoController::class, 'trataDatosPDF'])->name('trataDatosPDF');
        Route::get('/actaEntregaPdf/{id}', [ProyectoController::class, 'actaEntregaPdf'])->name('actaEntregaPdf');

        Route::get('/calendarioProyecto', [ProyectoController::class, 'calendarioProyecto'])->name('calendarioProyecto');
        Route::post('/saveDiaNoLaborado', [ProyectoController::class, 'saveDiaNoLaborado'])->name('saveDiaNoLaborado');
        Route::post('/deleteDiaNoLaborado', [ProyectoController::class, 'deleteDiaNoLaborado'])->name('deleteDiaNoLaborado');

    });

    Route::prefix('planilla')->name('planilla.')->middleware('role:planilla')->group(function () {
        Route::get('/index/{id}', [PlanillaController::class, 'index'])->name('index');
        Route::post('/savePlantilla', [PlanillaController::class, 'savePlantilla'])->name('savePlantilla');
        Route::post('/saveConfigPlantilla', [PlanillaController::class, 'saveConfigPlantilla'])->name('saveConfigPlantilla');
        Route::delete('/deleteConfigPlantilla/{idProyecto}/{tipo}', [PlanillaController::class, 'deleteConfigPlantilla'])->name('deleteConfigPlantilla');
        Route::post('/saveCobros', [PlanillaController::class, 'saveCobros'])->name('saveCobros');
        Route::get('/pdfConfigPlanilla/{tipo}/{proy}', [PlanillaController::class, 'pdfConfigPlanilla'])->name('pdfConfigPlanilla');
        Route::get('/pdfContratistas/{proy}', [PlanillaController::class, 'pdfContratistas'])->name('pdfContratistas');
        Route::get('/pdfCarpinteria/{proy}', [PlanillaController::class, 'pdfCarpinteria'])->name('pdfCarpinteria');
    });

    Route::prefix('novedades')->name('novedades.')->middleware('role:novedades')->group(function () {
        Route::get('/index', [NovedadesController::class, 'index'])->name('index');
        Route::delete('/delete/{id}', [NovedadesController::class, 'delete'])->name('delete');
        Route::put('/notificadoUpd/{id}', [NovedadesController::class, 'notificadoUpd'])->name('notificadoUpd');
        Route::post('/saveNotificado/{id}', [NovedadesController::class, 'saveNotificado'])->name('saveNotificado');
        Route::post('/saveNovedad', [NovedadesController::class, 'saveNovedad'])->name('saveNovedad');
    });

    Route::prefix('tareas')->name('tareas.')->middleware('role:tareas')->group(function () {
        Route::get('/index', [TareasController::class, 'index'])->name('index');
        Route::get('/editTarea/{id}', [TareasController::class, 'editTarea'])->name('editTarea');
        Route::delete('/deleteTarea', [TareasController::class, 'deleteTarea'])->name('deleteTarea');
        Route::post('/moverTarea', [TareasController::class, 'moverTarea'])->name('moverTarea');
        Route::post('/finTarea', [TareasController::class, 'finTarea'])->name('finTarea');
        Route::get('/listAvances', [ProyectoController::class, 'listAvances'])->name('listAvances');
        Route::post('/saveAvance', [ProyectoController::class, 'saveAvance'])->name('saveAvance');
        Route::delete('/deleteAvance', [ProyectoController::class, 'deleteAvance'])->name('deleteAvance');
    });

    Route::prefix('material')->name('material.')->middleware('role:material')->group(function () {
        Route::get('/index', [MaterialController::class, 'index'])->name('index');
        Route::get('/editStatus/{id}', [MaterialController::class, 'editStatus'])->name('editStatus');
        Route::get('/create', [MaterialController::class, 'create'])->name('create');
        Route::get('/edit/{id}', [MaterialController::class, 'edit'])->name('edit');
        Route::post('/save', [MaterialController::class, 'save'])->name('save');
        Route::get('/listPrestamos', [MaterialController::class, 'listPrestamos'])->name('listPrestamos');
        Route::post('/savePrestamo', [MaterialController::class, 'savePrestamo'])->name('savePrestamo');
    });

    Route::prefix('despachos')->name('despachos.')->middleware('role:despachos')->group(function () {
        Route::get('/index', [DespachoController::class, 'index'])->name('index');
        Route::post('/save', [DespachoController::class, 'save'])->name('save');
        Route::get('/historialMateriales', [DespachoController::class, 'historialMateriales'])->name('historialMateriales');
        Route::get('/indexDespachos', [DespachoController::class, 'indexDespachos'])->name('indexDespachos');
        Route::get('/pdfDespacho', [ProyectoController::class, 'pdfDespacho'])->name('pdfDespacho');
    });

    Route::prefix('proveedor')->name('proveedor.')->middleware('role:proveedor')->group(function () {
        Route::get('/index', [ProveedorController::class, 'index'])->name('index');
        Route::get('/create', [ProveedorController::class, 'create'])->name('create');
        Route::get('/edit/{id}', [ProveedorController::class, 'edit'])->name('edit');
        Route::post('/save', [ProveedorController::class, 'save'])->name('save');
        Route::get('/editStatus/{id}', [ProveedorController::class, 'editStatus'])->name('editStatus');
    });

    Route::prefix('pedidos')->name('pedidos.')->middleware('role:pedidos')->group(function () {
        Route::get('/index', [PedidosController::class, 'index'])->name('index');
        Route::get('/create', [PedidosController::class, 'create'])->name('create');
        Route::post('/save', [PedidosController::class, 'save'])->name('save');
        Route::get('/listPedido', [PedidosController::class, 'listPedido'])->name('listPedido');
        Route::get('/hPedidoproveedor/{id}', [PedidosController::class, 'hPedidoproveedor'])->name('hPedidoproveedor');
    });

    Route::prefix('cotizacion')->name('cotizacion.')->middleware('role:cotizacion')->group(function () {
        Route::get('/index', [CotizacionController::class, 'index'])->name('index');
        Route::get('/create', [CotizacionController::class, 'create'])->name('create');
    });

    Route::prefix('otro_si')->name('otro_si.')->middleware('role:otro_si')->group(function () {
        Route::get('/index', [OtrosiController::class, 'index'])->name('index');
        Route::post('/save', [OtrosiController::class, 'save'])->name('save');
        Route::get('/edit/{id}', [OtrosiController::class, 'edit'])->name('edit');
        Route::get('/create', [OtrosiController::class, 'create'])->name('create');
        Route::get('/otroSiPdf/{id}', [OtrosiController::class, 'otroSiPdf'])->name('otroSiPdf');
        Route::post('/sendLinkByEmail', [OtrosiController::class, 'sendLinkByEmail'])->name('sendLinkByEmail');
        Route::post('/saveRefe', [OtrosiController::class, 'saveRefe'])->name('saveRefe');
    });

    Route::prefix('cartera')->name('cartera.')->middleware('role:cartera')->group(function () {
        Route::get('/index/{id}', [CarteraController::class, 'index'])->name('index');
        Route::get('/indexEmpy', [CarteraController::class, 'indexEmpy'])->name('indexEmpy');
        Route::get('/pagosProyecto/{id}', [CarteraController::class, 'pagosProyecto'])->name('pagosProyecto');
        Route::post('/save', [CarteraController::class, 'save'])->name('save');
        Route::get('/reciboPDF/{id}', [CarteraController::class, 'reciboPDF'])->name('reciboPDF');
        Route::get('/certificadoPZPDF/{id}', [CarteraController::class, 'certificadoPZPDF'])->name('certificadoPZPDF');
        Route::delete('/deletePago/{id}', [CarteraController::class, 'deletePago'])->name('deletePago');
        Route::get('/viewDocumento/{id}', [CarteraController::class, 'viewDocumento'])->name('viewDocumento');
        Route::post('/sendRC', [CarteraController::class, 'sendRC'])->name('sendRC');
        Route::post('/selectCobro', [CarteraController::class, 'selectCobro'])->name('selectCobro');
        Route::delete('/deleteOtrosiRefe/{id}', [CarteraController::class, 'deleteOtrosiRefe'])->name('deleteOtrosiRefe');
    });

    Route::prefix('cobro')->name('cobro.')->middleware('role:cobro')->group(function () {
        Route::get('/index', [CobroController::class, 'index'])->name('index');
        Route::post('/sendAcuerdoPago', [CobroController::class, 'sendAcuerdoPago'])->name('sendAcuerdoPago');
        Route::post('/sendNotificacion', [CobroController::class, 'sendNotificacion'])->name('sendNotificacion');
        Route::delete('/deleteCobro/{id}', [CobroController::class, 'deleteCobro'])->name('deleteCobro');
    });

    Route::prefix('solicitud')->name('solicitud.')->middleware('role:solicitud')->group(function () {
        Route::get('/index', [SolicitudController::class, 'index'])->name('index');
        Route::get('/create', [SolicitudController::class, 'create'])->name('create');
        Route::post('/save', [SolicitudController::class, 'save'])->name('save');
        Route::get('/listaSolicitud/{id}', [SolicitudController::class, 'listaSolicitud'])->name('listaSolicitud');
        Route::get('/createDespachoSolicitud/{id}', [SolicitudController::class, 'createDespachoSolicitud'])->name('createDespachoSolicitud');
        Route::get('/createAprobarSolicitud/{id}', [SolicitudController::class, 'createAprobarSolicitud'])->name('createAprobarSolicitud');
        Route::post('/saveSolicitud', [SolicitudController::class, 'saveSolicitud'])->name('saveSolicitud');
        Route::get('/pdfDespacho', [ProyectoController::class, 'pdfDespacho'])->name('pdfDespacho');
        Route::delete('/delete/{id}', [SolicitudController::class, 'delete'])->name('delete');
        Route::get('/PDFCotizacion/{id}', [CotizacionController::class, 'PDFCotizacion'])->name('PDFCotizacion');
        Route::post('/solicitarCotizacion/{id}', [SolicitudController::class, 'solicitarCotizacion'])->name('solicitarCotizacion');
    });


    Route::prefix('configuracion')->name('configuracion.')->middleware('role:configuracion')->group(function () {
        Route::get('/indexValorArea/{año}', [ConfiguracionController::class, 'indexValorArea'])->name('indexValorArea');
        Route::post('/saveValorArea', [ConfiguracionController::class, 'saveValorArea'])->name('saveValorArea');
        Route::get('/listConfigYearModel/{type}/{año}', [ConfiguracionController::class, 'listConfigYearModel'])->name('listConfigYearModel');
        Route::get('/indexPorcentajes/{año}', [ConfiguracionController::class, 'indexPorcentajes'])->name('indexPorcentajes');
        Route::post('/savePorcentajes', [ConfiguracionController::class, 'savePorcentajes'])->name('savePorcentajes');
        //Route::get('/indexAdicionales/{año}', [ConfiguracionController::class, 'indexAdicionales'])->name('indexAdicionales');
        //Route::post('/saveAdicionales', [ConfiguracionController::class, 'saveAdicionales'])->name('saveAdicionales');
    
        Route::get('/indexValorAreaEnchape/{año}', [ConfiguracionController::class, 'indexValorAreaEnchape'])->name('indexValorAreaEnchape');
        Route::post('/saveValorAreaEnchape', [ConfiguracionController::class, 'saveValorAreaEnchape'])->name('saveValorAreaEnchape');
    
    });

    Route::prefix('calendario')->name('calendario.')->middleware('role:calendario')->group(function () {
        Route::get('/index',             [CalendarioController::class, 'index'])->name('index');
        // AJAX
        Route::get('/resumen-anio',  [CalendarioController::class, 'resumenAnio']) ->name('resumenAnio');
        Route::get('/mes-datos',     [CalendarioController::class, 'mesDatos'])    ->name('mesDatos');
        Route::post('/marcar-no-laboral', [CalendarioController::class, 'marcarNoLaboral']) ->name('marcarNoLaboral');
        Route::post('/quitar-no-laboral', [CalendarioController::class, 'quitarNoLaboral']) ->name('quitarNoLaboral');
    });

    Route::prefix('almacen')->name('almacen.')->middleware('role:almacen')->group(function () {
        Route::get('/index', [AlmacenController::class, 'index'])->name('index');
        Route::get('/create', [AlmacenController::class, 'create'])->name('create');
        Route::get('/edit/{id}', [AlmacenController::class, 'edit'])->name('edit');
        Route::post('/save', [AlmacenController::class, 'save'])->name('save');
    });

    Route::prefix('insumos')->name('insumos.')->middleware('role:insumos')->group(function () {
        Route::get('/index', [InsumosController::class, 'index'])->name('index');
        Route::get('/create', [InsumosController::class, 'create'])->name('create');
        Route::get('/edit/{id}', [InsumosController::class, 'edit'])->name('edit');
        Route::post('/save', [InsumosController::class, 'save'])->name('save');
        Route::get('/editStatus/{id}', [InsumosController::class, 'editStatus'])->name('editStatus');
        Route::post('/entregaInsumo', [InsumosController::class, 'entregaInsumo'])->name('entregaInsumo');
        Route::get('/history', [InsumosController::class, 'history'])->name('history');
        Route::get('/historyInsumo', [InsumosController::class, 'historyInsumo'])->name('historyInsumo');
    });

});

require __DIR__.'/auth.php';
