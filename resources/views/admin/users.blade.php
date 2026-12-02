@extends('admin.layout')
@section('title', 'Pengguna')
@section('content')
<h2>Pengguna</h2>
<form class="bar" method="get" action="/admin/users">
  <input type="text" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Cari nama atau email" size="28">
  <select name="status">
    <option value="">Semua status</option>
    @foreach (['active','suspended','inactive'] as $s)<option value="{{ $s }}" @selected(($f['status'] ?? '') === $s)>{{ $s }}</option>@endforeach
  </select>
  <select name="role">
    <option value="">Semua role</option>
    @foreach (['user','admin'] as $s)<option value="{{ $s }}" @selected(($f['role'] ?? '') === $s)>{{ $s }}</option>@endforeach
  </select>
  <label><input type="checkbox" name="blocked" value="1" @checked(!empty($f['blocked']))> hanya yang terblokir</label>
  <button type="submit">Filter</button>
</form>
<div class="box">
<table>
  <tr><th>#</th><th>Pengguna</th><th>Role</th><th>Status</th><th>Login</th><th>Aksi</th></tr>
  @forelse ($users as $u)
    <tr>
      <td>{{ $u->id }}</td>
      <td>{{ $u->name }}<br><span class="mono">{{ $u->email }}</span></td>
      <td><span class="tag {{ $u->role === 'admin' ? '' : 'gray' }}">{{ $u->role }}</span></td>
      <td><span class="tag {{ $u->status === 'active' ? 'green' : 'red' }}">{{ $u->status }}</span></td>
      <td>
        @if ($u->login_blocked_at)
          <span class="tag red">terblokir</span><br><span class="mono">{{ \Illuminate\Support\Carbon::parse($u->login_blocked_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
        @else
          <span class="mono">{{ (int) $u->failed_login_count }} gagal</span>
        @endif
      </td>
      <td>
        @if ($u->id !== auth()->id())
          @if ($u->login_blocked_at)
            <form class="inl" method="post" action="/admin/users/{{ $u->id }}/unblock">@csrf<button class="sm" type="submit">Buka blokir</button></form><br>
          @endif
          <form class="inl" method="post" action="/admin/users/{{ $u->id }}/status">@csrf
            <select name="status">@foreach (['active','suspended','inactive'] as $s)<option value="{{ $s }}" @selected($u->status === $s)>{{ $s }}</option>@endforeach</select>
            <button class="sm ghost" type="submit">Ubah status</button>
          </form><br>
          <form class="inl" method="post" action="/admin/users/{{ $u->id }}/role" onsubmit="return confirm('Ubah role pengguna ini?')">@csrf
            <select name="role">@foreach (['user','admin'] as $s)<option value="{{ $s }}" @selected($u->role === $s)>{{ $s }}</option>@endforeach</select>
            <button class="sm ghost" type="submit">Ubah role</button>
          </form>
        @else
          <span class="tag gray">akun kamu</span>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="6">Tidak ada pengguna.</td></tr>
  @endforelse
</table>
<div class="pg">
  @if ($users->previousPageUrl())<a href="{{ $users->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
  <span>Halaman {{ $users->currentPage() }} dari {{ $users->lastPage() }} ({{ $users->total() }} pengguna)</span>
  @if ($users->nextPageUrl())<a href="{{ $users->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
</div>
</div>
@endsection
