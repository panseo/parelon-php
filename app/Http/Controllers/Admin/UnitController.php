<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(): View
    {
        return view('admin.units.index', [
            'units' => Unit::withCount('areas')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.units.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $unit = Unit::create($data);

        return redirect()->route('admin.units.show', $unit)->with('status', 'unit-created');
    }

    public function show(Unit $unit): View
    {
        return view('admin.units.show', [
            'unit' => $unit->load('areas'),
        ]);
    }

    public function edit(Unit $unit): View
    {
        return view('admin.units.edit', ['unit' => $unit]);
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $unit->update($data);

        return redirect()->route('admin.units.show', $unit)->with('status', 'unit-updated');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        $unit->delete();

        return redirect()->route('admin.units.index')->with('status', 'unit-deleted');
    }
}
