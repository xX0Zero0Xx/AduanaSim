<?php

use App\Http\Controllers\Agente\DepartamentoController;
use App\Http\Controllers\Agente\RevisionController;
use App\Http\Controllers\Agente\UsuarioController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\AiDocumentController;
use App\Http\Controllers\Capturista\CoveController;
use App\Http\Controllers\Capturista\DodaController;
use App\Http\Controllers\Capturista\HistorialController;
use App\Http\Controllers\Capturista\PedimentoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Models\Cove;
use App\Models\Departamento;
use App\Models\Doda;
use App\Models\Pedimento;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\DocumentEvent;
use App\Models\ModuleSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        $stats = null;
        $historialItems = collect();

        if ($user->isCapturista()) {
            $stats = [
                'borradores' => Pedimento::visiblesPara($user)->where('estatus', 'borrador')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'borrador')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'borrador')->count(),
                'enviados' => Pedimento::visiblesPara($user)->where('estatus', 'enviado')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'enviado')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'enviado')->count(),
                'validados' => Pedimento::visiblesPara($user)->where('estatus', 'validado')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'validado')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'validado')->count(),
            ];

            // Historial unificado (misma pestaña del panel)
            Pedimento::visiblesPara($user)->latest()->limit(40)->get()->each(function ($doc) use ($historialItems) {
                $historialItems->push([
                    'tipo' => 'Pedimento',
                    'folio' => $doc->folio,
                    'estatus' => $doc->estatus,
                    'etiqueta' => $doc->etiquetaEstatus(),
                    'fecha' => $doc->updated_at,
                    'url' => route('capturista.pedimentos.show', $doc),
                    'extra' => $doc->nombre_operador,
                ]);
            });
            Cove::visiblesPara($user)->latest()->limit(40)->get()->each(function ($doc) use ($historialItems) {
                $historialItems->push([
                    'tipo' => 'COVE',
                    'folio' => $doc->folio,
                    'estatus' => $doc->estatus,
                    'etiqueta' => $doc->etiquetaEstatus(),
                    'fecha' => $doc->updated_at,
                    'url' => route('capturista.coves.show', $doc),
                    'extra' => $doc->emisor_nombre,
                ]);
            });
            Doda::visiblesPara($user)->latest()->limit(40)->get()->each(function ($doc) use ($historialItems) {
                $historialItems->push([
                    'tipo' => 'DODA',
                    'folio' => $doc->folio,
                    'estatus' => $doc->estatus,
                    'etiqueta' => $doc->etiquetaEstatus(),
                    'fecha' => $doc->updated_at,
                    'url' => route('capturista.dodas.show', $doc),
                    'extra' => $doc->transporte_identificacion ?? null,
                ]);
            });
            $historialItems = $historialItems->sortByDesc(fn ($i) => $i['fecha'])->values();

        }

        $capturistaPedimentos = $user->isCapturista()
            ? Pedimento::where('user_id', $user->id)->where('estatus', 'enviado')->latest()->get(['id', 'folio', 'tipo'])
            : collect();
        $capturistaAiDocuments = $user->isCapturista()
            ? \App\Models\AiDocument::with('pedimento:id,folio')->where('user_id', $user->id)->latest()->limit(20)->get()
            : collect();

        $moduleSettings = [
            'cove' => ModuleSetting::enabled('cove'),
            'doda' => ModuleSetting::enabled('doda'),
        ];
        $pedimentoCompletado = $user->isCapturista()
            && Pedimento::where('user_id', $user->id)->where('estatus', 'validado')->exists();
        $catalogFiles = collect(File::files(base_path('Documentacion')))
            ->filter(fn ($file) => strtolower($file->getExtension()) === 'pdf')
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'path' => $file->getFilename(),
                'url' => route('admin.catalogos.show', ['filename' => $file->getFilename()]),
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $adminEvents = collect();
        if ($user->isAdmin()) {
            $manual = ActivityLog::with('user')->latest()->limit(150)->get()->map(fn ($event) => [
                'user' => $event->user?->name ?? 'Usuario eliminado',
                'action' => $event->action,
                'module' => $event->module,
                'description' => $event->description,
                'created_at' => $event->created_at,
            ]);
            $documents = DocumentEvent::with('user')->latest()->limit(150)->get()->map(fn ($event) => [
                'user' => $event->user?->name ?? 'Usuario eliminado',
                'action' => $event->action,
                'module' => strtoupper($event->document_type),
                'description' => $event->document_type.' · '.$event->action.' · documento #'.$event->document_id
                    .($event->from_status || $event->to_status ? ' · '.($event->from_status ?? '—').' → '.($event->to_status ?? '—') : '')
                    .($event->observations ? ' · '.$event->observations : ''),
                'created_at' => $event->created_at,
            ]);
            $adminEvents = $manual->concat($documents)->sortByDesc('created_at')->take(200)->values();
        }

        $agentHistorial = collect();
        $agentDepartamentos = collect();
        $agentCapturistas = collect();
        if ($user->isAgente() || $user->isAdmin()) {
            $agentStats = [
                'pendientes' => Pedimento::visiblesPara($user)->where('estatus', 'enviado')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'enviado')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'enviado')->count(),
                'validados' => Pedimento::visiblesPara($user)->where('estatus', 'validado')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'validado')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'validado')->count(),
                'devueltos' => Pedimento::visiblesPara($user)->where('estatus', 'devuelto')->count()
                    + Cove::visiblesPara($user)->where('estatus', 'devuelto')->count()
                    + Doda::visiblesPara($user)->where('estatus', 'devuelto')->count(),
            ];

            // Historial rápido (solo validado / devuelto) para la pestaña del panel
            $pushHist = function ($docs, string $label, string $key) use ($agentHistorial) {
                foreach ($docs as $doc) {
                    $dept = $doc->user?->departamento;
                    $agentHistorial->push([
                        'tipo' => $label,
                        'folio' => $doc->folio,
                        'estatus' => $doc->estatus,
                        'etiqueta' => $doc->etiquetaEstatus(),
                        'capturista' => $doc->user->name ?? '—',
                        'departamento' => $dept->clave ?? '—',
                        'url' => route('agente.revisiones.show', [$key, $doc->id]),
                        'fecha' => $doc->updated_at,
                    ]);
                }
            };
            $userWith = method_exists(User::class, 'departamento') && Schema::hasColumn('users', 'departamento_id')
                ? ['user.departamento']
                : ['user'];
            $pushHist(Pedimento::visiblesPara($user)->with($userWith)->whereIn('estatus', ['validado', 'devuelto'])->latest()->limit(30)->get(), 'Pedimento', 'pedimento');
            $pushHist(Cove::visiblesPara($user)->with($userWith)->whereIn('estatus', ['validado', 'devuelto'])->latest()->limit(30)->get(), 'COVE', 'cove');
            $pushHist(Doda::visiblesPara($user)->with($userWith)->whereIn('estatus', ['validado', 'devuelto'])->latest()->limit(30)->get(), 'DODA', 'doda');
            $agentHistorial = $agentHistorial->sortByDesc(fn ($i) => $i['fecha'])->values()->take(40);
            $agentDepartamentos = Departamento::where('activo', true)
                ->when(! $user->isAdmin(), fn ($q) => $q->where('agente_id', $user->id))
                ->orderBy('clave')
                ->get();
            $agentCapturistas = User::where('rol', 'capturista')
                ->when(! $user->isAdmin(), fn ($q) => $q->where('agente_id', $user->id))
                ->with('departamento')
                ->withCount(['pedimentos as pedimentos_por_validar' => fn ($q) => $q->where('estatus', 'enviado')])
                ->orderBy('name')
                ->get();
        } else {
            $agentStats = null;
        }

        return view('dashboard', [
            'user' => $user,
            'registeredUserCount' => $user->isAdmin() ? User::query()->count() : null,
            'stats' => $stats,
            'historialItems' => $historialItems,
            'agentStats' => $agentStats ?? null,
            'agentHistorial' => $agentHistorial ?? collect(),
            'agentDepartamentos' => $agentDepartamentos ?? collect(),
            'moduleSettings' => $moduleSettings,
            'catalogFiles' => $catalogFiles,
            'adminEvents' => $adminEvents,
            'pedimentoCompletado' => $pedimentoCompletado,
            'capturistaPedimentos' => $capturistaPedimentos,
            'capturistaAiDocuments' => $capturistaAiDocuments,
            'agentCapturistas' => $agentCapturistas,
        ]);
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::patch('/modulos/{module}', [ModuleController::class, 'update'])->name('modulos.update');
        Route::get('/catalogos/pdf/{filename}', [CatalogController::class, 'show'])->where('filename', '.*')->name('catalogos.show');
        Route::get('/catalogos', [CatalogController::class, 'index'])->name('catalogos.index');
        Route::get('/actividad', [ActivityController::class, 'index'])->name('actividad.index');
        Route::post('/usuarios', [UserController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UserController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{usuario}/suspend', [UserController::class, 'suspend'])->name('usuarios.suspend');
        Route::patch('/usuarios/{usuario}/activate', [UserController::class, 'activate'])->name('usuarios.activate');
        Route::delete('/usuarios/{usuario}', [UserController::class, 'destroy'])->name('usuarios.destroy');
    });

    // Agente — revisión y organización
    Route::middleware('role:agente,admin')->prefix('agente')->name('agente.')->group(function () {
        Route::get('/revisiones/{bandeja}', [RevisionController::class, 'index'])
            ->whereIn('bandeja', ['pendientes', 'validados', 'devueltos', 'historial'])
            ->name('revisiones.index');
        Route::get('/revisiones', fn () => redirect()->route('agente.revisiones.index', 'pendientes'));
        Route::get('/documento/{tipo}/{id}', [RevisionController::class, 'show'])
            ->whereIn('tipo', ['pedimento', 'cove', 'doda'])
            ->name('revisiones.show');
        Route::post('/documento/{tipo}/{id}/validar', [RevisionController::class, 'validar'])
            ->whereIn('tipo', ['pedimento', 'cove', 'doda'])
            ->name('revisiones.validar');
        Route::post('/documento/{tipo}/{id}/devolver', [RevisionController::class, 'devolver'])
            ->whereIn('tipo', ['pedimento', 'cove', 'doda'])
            ->name('revisiones.devolver');

        // Usuarios capturista + departamentos
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
        Route::post('/departamentos', [DepartamentoController::class, 'store'])->name('departamentos.store');
        Route::put('/departamentos/{departamento}', [DepartamentoController::class, 'update'])->name('departamentos.update');
        Route::delete('/departamentos/{departamento}', [DepartamentoController::class, 'destroy'])->name('departamentos.destroy');
        Route::get('/usuarios/{usuario}', [AiDocumentController::class, 'history'])->name('usuarios.show');
        Route::post('/validaciones/{aiDocument}/analizar', [AiDocumentController::class, 'analyze'])->name('validaciones.analyze');
        Route::get('/validaciones/{aiDocument}/archivo', [AiDocumentController::class, 'file'])->name('validaciones.file');
    });

    // Capturista (+ admin/agente para supervisión)
    Route::middleware('role:capturista,admin')->prefix('capturista')->name('capturista.')->group(function () {
        Route::get('pedimentos/lookup', [PedimentoController::class, 'lookup'])->name('pedimentos.lookup');
        Route::resource('pedimentos', PedimentoController::class);
        Route::post('pedimentos/{pedimento}/enviar', [PedimentoController::class, 'enviar'])->name('pedimentos.enviar');
        Route::get('pedimentos/{pedimento}/pdf/{formato?}', [PedimentoController::class, 'pdf'])->name('pedimentos.pdf');
        Route::middleware('module:cove')->group(function () {
            Route::get('coves/{cove}/pdf', [CoveController::class, 'pdf'])->name('coves.pdf');
            Route::resource('coves', CoveController::class);
            Route::post('coves/{cove}/enviar', [CoveController::class, 'enviar'])->name('coves.enviar');
        });

        Route::middleware('module:doda')->group(function () {
            Route::get('dodas/{doda}/pdf', [DodaController::class, 'pdf'])->name('dodas.pdf');
            Route::resource('dodas', DodaController::class);
            Route::post('dodas/{doda}/enviar', [DodaController::class, 'enviar'])->name('dodas.enviar');
        });

        Route::get('historial', [HistorialController::class, 'index'])->name('historial.index');
        Route::post('validador-ia', [AiDocumentController::class, 'store'])->name('validador-ia.store');
    });
});

require __DIR__.'/auth.php';
