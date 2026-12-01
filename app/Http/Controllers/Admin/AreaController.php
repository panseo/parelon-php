<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Member;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function create(Unit $unit): View
    {
        return view('admin.areas.create', ['unit' => $unit]);
    }

    public function store(Request $request, Unit $unit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'quorum_percent' => ['required', 'numeric', 'min:5', 'max:20'],
        ]);

        $area = $unit->areas()->create($data);

        return redirect()->route('admin.areas.show', $area)->with('status', 'area-created');
    }

    public function show(Area $area): View
    {
        return view('admin.areas.show', [
            'area' => $area->load(['unit', 'members']),
        ]);
    }

    public function edit(Area $area): View
    {
        return view('admin.areas.edit', ['area' => $area]);
    }

    public function update(Request $request, Area $area): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'quorum_percent' => ['required', 'numeric', 'min:5', 'max:20'],
        ]);

        $area->update($data);

        return redirect()->route('admin.areas.show', $area)->with('status', 'area-updated');
    }

    public function destroy(Area $area): RedirectResponse
    {
        $unit = $area->unit;
        $area->delete();

        return redirect()->route('admin.units.show', $unit)->with('status', 'area-deleted');
    }

    public function addMember(Request $request, Area $area): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:members,email'],
        ]);

        $member = Member::where('email', $data['email'])->firstOrFail();

        $area->members()->syncWithoutDetaching([
            $member->id => ['joined_at' => now()],
        ]);

        return redirect()->route('admin.areas.show', $area)->with('status', 'member-added');
    }

    public function removeMember(Area $area, Member $member): RedirectResponse
    {
        $area->members()->detach($member->id);

        return redirect()->route('admin.areas.show', $area)->with('status', 'member-removed');
    }
}
