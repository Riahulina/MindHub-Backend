@extends('admin.layout')
@section('title', 'Laporan')
@section('content')
<h2>Laporan</h2>
<div class="bar chips">
  @foreach (['pending'=>'Menunggu','reviewed'=>'Ditinjau','resolved'=>'Selesai','dismissed'=>'Ditolak'] as $k => $v)
    <a class="{{ $status === $k ? 'on' : '' }}" href="/admin/reports?status={{ $k }}">{{ $v }}</a>
  @endforeach
</div>
<div class="box">
<table>
  <tr><th>Waktu</th><th>Laporan</th><th>Target</th><th>Pelapor</th><th>Aksi</th></tr>
  @forelse ($reports as $r)
    @php
      $isUnblock = $r->reason === 'Minta buka blokir';
      $hideable = in_array($r->target_type, ['post','comment','learning_post'], true);
    @endphp
    <tr>
      <td>{{ $r->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
      <td><b>{{ $r->reason }}</b><br>{{ $r->description }}</td>
      <td>{{ $r->target_type }} #{{ $r->target_id }}</td>
      <td>{{ $r->reporter?->name ?? '-' }}<br><span class="mono">{{ $r->reporter?->email }}</span></td>
      <td>
        @if ($r->status === 'pending')
          @if ($isUnblock)
            <form class="inl" method="post" action="/admin/reports/{{ $r->id }}">@csrf
              <input type="hidden" name="status" value="resolved"><input type="hidden" name="unblock" value="1">
              <button class="sm" type="submit">Buka blokir</button></form>
          @else
            <form class="inl" method="post" action="/admin/reports/{{ $r->id }}">@csrf
              <input type="hidden" name="status" value="resolved"><button class="sm" type="submit">Selesai</button></form>
            @if ($hideable)
              <form class="inl" method="post" action="/admin/reports/{{ $r->id }}" onsubmit="return confirm('Sembunyikan konten yang dilaporkan?')">@csrf
                <input type="hidden" name="status" value="resolved"><input type="hidden" name="hide_content" value="1">
                <button class="sm red" type="submit">Sembunyikan konten</button></form>
            @endif
          @endif
          <form class="inl" method="post" action="/admin/reports/{{ $r->id }}">@csrf
            <input type="hidden" name="status" value="dismissed"><button class="sm ghost" type="submit">Tolak</button></form>
        @else
          <span class="tag gray">{{ $r->status }}</span><br>
          <span class="mono">oleh {{ $r->handler?->name ?? '-' }}</span>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="5">Tidak ada laporan.</td></tr>
  @endforelse
</table>
<div class="pg">
  @if ($reports->previousPageUrl())<a href="{{ $reports->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
  <span>Halaman {{ $reports->currentPage() }} dari {{ $reports->lastPage() }}</span>
  @if ($reports->nextPageUrl())<a href="{{ $reports->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
</div>
</div>
@endsection
