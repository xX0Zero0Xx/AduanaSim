<?php

namespace App\Http\Controllers\Capturista;

use App\Http\Controllers\Controller;
use App\Services\ValidadorIa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ValidadorController extends Controller
{
    public function __invoke(Request $request, ValidadorIa $ia): RedirectResponse
    {
        $request->validate([
            'tipo' => 'required|in:pedimento,cove,doda',
            'archivo' => 'required|file|mimetypes:application/pdf|max:5120',
        ]);
        $resultado = $ia->revisar($request->input('tipo'), [
            'inlineData' => ['mimeType' => 'application/pdf', 'data' => base64_encode($request->file('archivo')->get())],
        ]);

        return redirect()->route('dashboard', ['tab' => 'modulo-ia'])->with('dictamen', $resultado);
    }
}
