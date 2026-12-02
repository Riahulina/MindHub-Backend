<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\VaultNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Catatan Private Vault. Memakai sesi Vault yang sama dengan berkas (harus dibuka dulu),
 * dan hanya pemilik yang bisa mengakses. Isi catatan tidak pernah masuk audit log.
 */
class VaultNoteController extends Controller
{
    public function index(Request $request)
    {
        if ($r = $this->locked($request)) {
            return $r;
        }

        return VaultNote::where('user_id', $request->user()->id)
            ->latest('updated_at')
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'preview' => Str::limit(trim(preg_replace('/\s+/', ' ', (string) $n->body)), 120),
                'updated_at' => $n->updated_at,
            ]);
    }

    public function show(Request $request, int $id)
    {
        if ($r = $this->locked($request)) {
            return $r;
        }

        return $this->full(VaultNote::where('user_id', $request->user()->id)->findOrFail($id));
    }

    public function store(Request $request)
    {
        if ($r = $this->locked($request)) {
            return $r;
        }

        [$title, $body] = $this->input($request);
        $user = $request->user();
        abort_if(VaultNote::where('user_id', $user->id)->count() >= (int) config('mindhub.vault_max_notes', 200), 422, 'Jumlah catatan sudah mencapai batas. Hapus beberapa catatan dulu.');

        $note = VaultNote::create(['user_id' => $user->id, 'title' => $title, 'body' => $body]);
        AuditLog::record('vault.note_added', $user->id, $request, ['note_id' => $note->id]);

        return response()->json($this->full($note), 201);
    }

    public function update(Request $request, int $id)
    {
        if ($r = $this->locked($request)) {
            return $r;
        }

        [$title, $body] = $this->input($request);
        $note = VaultNote::where('user_id', $request->user()->id)->findOrFail($id);
        $note->update(['title' => $title, 'body' => $body]);
        AuditLog::record('vault.note_updated', $request->user()->id, $request, ['note_id' => $note->id]);

        return $this->full($note);
    }

    public function destroy(Request $request, int $id)
    {
        if ($r = $this->locked($request)) {
            return $r;
        }

        $note = VaultNote::where('user_id', $request->user()->id)->findOrFail($id);
        $note->delete();
        AuditLog::record('vault.note_deleted', $request->user()->id, $request, ['note_id' => $id]);

        return response()->noContent();
    }

    // ---------- bantu ----------

    private function input(Request $request): array
    {
        $d = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:20000'],
        ]);
        $title = trim((string) ($d['title'] ?? ''));
        $body = (string) ($d['body'] ?? '');
        abort_if($title === '' && trim($body) === '', 422, 'Catatan tidak boleh kosong.');

        return [$title, $body];
    }

    private function full(VaultNote $n): array
    {
        return ['id' => $n->id, 'title' => $n->title, 'body' => $n->body, 'updated_at' => $n->updated_at];
    }

    /** Sama dengan VaultController: sesi terikat ke token yang sedang dipakai. */
    private function locked(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        $key = 'vault-session:' . ($token->id ?? 'u' . $request->user()->id);

        if (Cache::has($key)) {
            return null;
        }

        return response()->json(['message' => 'Vault terkunci. Buka kunci dulu.'], 423);
    }
}
