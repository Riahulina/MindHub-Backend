<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Field;
use Illuminate\Http\Request;

class FieldController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        return Field::where('is_active', true)
            ->withCount('users')
            ->withExists(['users as is_selected' => fn ($q) => $q->where('users.id', $userId)])
            ->orderBy('name')
            ->get();
    }

    public function show(Field $field)
    {
        abort_unless($field->is_active, 404);

        return $field->load([
            'roadmaps' => fn ($q) => $q->where('is_published', true),
            'communities' => fn ($q) => $q->where('is_active', true),
        ]);
    }
}
