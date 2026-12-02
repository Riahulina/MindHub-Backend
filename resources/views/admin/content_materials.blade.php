@extends('admin.layout')
@section('title', 'Materi')
@section('content')
<div class="bar" style="justify-content:space-between">
  <h2 style="margin:0">Materi</h2>
  <a class="btn" href="/admin/materials/create">+ Tambah materi</a>
</div>

<form method="get" class="bar">
  <input type="text" name="q" placeholder="Cari judul" value="{{ request('q') }}">
  <select name="field_id"><option value="">Semua bidang</option>@foreach ($fields as $f)<option value="{{ $f->id }}" @selected((int) request('field_id') === $f->id)>{{ $f->name }}</option>@endforeach</select>
  <select name="source"><option value="">Semua sumber</option><option value="official" @selected(request('source') === 'official')>Resmi (admin)</option><option value="sharing" @selected(request('source') === 'sharing')>Kiriman pengguna</option></select>
  <select name="status"><option value="">Semua status</option><option value="approved" @selected(request('status') === 'approved')>Tampil</option><option value="pending" @selected(request('status') === 'pending')>Menunggu</option><option value="rejected" @selected(request('status') === 'rejected')>Disembunyikan</option></select>
  <button class="ghost" type="submit">Terapkan</button>
</form>

<div class="box">
<table>
  <tr><th>Materi</th><th>Bidang</th><th>Jenis</th><th>Sumber</th><th>Status</th><th></th></tr>
  @forelse ($materials as $m)
  <tr>
    <td><b>{{ $m->title }}</b><br><span class="muted">oleh {{ $m->creator?->name ?? '-' }} · #{{ $m->id }}</span></td>
    <td>{{ $m->field?->name }}</td>
    <td>{{ $types[$m->content_type] ?? $m->content_type }}</td>
    <td><span class="tag {{ $m->source_type === 'official' ? '' : 'gray' }}">{{ $m->source_type === 'official' ? 'Resmi' : 'Pengguna' }}</span></td>
    <td><span class="tag {{ $m->moderation_status === 'approved' ? 'green' : ($m->moderation_status === 'pending' ? '' : 'red') }}">{{ ['approved' => 'Tampil', 'pending' => 'Menunggu', 'rejected' => 'Disembunyikan'][$m->moderation_status] ?? $m->moderation_status }}</span></td>
    <td style="white-space:nowrap">
      <a class="btn sm ghost" href="/admin/materials/{{ $m->id }}/edit">Edit</a>
      <form class="inl" method="post" action="/admin/materials/{{ $m->id }}/visibility">@csrf
        <button class="sm ghost" type="submit">{{ $m->moderation_status === 'approved' ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
      <form class="inl" method="post" action="/admin/materials/{{ $m->id }}/delete" onsubmit="return confirm('Hapus materi ini permanen? Progres pengguna pada materi ini ikut terhapus.')">@csrf
        <button class="sm red" type="submit">Hapus</button></form>
    </td>
  </tr>
  @empty
  <tr><td colspan="6">Tidak ada materi.</td></tr>
  @endforelse
</table>
<div class="pg">
  @if ($materials->previousPageUrl())<a href="{{ $materials->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
  <span>Halaman {{ $materials->currentPage() }} dari {{ $materials->lastPage() }}</span>
  @if ($materials->nextPageUrl())<a href="{{ $materials->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
</div>
</div>
@endsection
