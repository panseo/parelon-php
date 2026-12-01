<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TagController extends Controller
{
    /**
     * Tagging libero da subito, come deciso: nessuna tassonomia esterna
     * nell'MVP, qualsiasi membro dell'area può aggiungere parole chiave.
     */
    public function store(Request $request, Issue $issue): RedirectResponse
    {
        if (! $issue->area->members()->where('member_id', auth()->id())->exists()) {
            abort(403, 'Devi essere membro di questa area.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
        ]);

        $tag = Tag::firstOrCreate(['name' => Str::lower(trim($data['name']))]);

        $issue->tags()->syncWithoutDetaching($tag->id);

        return redirect()->route('issues.show', $issue)->with('status', 'tag-added');
    }

    public function destroy(Issue $issue, Tag $tag): RedirectResponse
    {
        if (! $issue->area->members()->where('member_id', auth()->id())->exists()) {
            abort(403, 'Devi essere membro di questa area.');
        }

        $issue->tags()->detach($tag->id);

        return redirect()->route('issues.show', $issue)->with('status', 'tag-removed');
    }
}
