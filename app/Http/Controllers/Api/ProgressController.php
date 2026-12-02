<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LearningActivity;
use App\Models\Material;
use App\Models\UserMaterialProgress;
use App\Services\BadgeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProgressController extends Controller
{
    /** Ubah status satu materi. user_id selalu dari token -> progress User lain aman. */
    public function update(Request $request, Material $material)
    {
        abort_unless($material->moderation_status === 'approved', 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['not_started', 'in_progress', 'completed'])],
        ]);

        $user = $request->user();

        $progress = UserMaterialProgress::firstOrNew([
            'user_id' => $user->id,
            'material_id' => $material->id,
        ]);

        $alreadyCompleted = $progress->exists && $progress->status === 'completed';

        $progress->status = $data['status'];
        $progress->started_at ??= $data['status'] === 'not_started' ? null : now();
        $progress->completed_at = $data['status'] === 'completed' ? ($progress->completed_at ?? now()) : null;
        $progress->save();

        // Aktivitas dicatat hanya jika benar-benar diselesaikan
        if ($data['status'] === 'completed' && ! $alreadyCompleted) {
            LearningActivity::create([
                'user_id' => $user->id,
                'field_id' => $material->field_id,
                'material_id' => $material->id,
                'activity_type' => 'material_completed',
                'activity_reference_id' => $material->id,
            ]);

            // Badge hanya diberikan sekali, saat materi pertama kali selesai.
            BadgeService::onMaterialCompleted($user->id, $material->id);
        }

        return $progress;
    }

    /**
     * Ringkasan progress PER BIDANG (tidak dicampur antarbidang).
     * Rumus sementara (belum final di dokumen):
     *   materi resmi yang selesai / total materi resmi di bidang itu x 100%
     */
    public function summary(Request $request)
    {
        $user = $request->user();

        return $user->fields()->where('fields.is_active', true)->get()->map(function ($field) use ($user) {
            $total = Material::official()->approved()->where('field_id', $field->id)->count();

            $completed = UserMaterialProgress::where('user_id', $user->id)
                ->where('status', 'completed')
                ->whereHas('material', fn($q) => $q->official()->approved()->where('field_id', $field->id))
                ->count();

            return [
                'field_id' => $field->id,
                'field_name' => $field->name,
                'total_materials' => $total,
                'completed_materials' => $completed,
                'percentage' => $total > 0 ? round($completed / $total * 100, 1) : 0,
            ];
        });
    }

    public function history(Request $request)
    {
        return $request->user()->learningActivities()
            ->with('field:id,name', 'material:id,title')
            ->latest('activity_at')
            ->paginate(30);
    }
}
