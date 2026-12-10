<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Models\Insurer;
use Illuminate\Http\Request;

class InsurerController extends Controller
{
    public function index()
    {
        $this->authorize('insurers.view');

        return view('insurers.index', ['insurers' => Insurer::withCount('policies')->orderBy('name')->get()]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $this->authorize('insurers.manage');
        $insurer = Insurer::create($request->validate([
            'code' => 'required|string|max:30|unique:insurers,code',
            'name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:50',
        ]));
        $audit->record('insurer.created', $insurer, after: $insurer->only(['code', 'name']));

        return back()->with('status', "Compagnie {$insurer->name} ajoutée.");
    }
}
