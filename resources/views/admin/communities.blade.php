@extends('admin.layout')
@section('title', 'Komunitas')
@section('content')
<h2>Komunitas</h2>
<div class="box">
<table>
  <tr><th>Komunitas</th><th>Mode</th><th>Komentar</th><th>Anggota</th><th>Postingan</th><th>Grup chat</th><th></th></tr>
  @foreach ($communities as $c)
    @php $g = $groups[$c->id] ?? null; @endphp
    <tr>
      <td><b>{{ $c->name }}</b><br><span class="mono">{{ $c->field?->name }}</span>@if (! $c->is_active) <span class="tag red">nonaktif</span>@endif</td>
      <td><span class="tag {{ $c->mode === 'announcement' ? '' : 'gray' }}">{{ $c->mode === 'announcement' ? 'Pengumuman' : 'Terbuka' }}</span></td>
      <td><span class="tag {{ $c->comments_enabled ? 'green' : 'red' }}">{{ $c->comments_enabled ? 'aktif' : 'dimatikan' }}</span></td>
      <td>{{ $c->members_count }}</td>
      <td>{{ $c->posts_count }}</td>
      <td>{{ $g ? $g->participants_count . ' anggota' : '-' }}</td>
      <td><a class="btn sm" href="/admin/communities/{{ $c->id }}">Kelola</a></td>
    </tr>
  @endforeach
</table>
</div>
@endsection
