<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Field;
use Illuminate\Http\Request;

/**
 * Bidang yang dipilih User (Class & Roadmap).
 * PENTING: memilih bidang TIDAK otomatis membuat User menjadi anggota komunitas.
 */
class UserFieldController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->fields()->where('is_active', true)->get();
    }

    /** Pilih satu atau beberapa bidang sekaligus. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'field_ids' => ['required', 'array', 'min:1'],
            'field_ids.*' => ['integer', 'exists:fields,id'],
        ]);

        $valid = Field::whereIn('id', $data['field_ids'])->where('is_active', true)->pluck('id');

        $syncData = $valid->mapWithKeys(fn ($id) => [$id => ['selected_at' => now()]])->all();
        $request->user()->fields()->syncWithoutDetaching($syncData);

        return response()->json($request->user()->fields()->get(), 201);
    }

    public function destroy(Request $request, Field $field)
    {
        $request->user()->fields()->detach($field->id);

        return response()->json(['message' => 'Bidang dihapus dari Class & Roadmap.']);
    }
}
