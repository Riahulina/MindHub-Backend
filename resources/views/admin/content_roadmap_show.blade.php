@extends('admin.layout')
@section('title', $roadmap->title)
@section('content')
<p><a href="/admin/roadmaps">&laquo; Semua roadmap</a></p>
<h2>{{ $roadmap->title }} <span class="tag gray">{{ $roadmap->field?->name }}</span></h2>

<div class="box form">
  <h3>Pengaturan roadmap</h3>
  <form method="post" action="/admin/roadmaps/{{ $roadmap->id }}">@csrf
    <label>Judul</label><input type="text" name="title" value="{{ $roadmap->title }}" maxlength="255" required>
    <label>Deskripsi</label><textarea name="description" maxlength="5000">{{ $roadmap->description }}</textarea>
    <div class="grid2">
      <div><label>Tingkat</label>
        <select name="difficulty_level">@foreach ($levels as $k => $v)<option value="{{ $k }}" @selected($roadmap->difficulty_level === $k)>{{ $v }}</option>@endforeach</select></div>
    </div>
    <label class="chk"><input type="checkbox" name="is_published" value="1" @checked($roadmap->is_published)> Terbit (tampil ke pengguna)</label>
    <div class="actions"><button type="submit">Simpan</button></div>
  </form>
  <form method="post" action="/admin/roadmaps/{{ $roadmap->id }}/delete" onsubmit="return confirm('Hapus roadmap beserta semua langkahnya? Materi tidak ikut terhapus.')" style="margin-top:10px">@csrf
    <button class="sm red" type="submit">Hapus roadmap</button></form>
</div>

<div class="box form">
  <h3>Langkah</h3>
  <p class="n muted">Urutan angka menentukan urutan tampil. Materi dikaitkan ke langkah lewat halaman <a href="/admin/materials">Materi</a>.</p>
  <table>
    <tr><th style="width:60px">Urut</th><th>Langkah</th><th>Materi</th><th></th></tr>
    @forelse ($steps as $s)
    <tr>
      <td>{{ $s->step_order }}</td>
      <td><b>{{ $s->title }}</b>@if ($s->estimated_hours) <span class="muted">· {{ $s->estimated_hours }} jam</span>@endif<br><span class="muted">{{ $s->description }}</span>
        <details class="ed"><summary>Edit</summary>
          <form method="post" action="/admin/steps/{{ $s->id }}">@csrf
            <div class="grid2">
              <div><label>Urutan</label><input type="number" name="step_order" value="{{ $s->step_order }}" min="1" required></div>
              <div><label>Perkiraan jam</label><input type="number" name="estimated_hours" value="{{ $s->estimated_hours }}" min="0" max="1000"></div>
            </div>
            <label>Judul</label><input type="text" name="title" value="{{ $s->title }}" maxlength="255" required>
            <label>Deskripsi</label><textarea name="description" maxlength="5000">{{ $s->description }}</textarea>
            <div class="actions"><button class="sm" type="submit">Simpan langkah</button></div>
          </form>
        </details>
      </td>
      <td>{{ $s->materials_count }}</td>
      <td><form method="post" action="/admin/steps/{{ $s->id }}/delete" onsubmit="return confirm('Hapus langkah ini? Materinya tetap ada.')">@csrf
        <button class="sm red" type="submit">Hapus</button></form></td>
    </tr>
    @empty
    <tr><td colspan="4">Belum ada langkah.</td></tr>
    @endforelse
  </table>

  <h3 style="margin-top:22px">Tambah langkah</h3>
  <form method="post" action="/admin/roadmaps/{{ $roadmap->id }}/steps">@csrf
    <div class="grid2">
      <div><label>Urutan</label><input type="number" name="step_order" value="{{ $nextOrder }}" min="1"></div>
      <div><label>Perkiraan jam (opsional)</label><input type="number" name="estimated_hours" min="0" max="1000"></div>
    </div>
    <label>Judul langkah</label><input type="text" name="title" maxlength="255" required>
    <label>Deskripsi</label><textarea name="description" maxlength="5000"></textarea>
    <div class="actions"><button type="submit">Tambah langkah</button></div>
  </form>
</div>
@endsection
