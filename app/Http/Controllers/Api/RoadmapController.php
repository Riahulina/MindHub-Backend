<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Roadmap;
use Illuminate\Http\Request;

class RoadmapController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['field_id' => ['nullable', 'integer', 'exists:fields,id']]);

        return Roadmap::where('is_published', true)
            ->when($data['field_id'] ?? null, fn ($q, $id) => $q->where('field_id', $id))
            ->withCount('steps')
            ->orderBy('difficulty_level')
            ->get();
    }

    /** Roadmap + tahapan + materi per tahap + status progress milik user yang login. */
    public function show(Request $request, Roadmap $roadmap)
    {
        abort_unless($roadmap->is_published, 404);
        $userId = $request->user()->id;

        $roadmap->load([
            'field:id,name,slug',
            'steps.materials' => fn ($q) => $q->approved()
                ->with(['progress' => fn ($p) => $p->where('user_id', $userId)]),
        ]);

        return $roadmap;
    }
}
