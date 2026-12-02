<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\PortfolioEntry;
use App\Models\PortfolioProject;
use App\Models\UserBadge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortfolioController extends Controller
{
    private function sourceModel(string $source): string
    {
        return ['badge' => UserBadge::class, 'certificate' => Certificate::class, 'project' => PortfolioProject::class][$source];
    }

    private function describe(string $source, $m): array
    {
        return match ($source) {
            'badge' => ['title' => $m->title, 'subtitle' => $m->description, 'date' => optional($m->awarded_at)->toDateString()],
            'certificate' => ['title' => $m->title, 'subtitle' => $m->issuer, 'date' => optional($m->issued_at)->toDateString()],
            default => ['title' => $m->title, 'subtitle' => $m->description, 'date' => optional($m->created_at)->toDateString()],
        };
    }

    /** Portofolio saya: hanya item yang saya pilih. */
    public function index(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        $out = [];
        foreach (PortfolioEntry::where('user_id', $uid)->latest()->get() as $e) {
            $m = $this->sourceModel($e->source)::where('user_id', $uid)->find($e->source_id);
            if (! $m) {
                continue; // sumbernya sudah dihapus
            }
            $out[] = ['id' => $e->id, 'source' => $e->source, 'source_id' => $e->source_id, 'is_public' => $e->is_public] + $this->describe($e->source, $m);
        }

        return response()->json(['data' => $out]);
    }

    /** Rekomendasi: milik saya yang BELUM ada di portofolio. Sistem hanya menyarankan. */
    public function recommendations(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        $taken = PortfolioEntry::where('user_id', $uid)->get()->groupBy('source')->map(fn ($g) => $g->pluck('source_id')->all());

        $out = [];
        foreach (['badge', 'certificate', 'project'] as $source) {
            $items = $this->sourceModel($source)::where('user_id', $uid)
                ->whereNotIn('id', $taken[$source] ?? [])->latest('id')->limit(30)->get();
            foreach ($items as $m) {
                $out[] = ['source' => $source, 'source_id' => $m->id] + $this->describe($source, $m);
            }
        }

        return response()->json(['data' => $out]);
    }

    public function badges(Request $request): JsonResponse
    {
        $rows = UserBadge::where('user_id', $request->user()->id)->latest('awarded_at')->get()
            ->map(fn ($b) => ['id' => $b->id, 'code' => $b->code, 'title' => $b->title, 'description' => $b->description, 'awarded_at' => $b->awarded_at?->toIso8601String()]);

        return response()->json(['data' => $rows]);
    }

    /** Tambah ke portofolio. Hanya boleh item milik sendiri. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'source' => ['required', 'in:badge,certificate,project'],
            'source_id' => ['required', 'integer'],
            'is_public' => ['sometimes', 'boolean'],
        ]);
        $uid = $request->user()->id;

        abort_unless($this->sourceModel($data['source'])::where('user_id', $uid)->whereKey($data['source_id'])->exists(), 404, 'Item tidak ditemukan.');

        $e = PortfolioEntry::firstOrCreate(
            ['user_id' => $uid, 'source' => $data['source'], 'source_id' => $data['source_id']],
            ['is_public' => $data['is_public'] ?? false],
        );

        return response()->json(['id' => $e->id, 'is_public' => $e->is_public], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['is_public' => ['required', 'boolean']]);
        $e = PortfolioEntry::where('user_id', $request->user()->id)->findOrFail($id);
        $e->update(['is_public' => $data['is_public']]);

        return response()->json(['id' => $e->id, 'is_public' => $e->is_public]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        PortfolioEntry::where('user_id', $request->user()->id)->findOrFail($id)->delete();

        return response()->json(['ok' => true]);
    }
}
