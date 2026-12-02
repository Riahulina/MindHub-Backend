<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Roadmap;
use App\Models\RoadmapStep;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoadmapController extends Controller
{
    public function index()
    {
        return Roadmap::with('field:id,name')->withCount('steps')->latest()->paginate(25);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'field_id' => ['required', 'integer', 'exists:fields,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'difficulty_level' => ['required', Rule::in(['beginner', 'intermediate', 'advanced'])],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $roadmap = Roadmap::create([...$data, 'created_by' => $request->user()->id]);

        return response()->json($roadmap, 201);
    }

    public function update(Request $request, Roadmap $roadmap)
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'difficulty_level' => ['sometimes', Rule::in(['beginner', 'intermediate', 'advanced'])],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $roadmap->update($data);

        return $roadmap;
    }

    public function destroy(Roadmap $roadmap)
    {
        $roadmap->delete();

        return response()->noContent();
    }

    // ---- tahapan (steps) ----
    public function storeStep(Request $request, Roadmap $roadmap)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'step_order' => ['required', 'integer', 'min:1', Rule::unique('roadmap_steps')->where('roadmap_id', $roadmap->id)],
            'estimated_hours' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        return response()->json($roadmap->steps()->create($data), 201);
    }

    public function updateStep(Request $request, RoadmapStep $step)
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'step_order' => ['sometimes', 'integer', 'min:1', Rule::unique('roadmap_steps')->where('roadmap_id', $step->roadmap_id)->ignore($step->id)],
            'estimated_hours' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        $step->update($data);

        return $step;
    }

    public function destroyStep(RoadmapStep $step)
    {
        $step->delete();

        return response()->noContent();
    }
}
