<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DocumentEvent;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(): View
    {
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

        /** @var Collection<int, array> $events */
        $events = $manual->concat($documents)->sortByDesc('created_at')->take(200)->values();

        return view('dashboard.partials.roles.admin.actividad', compact('events'));
    }
}
