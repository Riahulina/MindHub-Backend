@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<h2>Dashboard</h2>
<div class="cards">
  @foreach ($stats as $label => $n)
    <div class="card"><b>{{ number_format($n) }}</b><span>{{ $label }}</span></div>
  @endforeach
</div>
<div class="box">
  <h3>Aktivitas terbaru</h3>
  <p class="n">10 catatan audit terakhir. <a href="/admin/audit">Lihat semua</a></p>
  @include('admin._audit_table', ['logs' => $recent])
</div>
@endsection
