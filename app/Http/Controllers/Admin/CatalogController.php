<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        $directory = base_path('Documentacion');
        $files = collect(File::allFiles($directory))
            ->filter(fn ($file) => strtolower($file->getExtension()) === 'pdf')
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'path' => str_replace('\\', '/', $file->getRelativePathname()),
                'url' => route('admin.catalogos.show', ['filename' => rawurlencode(str_replace('\\', '/', $file->getRelativePathname()))]),
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('dashboard.partials.roles.admin.catalogos', compact('files'));
    }

    public function show(string $filename): Response
    {
        $directory = realpath(base_path('Documentacion'));
        abort_unless($directory, 404);
        $path = realpath($directory.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $filename));
        abort_unless($path && str_starts_with($path, $directory.DIRECTORY_SEPARATOR) && is_file($path) && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf', 404);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
