@extends('admin.layout')
@section('title', $m->exists ? 'Edit materi' : 'Tambah materi')
@section('content')
<p><a href="/admin/materials">&laquo; Semua materi</a></p>
<h2>{{ $m->exists ? 'Edit materi' : 'Tambah materi' }}</h2>

<div class="box form">
<form method="post" enctype="multipart/form-data" action="{{ $m->exists ? '/admin/materials/'.$m->id : '/admin/materials' }}">@csrf
  <div class="grid2">
    <div><label>Bidang</label>
      <select name="field_id" id="field_id" required>@foreach ($fields as $f)<option value="{{ $f->id }}" @selected((int) old('field_id', $m->field_id) === $f->id)>{{ $f->name }}</option>@endforeach</select></div>
    <div><label>Jenis konten</label>
      <select name="content_type" id="content_type">@foreach ($types as $k => $v)<option value="{{ $k }}" @selected(old('content_type', $m->content_type) === $k)>{{ $v }}</option>@endforeach</select></div>
  </div>

  @if (! $m->exists || $m->source_type === 'official')
  <label>Langkah roadmap (opsional)</label>
  <select name="roadmap_step_id" id="roadmap_step_id">
    <option value="">Tanpa langkah</option>
    @foreach ($steps as $s)
      <option value="{{ $s->id }}" data-field="{{ $s->roadmap->field_id }}" @selected((int) old('roadmap_step_id', $m->roadmap_step_id) === $s->id)>{{ $s->roadmap->title }}: langkah {{ $s->step_order }} - {{ $s->title }}</option>
    @endforeach
  </select>
  @endif

  <label>Judul</label><input type="text" name="title" value="{{ old('title', $m->title) }}" maxlength="255" required>
  <label>Isi / deskripsi (maks 5000 karakter)</label><textarea name="description" maxlength="5000" style="min-height:200px">{{ old('description', $m->description) }}</textarea>

  <label>Tautan (wajib untuk Tautan dan Video)</label>
  <input type="url" name="external_url" value="{{ old('external_url', $m->external_url) }}" maxlength="2048" placeholder="https://...">

  <label>Berkas (opsional; maks {{ round($maxKb / 1024, 1) }} MB){{ $m->file_path ? ' - sudah ada berkas, unggah baru untuk mengganti' : '' }}</label>
  <input type="file" name="file">

  <label class="chk"><input type="checkbox" name="visible" value="1" @checked(old('visible', $m->exists ? $m->moderation_status === 'approved' : true))> Tampil ke pengguna</label>

  <div class="actions"><button type="submit">Simpan materi</button><a class="btn ghost" href="/admin/materials">Batal</a></div>
</form>
</div>

<script>
(function () {
  var f = document.getElementById('field_id'), s = document.getElementById('roadmap_step_id');
  if (!f || !s) return;
  function filt() {
    Array.prototype.forEach.call(s.options, function (o) {
      if (!o.value) return;
      o.hidden = o.getAttribute('data-field') !== f.value;
    });
    var sel = s.options[s.selectedIndex];
    if (sel && sel.value && sel.hidden) s.value = '';
  }
  f.addEventListener('change', filt);
  filt();
})();
</script>
@endsection
