@extends('admin.layout')
@section('title', 'Grup chat')
@section('content')
<h2>Grup chat buatan pengguna</h2>
<p style="color:var(--gray);margin-top:-8px">Grup bawaan komunitas dikelola dari halaman <a href="/admin/communities">Komunitas</a>. Isi percakapan sengaja tidak ditampilkan di panel ini.</p>
<div class="box">
<table>
  <tr><th>Grup</th><th>Pembuat</th><th>Anggota</th></tr>
  @forelse ($groups as $g)
    <tr>
      <td><b>{{ $g->title }}</b><br><span class="mono">#{{ $g->id }} · {{ $g->created_at?->timezone(config('app.timezone'))->format('d/m/Y') }}</span></td>
      <td>{{ $g->creator?->name ?? '-' }}</td>
      <td>
        <b>{{ $g->participants_count }}</b>
        @foreach ($g->participants as $p)
          <div class="inl" style="display:flex;justify-content:space-between;gap:12px;width:100%;max-width:420px">
            <span>{{ $p->user?->name }} <span class="tag {{ $p->role === 'member' ? 'gray' : '' }}">{{ $p->role }}</span></span>
            @if ($p->role !== 'owner')
              <form method="post" action="/admin/groups/{{ $g->id }}/members/{{ $p->user_id }}/remove" onsubmit="return confirm('Keluarkan anggota ini dari grup?')">@csrf
                <button class="sm red" type="submit">Keluarkan</button></form>
            @endif
          </div>
        @endforeach
      </td>
    </tr>
  @empty
    <tr><td colspan="3">Belum ada grup buatan pengguna.</td></tr>
  @endforelse
</table>
<div class="pg">
  @if ($groups->previousPageUrl())<a href="{{ $groups->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
  <span>Halaman {{ $groups->currentPage() }} dari {{ $groups->lastPage() }}</span>
  @if ($groups->nextPageUrl())<a href="{{ $groups->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
</div>
</div>
@endsection
