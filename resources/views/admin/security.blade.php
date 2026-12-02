@extends('admin.layout')
@section('title', 'Keamanan data')
@section('content')
<h2>Keamanan data</h2>
<p style="color:var(--gray);margin-top:-8px">Halaman ini menunjukkan bagaimana data sensitif <b>benar-benar tersimpan</b> di server: tidak ada yang berupa teks asli. Membuka halaman ini dicatat di audit log.</p>

<div class="box">
  <h3>1. Password: hash satu arah (bcrypt)</h3>
  <p class="n">Password asli tidak disimpan dan tidak bisa dipulihkan, bahkan oleh admin atau pemilik database. Login memakai Hash::check.</p>
  <table>
    <tr><th>Email</th><th>Isi kolom password di database</th></tr>
    @foreach ($passwords as $p)
      <tr><td>{{ $p->email }}</td><td class="mono">{{ $p->password }}</td></tr>
    @endforeach
  </table>
</div>

<div class="box">
  <h3>2. Private Vault: isi berkas dienkripsi (AES)</h3>
  <p class="n">Yang tampil adalah ciphertext di disk server. Nama dan ukuran berkas adalah metadata; isi aslinya hanya bisa dibuka pemiliknya lewat aplikasi setelah verifikasi. Panel ini sengaja tidak punya tombol dekripsi.</p>
  <table>
    <tr><th>Pemilik</th><th>Berkas</th><th>Ukuran asli</th><th>Isi di disk (160 karakter pertama)</th></tr>
    @forelse ($vault as $v)
      <tr>
        <td class="mono">{{ $v['owner'] }}</td>
        <td>{{ $v['name'] }}<br><span class="mono">{{ $v['mime'] }}</span></td>
        <td>{{ number_format($v['size']) }} B</td>
        <td class="mono">@if ($v['cipher'] === null) (berkas tidak ditemukan di disk) @else {{ $v['cipher'] }}...<br>({{ number_format($v['cipher_len']) }} karakter) @endif</td>
      </tr>
    @empty
      <tr><td colspan="4">Belum ada berkas Vault. Unggah satu dari aplikasi untuk melihatnya di sini.</td></tr>
    @endforelse
  </table>
</div>

<div class="box">
  <h3>3. Token sesi: hanya hash yang disimpan</h3>
  <p class="n">Token asli hanya ada di HP. Database menyimpan sha256-nya, jadi pencurian database tidak otomatis membuat orang bisa login.</p>
  <table>
    <tr><th>Pengguna</th><th>Hash token (sha256)</th><th>Terakhir dipakai</th><th>Dibuat</th></tr>
    @forelse ($tokens as $t)
      <tr><td class="mono">{{ $t->email ?? '-' }}</td><td class="mono">{{ $t->token }}</td><td>{{ $t->last_used_at ?? '-' }}</td><td>{{ $t->created_at }}</td></tr>
    @empty
      <tr><td colspan="4">Belum ada token.</td></tr>
    @endforelse
  </table>
</div>

<div class="box">
  <h3>4. Biometrik: server tidak pernah menerima data wajah atau sidik jari</h3>
  <p class="n">Yang tersimpan hanya hash sha256 dari kunci acak milik HP. Verifikasi wajah atau sidik jari dilakukan sistem operasi di HP.</p>
  <table>
    <tr><th>Pengguna</th><th>biometric_secret_hash</th></tr>
    @forelse ($bio as $b)
      <tr><td class="mono">{{ $b->user?->email }}</td><td class="mono">{{ $b->biometric_secret_hash }}</td></tr>
    @empty
      <tr><td colspan="2">Belum ada pengguna yang mengaktifkan biometrik untuk Vault.</td></tr>
    @endforelse
  </table>
</div>

<div class="box">
  <h3>5. Demo langsung: enkripsi vs hash</h3>
  <p class="n">Ketik teks apa saja. Tidak disimpan ke database.</p>
  <form class="bar" method="post" action="/admin/security/demo">@csrf
    <input type="text" name="text" placeholder="mis. catatan rahasia saya" size="36" required maxlength="200">
    <button type="submit">Proses</button>
  </form>
  @if ($demo)
    <table>
      <tr><th style="width:180px">Teks asli</th><td>{{ $demo['text'] }}</td></tr>
      <tr><th>AES (Crypt Laravel)</th><td class="mono">{{ $demo['aes'] }}</td></tr>
      <tr><th>Didekripsi kembali</th><td>{{ $demo['back'] }} <span class="tag green">bisa dibalik, butuh APP_KEY</span></td></tr>
      <tr><th>Hash bcrypt</th><td class="mono">{{ $demo['bcrypt'] }}</td></tr>
      <tr><th>Hash sha256</th><td class="mono">{{ $demo['sha256'] }}</td></tr>
    </table>
    <p class="n" style="margin-top:10px">Enkripsi (AES) bisa dibalik dengan kunci; hash (bcrypt, sha256) satu arah. Hash bcrypt berubah setiap kali diproses karena ada salt acak.</p>
  @endif
</div>
@endsection
