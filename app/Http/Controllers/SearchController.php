<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->get('q', ''));

        $issues = $query === ''
            ? collect()
            : Issue::query()
                ->select('issues.*')
                ->selectRaw('ts_rank(search_vector, websearch_to_tsquery(\'italian\', ?)) as rank', [$query])
                ->whereRaw('search_vector @@ websearch_to_tsquery(\'italian\', ?)', [$query])
                ->orderByDesc('rank')
                ->with('area', 'tags')
                ->limit(50)
                ->get();

        return view('search.index', [
            'query' => $query,
            'issues' => $issues,
        ]);
    }
}
