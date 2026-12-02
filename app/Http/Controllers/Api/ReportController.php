<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /** target_type => model class. Harus sama dengan morph map di AppServiceProvider. */
    private const TARGETS = [
        'post' => \App\Models\Post::class,
        'comment' => \App\Models\Comment::class,
        'learning_post' => \App\Models\LearningPost::class,
        'message' => \App\Models\Message::class,
        'user' => \App\Models\User::class,
    ];

    public function store(Request $request)
    {
        $data = $request->validate([
            'target_type' => ['required', Rule::in(array_keys(self::TARGETS))],
            'target_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $model = self::TARGETS[$data['target_type']];
        abort_unless($model::whereKey($data['target_id'])->exists(), 404, 'Konten yang dilaporkan tidak ditemukan.');

        // Pelapor pesan harus peserta percakapan tsb (kalau tidak, orang bisa "memancing" isi chat orang lain).
        if ($data['target_type'] === 'message') {
            $msg = \App\Models\Message::find($data['target_id']);
            abort_unless($user->isParticipantOf($msg->conversation_id), 404);
        }

        // Cegah laporan ganda yang masih pending dari orang yang sama
        $exists = Report::where('reporter_id', $user->id)
            ->where('target_type', $data['target_type'])
            ->where('target_id', $data['target_id'])
            ->where('status', 'pending')->exists();

        if ($exists) {
            return response()->json(['message' => 'Laporan kamu sebelumnya masih diproses.'], 409);
        }

        $report = Report::create([...$data, 'reporter_id' => $user->id, 'status' => 'pending']);

        return response()->json($report, 201);
    }

    /** Laporan milik sendiri. */
    public function mine(Request $request)
    {
        return $request->user()->reportsMade()->latest()->paginate(20);
    }
}
