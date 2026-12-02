@extends('admin.layout')
@section('title', 'Roadmap')
@section('content')
<h2>Roadmap</h2>

<div class="box form">
  <h3>Tambah roadmap</h3>
  <form method="post" action="/admin/roadmaps">@csrf
    <div class="grid2">
      <div><label>Bidang</label>
        <select name="field_id" required>@foreach ($fields as $f)<option value="{{ $f->id }}" @selected((int) old('field_id') === $f->id)>{{ $f->name }}</option>@endforeach</select></div>
      <div><label>Tingkat</label>
        <select name="difficulty_level">@foreach ($levels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    </div>
    <label>Judul</label><input type="text" name="title" value="{{ old('title') }}" maxlength="255" required>
    <label>Deskripsi</label><textarea name="description" maxlength="5000">{{ old('description') }}</textarea>
    <label class="chk"><input type="checkbox" name="is_published" value="1"> Terbitkan sekarang (tampil ke pengguna)</label>
    <div class="actions"><button type="submit">Buat roadmap</button></div>
  </form>
</div>

<div class="box">
<table>
  <tr><th>Roadmap</th><th>Bidang</th><th>Tingkat</th><th>Langkah</th><th>Status</th><th></th></tr>
  @forelse ($roadmaps as $r)
  <tr>
    <td><b>{{ $r->title }}</b></td>
    <td>{{ $r->field?->name }}</td>
    <td>{{ $levels[$r->difficulty_level] ?? $r->difficulty_level }}</td>
    <td>{{ $r->steps_count }}</td>
    <td><span class="tag {{ $r->is_published ? 'green' : 'gray' }}">{{ $r->is_published ? 'Terbit' : 'Draf' }}</span></td>
    <td><a class="btn sm ghost" href="/admin/roadmaps/{{ $r->id }}">Kelola</a></td>
  </tr>
  @empty
  <tr><td colspan="6">Belum ada roadmap.</td></tr>
  @endforelse
</table>
</div>
@endsection
