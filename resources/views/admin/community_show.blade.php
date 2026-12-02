@extends('admin.layout')
@section('title', $community->name)
@section('content')
<p><a href="/admin/communities">&laquo; Semua komunitas</a></p>
<h2>{{ $community->name }}</h2>

<div class="box">
  <h3>Pengaturan</h3>
  <p class="n"><b>Terbuka</b>: semua anggota boleh memposting. <b>Pengumuman</b>: hanya admin yang memposting, dan setiap pengumuman dikirim sebagai notifikasi dan push ke semua anggota.</p>
  <form method="post" action="/admin/communities/{{ $community->id }}/settings" class="bar">@csrf
    <select name="mode">
      <option value="open" @selected($community->mode === 'open')>Terbuka</option>
      <option value="announcement" @selected($community->mode === 'announcement')>Pengumuman</option>
    </select>
    <label><input type="checkbox" name="comments_enabled" value="1" @checked($community->comments_enabled)> komentar aktif</label>
    <label><input type="checkbox" name="is_active" value="1" @checked($community->is_active)> komunitas aktif</label>
    <button type="submit">Simpan</button>
  </form>
</div>

<div class="box">
  <h3>Postingan (30 terbaru, sematan di atas)</h3>
  <p class="n">Maksimal 3 postingan yang disematkan. Postingan yang disembunyikan tidak tampil bagi pengguna.</p>
  <table>
    <tr><th>Postingan</th><th>Penulis</th><th>Status</th><th>Aksi</th></tr>
    @forelse ($posts as $p)
      <tr>
        <td>@if ($p->is_pinned)<span class="tag">disematkan</span> @endif{{ \Illuminate\Support\Str::limit($p->content, 140) }}<br><span class="mono">#{{ $p->id }} · {{ $p->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span></td>
        <td>{{ $p->user?->name ?? '-' }}</td>
        <td><span class="tag {{ $p->status === 'published' ? 'green' : 'red' }}">{{ $p->status }}</span></td>
        <td>
          @if ($p->status === 'published')
            <form class="inl" method="post" action="/admin/posts/{{ $p->id }}/pin">@csrf
              <input type="hidden" name="pin" value="{{ $p->is_pinned ? 0 : 1 }}">
              <button class="sm ghost" type="submit">{{ $p->is_pinned ? 'Lepas sematan' : 'Sematkan' }}</button></form>
            <form class="inl" method="post" action="/admin/posts/{{ $p->id }}/status" onsubmit="return confirm('Sembunyikan postingan ini?')">@csrf
              <input type="hidden" name="status" value="hidden"><button class="sm red" type="submit">Sembunyikan</button></form>
          @else
            <form class="inl" method="post" action="/admin/posts/{{ $p->id }}/status">@csrf
              <input type="hidden" name="status" value="published"><button class="sm" type="submit">Tampilkan</button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="4">Belum ada postingan.</td></tr>
    @endforelse
  </table>
</div>

<div class="box">
  <h3>Anggota aktif ({{ $members->count() }}@if ($members->count() >= 100)+@endif)</h3>
  <p class="n">
    Grup chat bawaan komunitas ini: {{ $group ? $group->participants_count . ' anggota' : 'belum dibuat' }}.
    Mengeluarkan anggota dari komunitas juga mengeluarkannya dari grup bawaan.
  </p>
  <table>
    <tr><th>Nama</th><th>Email</th><th>Bergabung</th><th></th></tr>
    @forelse ($members as $m)
      <tr>
        <td>{{ $m->user?->name }}</td>
        <td class="mono">{{ $m->user?->email }}</td>
        <td>{{ $m->joined_at?->timezone(config('app.timezone'))->format('d/m/Y') }}</td>
        <td>
          @if ($m->user_id !== auth()->id())
            <form class="inl" method="post" action="/admin/communities/{{ $community->id }}/members/{{ $m->user_id }}/remove" onsubmit="return confirm('Keluarkan anggota ini dari komunitas dan grupnya?')">@csrf
              <button class="sm red" type="submit">Keluarkan</button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="4">Belum ada anggota.</td></tr>
    @endforelse
  </table>
</div>
@endsection
