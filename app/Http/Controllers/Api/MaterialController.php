<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Materi Class & Roadmap.
 *  - Materi resmi (source_type=official, terhubung ke roadmap_step) hanya dibuat Admin
 *    (lihat Admin\MaterialController bila ingin dipisah; di sini cukup lewat store()).
 *  - Materi sharing dibuat semua User.
 */
class MaterialController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'field_id' => ['nullable', 'integer', 'exists:fields,id'],
            'roadmap_step_id' => ['nullable', 'integer', 'exists:roadmap_steps,id'],
            'source_type' => ['nullable', Rule::in(['official', 'sharing'])],
        ]);

        return Material::approved()
            ->with('creator:id,name')
            ->when($f['field_id'] ?? null, fn ($q, $v) => $q->where('field_id', $v))
            ->when($f['roadmap_step_id'] ?? null, fn ($q, $v) => $q->where('roadmap_step_id', $v))
            ->when($f['source_type'] ?? null, fn ($q, $v) => $q->where('source_type', $v))
            ->latest('published_at')
            ->paginate(20);
    }

    public function show(Request $request, Material $material)
    {
        $this->authorizeView($request, $material);

        return $material->load(['creator:id,name', 'step:id,title,roadmap_id']);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'field_id' => ['required', 'integer', 'exists:fields,id'],
            'roadmap_step_id' => ['nullable', 'integer', 'exists:roadmap_steps,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'content_type' => ['required', Rule::in(['article', 'video', 'link', 'file', 'exercise', 'project'])],
            'external_url' => ['nullable', 'url', 'max:2048', 'required_if:content_type,link,video'],
            'file' => ['nullable', 'file', 'mimes:' . implode(',', config('mindhub.learning_attachment_mimes')), 'max:' . config('mindhub.max_attachment_kb')],
        ]);

        // Hanya Admin yang boleh membuat materi resmi / menempelkan ke roadmap_step.
        $isOfficial = $user->isAdmin();
        if (! $isOfficial) {
            $data['roadmap_step_id'] = null;
        }

        $needsModeration = ! $isOfficial && config('mindhub.require_moderation');

        $material = Material::create([
            ...collect($data)->except('file')->all(),
            'created_by' => $user->id,
            'source_type' => $isOfficial ? 'official' : 'sharing',
            'moderation_status' => $needsModeration ? 'pending' : 'approved',
            'published_at' => $needsModeration ? null : now(),
            'file_path' => $request->hasFile('file') ? $request->file('file')->store('materials', 'public') : null,
        ]);

        return response()->json($material, 201);
    }

    public function update(Request $request, Material $material)
    {
        $this->authorizeOwnerOrAdmin($request, $material);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'external_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $material->update($data);

        return $material;
    }

    public function destroy(Request $request, Material $material)
    {
        $this->authorizeOwnerOrAdmin($request, $material);

        if ($material->file_path) {
            Storage::disk('public')->delete($material->file_path);
        }
        $material->delete();

        return response()->noContent();
    }

    private function authorizeOwnerOrAdmin(Request $request, Material $material): void
    {
        $u = $request->user();
        abort_unless($u->isAdmin() || $material->created_by === $u->id, 403, 'Kamu bukan pemilik materi ini.');
    }

    private function authorizeView(Request $request, Material $material): void
    {
        $u = $request->user();
        if ($material->moderation_status !== 'approved') {
            abort_unless($u->isAdmin() || $material->created_by === $u->id, 404);
        }
    }
}
