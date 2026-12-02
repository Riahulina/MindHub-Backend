<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\Field;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FieldController extends Controller
{
    public function index()
    {
        return Field::withCount(['users', 'roadmaps', 'materials'])->orderBy('name')->get();
    }

    /** Membuat bidang sekaligus komunitasnya (1 bidang = 1 komunitas). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:100'],
        ]);

        $field = DB::transaction(function () use ($data) {
            $field = Field::create([...$data, 'slug' => Str::slug($data['name']), 'is_active' => true]);
            Community::create([
                'field_id' => $field->id,
                'name' => 'Komunitas ' . $field->name,
                'description' => $data['description'] ?? null,
            ]);

            return $field;
        });

        return response()->json($field, 201);
    }

    public function update(Request $request, Field $field)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $field->update($data);

        return $field;
    }

    public function destroy(Field $field)
    {
        // Nonaktifkan, bukan hapus, agar data pengguna terkait tidak hilang.
        $field->update(['is_active' => false]);

        return response()->noContent();
    }
}
