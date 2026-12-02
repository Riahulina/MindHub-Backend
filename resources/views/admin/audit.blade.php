@extends('admin.layout')
@section('title', 'Audit log')
@section('content')
<h2>Audit log</h2>
<form class="bar" method="get" action="/admin/audit">
  <input type="text" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Cari pengguna, email, IP, kejadian" size="34">
  @if (!empty($f['group']))<input type="hidden" name="group" value="{{ $f['group'] }}">@endif
  <button type="submit">Cari</button>
</form>
<div class="bar chips">
  @foreach ([''=>'Semua','auth'=>'Login','vault'=>'Vault','admin'=>'Admin','security'=>'Keamanan'] as $k => $v)
    <a class="{{ ($f['group'] ?? '') === (string)$k ? 'on' : '' }}" href="/admin/audit?{{ http_build_query(array_filter(['group'=>$k,'q'=>$f['q'] ?? null])) }}">{{ $v }}</a>
  @endforeach
</div>
<div class="box">
  @include('admin._audit_table', ['logs' => $logs])
  <div class="pg">
    @if ($logs->previousPageUrl())<a href="{{ $logs->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
    <span>Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}</span>
    @if ($logs->nextPageUrl())<a href="{{ $logs->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
  </div>
</div>
@endsection
