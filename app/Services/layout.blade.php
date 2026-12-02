<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Admin') - MIND-HUB</title>
<style>
:root{--blue:#2563eb;--navy:#0b1f8f;--bg:#f8fafc;--ink:#0f172a;--gray:#64748b;--line:#e2e8f0;--red:#ef4444;--green:#10b981;--pale:#eaf1ff}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--ink);font-size:14.5px}
a{color:var(--blue);text-decoration:none}
.wrap{display:flex;min-height:100vh}
.side{width:220px;background:var(--navy);color:#fff;padding:20px 14px;position:sticky;top:0;height:100vh;flex-shrink:0}
.side h1{font-size:18px;margin:0 0 2px}.side small{color:#93a7e8}
.side nav{margin-top:22px;display:flex;flex-direction:column;gap:4px}
.side nav a{color:#dbe4ff;padding:9px 12px;border-radius:10px}
.side nav a.on,.side nav a:hover{background:rgba(255,255,255,.14);color:#fff}
.side form{margin-top:24px}
main{flex:1;padding:26px 30px;min-width:0}
h2{margin:0 0 16px;font-size:22px}
.cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;margin-bottom:22px}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px}
.card b{display:block;font-size:26px}.card span{color:var(--gray);font-size:13px}
.box{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;margin-bottom:20px;overflow-x:auto}
.box h3{margin:0 0 4px;font-size:16px}.box p.n{margin:0 0 12px;color:var(--gray);font-size:13px}
table{width:100%;border-collapse:collapse}
th,td{text-align:left;padding:9px 10px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:12.5px;color:var(--gray);text-transform:uppercase;letter-spacing:.03em}
.mono{font-family:ui-monospace,Consolas,monospace;font-size:12px;word-break:break-all}
.tag{display:inline-block;padding:2px 9px;border-radius:20px;font-size:12px;background:var(--pale);color:var(--blue)}
.tag.red{background:#fee2e2;color:#b91c1c}.tag.green{background:#d1fae5;color:#047857}.tag.gray{background:#f1f5f9;color:var(--gray)}
.flash{background:#d1fae5;border:1px solid #a7f3d0;color:#065f46;padding:10px 14px;border-radius:10px;margin-bottom:16px}
.err{background:#fee2e2;border:1px solid #fecaca;color:#991b1b;padding:10px 14px;border-radius:10px;margin-bottom:16px}
input,select,button{font:inherit}
input[type=text],input[type=email],input[type=password],select{padding:8px 12px;border:1px solid var(--line);border-radius:10px;background:#fff}
button,.btn{background:var(--blue);color:#fff;border:0;padding:8px 14px;border-radius:10px;cursor:pointer;display:inline-block}
button.ghost,.btn.ghost{background:#fff;color:var(--ink);border:1px solid var(--line)}
button.red{background:var(--red)}button.sm{padding:5px 10px;font-size:13px}
.bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center}
.chips a{padding:6px 14px;border-radius:20px;border:1px solid var(--line);background:#fff;color:var(--ink)}
.chips a.on{background:var(--blue);border-color:var(--blue);color:#fff}
.inl{display:inline-flex;gap:6px;align-items:center;margin:2px 0}
.pg{display:flex;gap:10px;align-items:center;margin-top:12px;color:var(--gray)}
@media(max-width:800px){.wrap{flex-direction:column}.side{width:auto;height:auto;position:static}main{padding:18px}}
</style>
</head>
<body>
<div class="wrap">
  <aside class="side">
    <h1>MIND-HUB</h1><small>Panel Admin</small>
    <nav>
      <a href="/admin" class="{{ request()->is('admin') ? 'on' : '' }}">Dashboard</a>
      <a href="/admin/users" class="{{ request()->is('admin/users*') ? 'on' : '' }}">Pengguna</a>
      <a href="/admin/communities" class="{{ request()->is('admin/communities*') ? 'on' : '' }}">Komunitas</a>
      <a href="/admin/groups" class="{{ request()->is('admin/groups*') ? 'on' : '' }}">Grup chat</a>
      <a href="/admin/reports" class="{{ request()->is('admin/reports*') ? 'on' : '' }}">Laporan</a>
      <a href="/admin/audit" class="{{ request()->is('admin/audit*') ? 'on' : '' }}">Audit log</a>
      <a href="/admin/security" class="{{ request()->is('admin/security*') ? 'on' : '' }}">Keamanan data</a>
    </nav>
    <form method="post" action="/admin/logout">@csrf
      <small>{{ auth()->user()->email }}</small><br><br>
      <button class="ghost sm" type="submit">Keluar</button>
    </form>
  </aside>
  <main>
    @if (session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    @yield('content')
  </main>
</div>
</body>
</html>
