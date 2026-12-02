<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\LearningPost;
use App\Models\Post;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate(['status' => ['nullable', Rule::in(['pending', 'reviewed', 'resolved', 'dismissed'])]]);

        return Report::with(['reporter:id,name', 'handler:id,name'])
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->latest()
            ->paginate(25);
    }

    /**
     * Menangani laporan. Untuk target 'message' Admin TIDAK membaca seluruh chat;
     * hanya melihat isi laporan & pesan yang dilaporkan.
     */
    public function update(Request $request, Report $report)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['reviewed', 'resolved', 'dismissed'])],
            'hide_content' => ['nullable', 'boolean'],
        ]);

        if (($data['hide_content'] ?? false)) {
            match ($report->target_type) {
                'post' => Post::whereKey($report->target_id)->update(['status' => 'hidden']),
                'comment' => Comment::whereKey($report->target_id)->update(['status' => 'hidden']),
                'learning_post' => LearningPost::whereKey($report->target_id)->update(['status' => 'hidden']),
                default => null,
            };
        }

        $report->update([
            'status' => $data['status'],
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        AuditLog::record('admin.report_handled', $request->user()->id, $request, [
            'report_id' => $report->id, 'status' => $data['status'],
        ]);

        return $report;
    }
}
