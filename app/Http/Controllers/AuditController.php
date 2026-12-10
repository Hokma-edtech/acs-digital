<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Models\AuditEvent;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request, AuditLogger $audit)
    {
        $this->authorize('audit.view');
        $audit->record('audit.viewed');

        $events = AuditEvent::with('user')
            ->when($request->query('outcome'), fn ($q, $v) => $q->where('outcome', $v))
            ->when($request->query('action'), fn ($q, $v) => $q->where('action', 'like', "$v%"))
            ->orderByDesc('id')->paginate(50)->withQueryString();

        return view('audit.index', ['events' => $events, 'brokenAt' => $request->boolean('verify') ? ($audit->verify() ?? 0) : null]);
    }
}
