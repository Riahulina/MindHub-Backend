<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Moderasi materi sharing + menempelkan materi ke tahap roadmap. */
class MaterialModerationController extends Controller
{
    public function pending()
    {
        return Material::where('moderation_status', 'pending')->with('creator:id,name', 'field:id,name')->latest()->paginate(25);
    }

    public function update(Request $request, Material $material)
    {
        $data = $request->validate([
            'moderation_status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected'])],
            'roadmap_step_id' => ['nullable', 'integer', 'exists:roadmap_steps,id'],
        ]);

        if (($data['moderation_status'] ?? null) === 'approved' && ! $material->published_at) {
            $data['published_at'] = now();
        }

        $material->update($data);

        return $material;
    }
}
