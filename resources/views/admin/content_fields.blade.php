@extends('admin.layout')
@section('title', 'Bidang')
@section('content')
<h2>Bidang belajar</h2>
<p class="muted" style="margin-top:-8px">Setiap bidang otomatis punya satu komunitas. Bidang tidak dihapus, hanya dinonaktifkan, supaya data pengguna terkait tidak hilang.</p>

<div class="box form">
  <h3>Tambah bidang</h3>
  <form method="post" action="/admin/fields">@csrf
    <div class="grid2">
      <div><label>Nama bidang</label><input type="text" name="name" value="{{ old('name') }}" maxlength="100" required></div>
      <div><label>Ikon</label>
        <select name="icon">@foreach ($icons as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    </div>
    <label>Deskripsi singkat</label><input type="text" name="description" value="{{ old('description') }}" maxlength="2000">
    <div class="actions"><button type="submit">Tambah bidang</button></div>
  </form>
</div>

<div class="box">
<table>
  <tr><th>Bidang</th><th>Isi</th><th>Status</th><th></th></tr>
  @foreach ($fields as $f)
  <tr>
    <td><b>{{ $f->name }}</b><br><span class="muted">{{ $f->description }}</span>
      <details class="ed"><summary>Edit</summary>
        <form method="post" action="/admin/fields/{{ $f->id }}" class="form">@csrf
          <label>Nama</label><input type="text" name="name" value="{{ $f->name }}" maxlength="100" required>
          <label>Deskripsi</label><input type="text" name="description" value="{{ $f->description }}" maxlength="2000">
          <label>Ikon</label><select name="icon">@foreach ($icons as $k => $v)<option value="{{ $k }}" @selected($f->icon === $k)>{{ $v }}</option>@endforeach</select>
          <div class="actions"><button class="sm" type="submit">Simpan</button></div>
        </form>
      </details>
    </td>
    <td class="muted">{{ $f->users_count }} pengguna<br>{{ $f->roadmaps_count }} roadmap<br>{{ $f->materials_count }} materi</td>
    <td><span class="tag {{ $f->is_active ? 'green' : 'gray' }}">{{ $f->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
    <td>
      <form method="post" action="/admin/fields/{{ $f->id }}/toggle" onsubmit="return confirm('{{ $f->is_active ? 'Nonaktifkan' : 'Aktifkan' }} bidang ini?')">@csrf
        <button class="sm ghost" type="submit">{{ $f->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
    </td>
  </tr>
  @endforeach
</table>
</div>
@endsection
