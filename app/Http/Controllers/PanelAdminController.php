<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class PanelAdminController extends Controller
{
    public const CATALOGOS = [
        'aduanas' => 'Aduanas', 'claves_pedimento' => 'Claves de pedimento',
        'medios_transporte' => 'Medios de transporte', 'paises' => 'Países',
        'monedas' => 'Monedas', 'metodos_valoracion' => 'Métodos de valoración',
        'contribuciones' => 'Contribuciones', 'formas_pago' => 'Formas de pago',
        'incoterms' => 'Incoterms', 'destinos' => 'Destinos', 'regimenes' => 'Regímenes',
        'tipos_tasa' => 'Tipos de tasa', 'contenedores' => 'Contenedores',
        'sustancias_peligrosas' => 'Sustancias peligrosas', 'identificadores' => 'Identificadores',
        'restricciones' => 'Restricciones',
    ];

    public function modulo(Request $request, string $modulo): RedirectResponse
    {
        $request->validate(['activo' => 'required|boolean']);
        DB::table('acceso_modulos')->where('modulo', $modulo)->update(['activo' => $request->boolean('activo')]);

        return redirect()->route('dashboard', ['tab' => 'modulos'])->with('status', strtoupper($modulo).' actualizado.');
    }

    public function catalogo(string $catalogo): Response
    {
        abort_unless(isset(self::CATALOGOS[$catalogo]), 404);
        $tabla = 'cat_'.$catalogo;
        $columnas = array_diff(Schema::getColumnListing($tabla), ['id', 'created_at', 'updated_at']);
        return Pdf::loadView('pdf.catalogo', [
            'titulo' => self::CATALOGOS[$catalogo], 'columnas' => $columnas,
            'registros' => DB::table($tabla)->orderBy('id')->get($columnas),
        ])->setPaper('letter', 'landscape')->stream($catalogo.'.pdf');
    }
}
