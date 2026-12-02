<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk Admin - MIND-HUB</title>
<script>
try{var t=localStorage.getItem('mh-theme');if(!t){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)}catch(e){}
</script>
<style>
:root{--bg:#f4f6fb;--surface:#fff;--ink:#0f172a;--gray:#64748b;--line:#e5eaf3;--blue:#2563eb;--red:#ef4444}
[data-theme=dark]{--bg:#0b1020;--surface:#121936;--ink:#e6ebff;--gray:#93a0c8;--line:#232c52;--blue:#5b8cff;--red:#f87171}
*{box-sizing:border-box}html{color-scheme:light dark}
body{margin:0;min-height:100vh;display:grid;place-items:center;background:radial-gradient(900px 500px at 15% -10%,rgba(37,99,235,.18),transparent),var(--bg);font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--ink);padding:16px}
.c{background:var(--surface);border:1px solid var(--line);border-radius:22px;padding:34px 30px;width:min(400px,100%);box-shadow:0 10px 40px rgba(15,23,42,.10)}
.logo{width:44px;height:44px;border-radius:13px;background:linear-gradient(135deg,#2563eb,#0b1f8f);color:#fff;display:grid;place-items:center;font-weight:800;font-size:18px;margin-bottom:16px}
h1{margin:0 0 4px;font-size:23px;letter-spacing:-.01em}p{margin:0 0 20px;color:var(--gray)}
label{display:block;font-size:13px;margin:14px 0 5px;color:var(--gray);font-weight:500}
input{width:100%;padding:11px 14px;border:1px solid var(--line);border-radius:12px;font:inherit;background:var(--surface);color:var(--ink);outline:0}
input:focus{border-color:var(--blue);box-shadow:0 0 0 3px rgba(37,99,235,.18)}
button{width:100%;margin-top:20px;background:var(--blue);color:#fff;border:0;padding:12px;border-radius:12px;font:inherit;font-weight:600;cursor:pointer}
button:hover{filter:brightness(1.08)}
.err{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.35);color:var(--red);padding:10px 12px;border-radius:11px;margin-bottom:6px;font-size:14px}
.foot{margin-top:18px;text-align:center;color:var(--gray);font-size:12.5px}
</style>
</head>
<body>
<form class="c" method="post" action="/admin/login">
  @csrf
  <div class="logo">M</div>
  <h1>MIND-HUB Admin</h1>
  <p>Masuk dengan akun admin.</p>
  @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
  <label>Email</label>
  <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
  <label>Password</label>
  <input type="password" name="password" required autocomplete="current-password">
  <button type="submit">Masuk</button>
  <div class="foot">Akses khusus administrator. Aktivitas dicatat.</div>
</form>
</body>
</html>
