<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Community;
use App\Models\Field;
use App\Models\Material;
use App\Models\Roadmap;
use App\Models\RoadmapStep;
use App\Services\CommunityGroups;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Panel admin web: kelola konten belajar (Bidang, Roadmap + langkah, Materi).
 * Semua perubahan dicatat di audit log.
 */
class AdminContentWebController extends Controller
{
    private const ICONS = ['globe' => 'Globe (web)', 'smartphone' => 'Smartphone (mobile)', 'shield' => 'Perisai (keamanan)', 'brain' => 'Otak (AI & data)', 'palette' => 'Palet (desain)'];

    private const LEVELS = ['beginner' => 'Pemula', 'intermediate' => 'Menengah', 'advanced' => 'Lanjut'];

    private const TYPES = ['article' => 'Artikel', 'video' => 'Video', 'link' => 'Tautan', 'file' => 'Berkas', 'exercise' => 'Latihan', 'project' => 'Proyek'];

    private function log(Request $request, string $event, array $meta): void
    {
        AuditLog::record($event, $request->user()->id, $request, $meta);
    }

    // ================= BIDANG =================
    public function fields()
    {
        return view('admin.content_fields', [
            'fields' => Field::withCount(['users', 'roadmaps', 'materials'])->orderBy('name')->get(),
            'icons' => self::ICONS,
        ]);
    }

    public function fieldStore(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['required', Rule::in(array_keys(self::ICONS))],
        ]);

        $slug = $base = Str::slug($d['name']) ?: 'bidang';
        for ($i = 2; Field::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        $field = DB::transaction(function () use ($d, $slug) {
            $f = Field::create([...$d, 'slug' => $slug, 'is_active' => true]);
            // 1 bidang = 1 komunitas
            Community::create(['field_id' => $f->id, 'name' => 'Komunitas '.$f->name, 'description' => $d['description'] ?? null]);

            return $f;
        });

        try {
            if ($c = Community::where('field_id', $field->id)->first()) {
                CommunityGroups::syncCommunity($c);
            }
        } catch (\Throwable $e) {
            Log::warning('admin.field_group_sync_failed', ['error' => $e->getMessage()]);
        }

        $this->log($request, 'admin.field_created', ['field_id' => $field->id]);

        return back()->with('ok', 'Bidang "'.$field->name.'" dibuat beserta komunitasnya.');
    }

    public function fieldUpdate(Request $request, Field $field)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['required', Rule::in(array_keys(self::ICONS))],
        ]);
        $field->update($d);
        $this->log($request, 'admin.field_updated', ['field_id' => $field->id]);

        return back()->with('ok', 'Bidang diperbarui.');
    }

    /** Bidang tidak dihapus (data pengguna terkait ikut hilang); cukup dinonaktifkan. */
    public function fieldToggle(Request $request, Field $field)
    {
        $field->update(['is_active' => ! $field->is_active]);
        $this->log($request, 'admin.field_toggled', ['field_id' => $field->id, 'is_active' => $field->is_active]);

        return back()->with('ok', 'Bidang '.($field->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    // ================= ROADMAP =================
    public function roadmaps()
    {
        return view('admin.content_roadmaps', [
            'roadmaps' => Roadmap::with('field:id,name')->withCount('steps')->orderBy('field_id')->latest('id')->get(),
            'fields' => Field::orderBy('name')->get(['id', 'name']),
            'levels' => self::LEVELS,
        ]);
    }

    public function roadmapStore(Request $request)
    {
        $d = $request->validate([
            'field_id' => ['required', 'integer', 'exists:fields,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'difficulty_level' => ['required', Rule::in(array_keys(self::LEVELS))],
        ]);
        $r = Roadmap::create([...$d, 'is_published' => $request->boolean('is_published'), 'created_by' => $request->user()->id]);
        $this->log($request, 'admin.roadmap_created', ['roadmap_id' => $r->id]);

        return redirect('/admin/roadmaps/'.$r->id)->with('ok', 'Roadmap dibuat. Tambahkan langkah-langkahnya.');
    }

    public function roadmapShow(Roadmap $roadmap)
    {
        return view('admin.content_roadmap_show', [
            'roadmap' => $roadmap->load('field:id,name'),
            'steps' => $roadmap->steps()->withCount('materials')->orderBy('step_order')->get(),
            'levels' => self::LEVELS,
            'nextOrder' => ($roadmap->steps()->max('step_order') ?? 0) + 1,
        ]);
    }

    public function roadmapUpdate(Request $request, Roadmap $roadmap)
    {
        $d = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'difficulty_level' => ['required', Rule::in(array_keys(self::LEVELS))],
        ]);
        $roadmap->update([...$d, 'is_published' => $request->boolean('is_published')]);
        $this->log($request, 'admin.roadmap_updated', ['roadmap_id' => $roadmap->id]);

        return back()->with('ok', 'Roadmap diperbarui.');
    }

    public function roadmapDestroy(Request $request, Roadmap $roadmap)
    {
        $id = $roadmap->id;
        $roadmap->delete(); // langkah ikut terhapus; materi tetap ada, hanya terlepas dari langkah
        $this->log($request, 'admin.roadmap_deleted', ['roadmap_id' => $id]);

        return redirect('/admin/roadmaps')->with('ok', 'Roadmap dihapus.');
    }

    public function stepStore(Request $request, Roadmap $roadmap)
    {
        $d = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'step_order' => ['nullable', 'integer', 'min:1', Rule::unique('roadmap_steps')->where('roadmap_id', $roadmap->id)],
            'estimated_hours' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);
        $d['step_order'] = $d['step_order'] ?? (($roadmap->steps()->max('step_order') ?? 0) + 1);
        $s = $roadmap->steps()->create($d);
        $this->log($request, 'admin.step_created', ['roadmap_id' => $roadmap->id, 'step_id' => $s->id]);

        return back()->with('ok', 'Langkah ditambahkan.');
    }

    public function stepUpdate(Request $request, RoadmapStep $step)
    {
        $d = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'step_order' => ['required', 'integer', 'min:1', Rule::unique('roadmap_steps')->where('roadmap_id', $step->roadmap_id)->ignore($step->id)],
            'estimated_hours' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);
        $step->update($d);
        $this->log($request, 'admin.step_updated', ['step_id' => $step->id]);

        return back()->with('ok', 'Langkah diperbarui.');
    }

    public function stepDestroy(Request $request, RoadmapStep $step)
    {
        $id = $step->id;
        $step->delete();
        $this->log($request, 'admin.step_deleted', ['step_id' => $id]);

        return back()->with('ok', 'Langkah dihapus. Materi pada langkah itu tetap ada.');
    }

    // ================= MATERI =================
    public function materials(Request $request)
    {
        $q = Material::with(['field:id,name', 'creator:id,name'])
            ->when($request->filled('q'), fn ($x) => $x->where('title', 'like', '%'.$request->q.'%'))
            ->when($request->filled('field_id'), fn ($x) => $x->where('field_id', (int) $request->field_id))
            ->when(in_array($request->source, ['official', 'sharing'], true), fn ($x) => $x->where('source_type', $request->source))
            ->when(in_array($request->status, ['approved', 'pending', 'rejected'], true), fn ($x) => $x->where('moderation_status', $request->status))
            ->latest('id');

        return view('admin.content_materials', [
            'materials' => $q->paginate(20)->withQueryString(),
            'fields' => Field::orderBy('name')->get(['id', 'name']),
            'types' => self::TYPES,
        ]);
    }

    public function materialCreate()
    {
        return $this->materialForm(new Material(['content_type' => 'article', 'moderation_status' => 'approved']));
    }

    public function materialEdit(Material $material)
    {
        return $this->materialForm($material);
    }

    private function materialForm(Material $material)
    {
        return view('admin.content_material_form', [
            'm' => $material,
            'fields' => Field::orderBy('name')->get(['id', 'name']),
            'steps' => RoadmapStep::with('roadmap:id,title,field_id')->orderBy('roadmap_id')->orderBy('step_order')->get(),
            'types' => self::TYPES,
            'maxKb' => config('mindhub.max_attachment_kb', 5120),
        ]);
    }

    private function validateMaterial(Request $request, ?Material $existing = null): array
    {
        $mimes = implode(',', config('mindhub.learning_attachment_mimes', ['pdf', 'png', 'jpg', 'zip', 'txt', 'md']));

        $d = $request->validate([
            'field_id' => ['required', 'integer', 'exists:fields,id'],
            'roadmap_step_id' => ['nullable', 'integer', 'exists:roadmap_steps,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'content_type' => ['required', Rule::in(array_keys(self::TYPES))],
            'external_url' => ['nullable', 'url', 'max:2048', 'required_if:content_type,link,video'],
            'file' => ['nullable', 'file', 'mimes:'.$mimes, 'max:'.config('mindhub.max_attachment_kb', 5120)],
        ]);

        if ($d['content_type'] === 'file' && ! $request->hasFile('file') && ! ($existing?->file_path)) {
            throw ValidationException::withMessages(['file' => 'Jenis "Berkas" membutuhkan berkas yang diunggah.']);
        }

        if (! empty($d['roadmap_step_id'])) {
            $step = RoadmapStep::with('roadmap')->find($d['roadmap_step_id']);
            if (! $step || (int) $step->roadmap->field_id !== (int) $d['field_id']) {
                throw ValidationException::withMessages(['roadmap_step_id' => 'Langkah roadmap harus berasal dari bidang yang sama.']);
            }
        }

        return $d;
    }

    public function materialStore(Request $request)
    {
        $d = $this->validateMaterial($request);
        $visible = $request->boolean('visible');

        $m = Material::create([
            ...collect($d)->except('file')->all(),
            'created_by' => $request->user()->id,
            'source_type' => 'official',
            'moderation_status' => $visible ? 'approved' : 'rejected',
            'published_at' => $visible ? now() : null,
            'file_path' => $request->hasFile('file') ? $request->file('file')->store('materials', 'public') : null,
        ]);
        $this->log($request, 'admin.material_created', ['material_id' => $m->id]);

        return redirect('/admin/materials')->with('ok', 'Materi "'.$m->title.'" ditambahkan.');
    }

    public function materialUpdate(Request $request, Material $material)
    {
        $d = $this->validateMaterial($request, $material);
        $visible = $request->boolean('visible');

        $attrs = collect($d)->except('file')->all();
        if ($material->source_type !== 'official') {
            $attrs['roadmap_step_id'] = null; // materi kiriman pengguna tidak menempel ke roadmap
        }

        if ($request->hasFile('file')) {
            if ($material->file_path) {
                Storage::disk('public')->delete($material->file_path);
            }
            $attrs['file_path'] = $request->file('file')->store('materials', 'public');
        }

        $attrs['moderation_status'] = $visible ? 'approved' : 'rejected';
        $attrs['published_at'] = $visible ? ($material->published_at ?? now()) : $material->published_at;

        $material->update($attrs);
        $this->log($request, 'admin.material_updated', ['material_id' => $material->id]);

        return redirect('/admin/materials')->with('ok', 'Materi diperbarui.');
    }

    public function materialToggle(Request $request, Material $material)
    {
        $show = $material->moderation_status !== 'approved';
        $material->update([
            'moderation_status' => $show ? 'approved' : 'rejected',
            'published_at' => $show ? ($material->published_at ?? now()) : $material->published_at,
        ]);
        $this->log($request, 'admin.material_visibility', ['material_id' => $material->id, 'visible' => $show]);

        return back()->with('ok', $show ? 'Materi ditampilkan.' : 'Materi disembunyikan.');
    }

    public function materialDestroy(Request $request, Material $material)
    {
        $id = $material->id;
        if ($material->file_path) {
            Storage::disk('public')->delete($material->file_path);
        }
        $material->delete();
        $this->log($request, 'admin.material_deleted', ['material_id' => $id]);

        return redirect('/admin/materials')->with('ok', 'Materi dihapus.');
    }
}
