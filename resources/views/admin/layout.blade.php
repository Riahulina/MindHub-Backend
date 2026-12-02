<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Admin') - MIND-HUB</title>
<script>
try{var t=localStorage.getItem('mh-theme');if(!t){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)}catch(e){}
</script>
<style>
:root{--bg:#f4f6fb;--surface:#fff;--surface2:#f8faff;--ink:#0f172a;--gray:#64748b;--line:#e5eaf3;--blue:#2563eb;--blue-ink:#1d4ed8;--pale:#e8efff;--navy:#0b1f8f;--red:#ef4444;--green:#10b981;--shadow:0 1px 2px rgba(15,23,42,.05),0 4px 16px rgba(15,23,42,.04);--side:#fff;--side-ink:#334155;--side-on:#e8efff;--side-on-ink:#1d4ed8}
[data-theme=dark]{--bg:#0b1020;--surface:#121936;--surface2:#0f1530;--ink:#e6ebff;--gray:#93a0c8;--line:#232c52;--blue:#5b8cff;--blue-ink:#9bb8ff;--pale:#1b2650;--navy:#0b1020;--red:#f87171;--green:#34d399;--shadow:0 1px 2px rgba(0,0,0,.3);--side:#0e1430;--side-ink:#b6c2ee;--side-on:#1b2650;--side-on-ink:#cfdcff}
*{box-sizing:border-box}
html{color-scheme:light dark}
body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--ink);font-size:14.5px;line-height:1.5}
a{color:var(--blue);text-decoration:none}a:hover{text-decoration:underline}
.wrap{display:flex;min-height:100vh}
.side{width:248px;background:var(--side);border-right:1px solid var(--line);padding:18px 14px;position:sticky;top:0;height:100vh;overflow-y:auto;flex-shrink:0;display:flex;flex-direction:column}
.brand{display:flex;align-items:center;gap:10px;padding:4px 8px 16px}
.logo{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,#2563eb,#0b1f8f);color:#fff;display:grid;place-items:center;font-weight:800;font-size:15px}
.brand b{display:block;font-size:16px;line-height:1.1}.brand small{color:var(--gray);font-size:12px}
.side nav{display:flex;flex-direction:column;gap:2px}
.side .grp{margin:14px 10px 4px;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--gray);font-weight:600}
.side nav a{display:flex;align-items:center;gap:11px;color:var(--side-ink);padding:9px 12px;border-radius:11px;font-weight:500}
.side nav a svg{width:18px;height:18px;flex-shrink:0;stroke:currentColor;fill:none;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;opacity:.85}
.side nav a:hover{background:var(--surface2);text-decoration:none}
.side nav a.on{background:var(--side-on);color:var(--side-on-ink);font-weight:600}
.me{margin-top:auto;padding-top:16px;border-top:1px solid var(--line);display:flex;align-items:center;gap:10px}
.av{width:34px;height:34px;border-radius:50%;background:var(--pale);color:var(--blue);display:grid;place-items:center;font-weight:700;flex-shrink:0}
.me small{display:block;color:var(--gray);font-size:12px;word-break:break-all;line-height:1.25}
.me-act{display:flex;gap:6px;margin-top:10px}
.me-act form{margin:0;flex:1}.me-act button{width:100%}
main{flex:1;padding:28px 34px;min-width:0;max-width:1280px}
h2{margin:0 0 18px;font-size:24px;letter-spacing:-.01em}
.cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;margin-bottom:24px}
.card{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:16px 18px;box-shadow:var(--shadow)}
.card b{display:block;font-size:28px;letter-spacing:-.02em}.card span{color:var(--gray);font-size:13px}
.box{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:18px;margin-bottom:22px;overflow-x:auto;box-shadow:var(--shadow)}
.box h3{margin:0 0 4px;font-size:16px}.box p.n{margin:0 0 14px;color:var(--gray);font-size:13px}
table{width:100%;border-collapse:collapse}
th,td{text-align:left;padding:11px 12px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:11.5px;color:var(--gray);text-transform:uppercase;letter-spacing:.06em;font-weight:600;background:var(--surface2)}
tr:last-child td{border-bottom:0}
tbody tr:hover td,table tr:hover td{background:var(--surface2)}
.mono{font-family:ui-monospace,Consolas,monospace;font-size:12px;word-break:break-all;color:var(--gray)}
.tag{display:inline-block;padding:2px 10px;border-radius:20px;font-size:12px;font-weight:600;background:var(--pale);color:var(--blue-ink)}
.tag.red{background:rgba(239,68,68,.14);color:var(--red)}.tag.green{background:rgba(16,185,129,.15);color:var(--green)}.tag.gray{background:var(--surface2);color:var(--gray);border:1px solid var(--line)}
.flash{background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.35);color:var(--green);padding:11px 15px;border-radius:12px;margin-bottom:18px;font-weight:500}
.err{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.35);color:var(--red);padding:11px 15px;border-radius:12px;margin-bottom:18px}
input,select,button,textarea{font:inherit;color:inherit}
input[type=text],input[type=email],input[type=password],input[type=url],input[type=number],input[type=file],select,textarea{padding:9px 12px;border:1px solid var(--line);border-radius:11px;background:var(--surface);color:var(--ink);outline:0;transition:border-color .15s,box-shadow .15s}
input:focus,select:focus,textarea:focus{border-color:var(--blue);box-shadow:0 0 0 3px rgba(37,99,235,.18)}
button,.btn{background:var(--blue);color:#fff;border:0;padding:9px 16px;border-radius:11px;cursor:pointer;display:inline-block;font-weight:600;transition:filter .15s}
button:hover,.btn:hover{filter:brightness(1.08);text-decoration:none}
button.ghost,.btn.ghost{background:var(--surface);color:var(--ink);border:1px solid var(--line);font-weight:500}
button.ghost:hover,.btn.ghost:hover{background:var(--surface2);filter:none}
button.red{background:var(--red);color:#fff}button.sm,.btn.sm{padding:5px 11px;font-size:13px;border-radius:9px}
.bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center}
.chips a{padding:6px 15px;border-radius:20px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font-weight:500}
.chips a:hover{text-decoration:none;background:var(--surface2)}
.chips a.on{background:var(--blue);border-color:var(--blue);color:#fff}
.inl{display:inline-flex;gap:6px;align-items:center;margin:2px 0}
.pg{display:flex;gap:12px;align-items:center;margin-top:14px;color:var(--gray)}
label{display:block;font-size:13px;color:var(--gray);margin:12px 0 4px;font-weight:500}
input[type=url],input[type=number],input[type=file],textarea{width:100%}
textarea{min-height:110px;resize:vertical}
.form input[type=text],.form select{width:100%}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}
.chk{display:flex;gap:8px;align-items:center;margin-top:14px;color:var(--ink);font-size:14.5px}
.chk input{width:auto}
.actions{display:flex;gap:8px;margin-top:18px;flex-wrap:wrap}
.muted{color:var(--gray);font-size:13px}
details.ed{margin-top:6px}details.ed summary{cursor:pointer;color:var(--blue);font-weight:500}
.menu-btn{display:none}
@media(max-width:900px){
  .wrap{flex-direction:column}
  .side{width:auto;height:auto;position:static;border-right:0;border-bottom:1px solid var(--line);padding:12px 14px}
  .side nav{display:none}.side nav.open{display:flex}
  .menu-btn{display:inline-block;margin:0 0 8px}
  .me{margin-top:12px}
  main{padding:18px 16px}.grid2{grid-template-columns:1fr}
}
</style>
</head>
<body>
@php($u = auth()->user())
<div class="wrap">
  <aside class="side">
    <div class="brand"><div class="logo">M</div><div><b>MIND-HUB</b><small>Panel Admin</small></div></div>
    <button class="ghost sm menu-btn" type="button" onclick="document.getElementById('nav').classList.toggle('open')">Menu</button>
    <nav id="nav">
      <a href="/admin" class="{{ request()->is('admin') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>Dashboard</a>

      <div class="grp">Konten belajar</div>
      <a href="/admin/fields" class="{{ request()->is('admin/fields*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>Bidang</a>
      <a href="/admin/roadmaps" class="{{ request()->is('admin/roadmaps*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/></svg>Roadmap</a>
      <a href="/admin/materials" class="{{ request()->is('admin/materials*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>Materi</a>

      <div class="grp">Pengguna &amp; komunitas</div>
      <a href="/admin/users" class="{{ request()->is('admin/users*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>Pengguna</a>
      <a href="/admin/communities" class="{{ request()->is('admin/communities*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15 15 0 0 1 0 20a15 15 0 0 1 0-20z"/></svg>Komunitas</a>
      <a href="/admin/groups" class="{{ request()->is('admin/groups*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></svg>Grup chat</a>
      <a href="/admin/reports" class="{{ request()->is('admin/reports*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>Laporan</a>

      <div class="grp">Keamanan</div>
      <a href="/admin/audit" class="{{ request()->is('admin/audit*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>Audit log</a>
      <a href="/admin/security" class="{{ request()->is('admin/security*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>Keamanan data</a>
    </nav>
    @if ($u)
    <div class="me">
      <div class="av">{{ strtoupper(substr($u->name ?: $u->email, 0, 1)) }}</div>
      <div><b>{{ $u->name }}</b><small>{{ $u->email }}</small></div>
    </div>
    <div class="me-act">
      <button class="ghost sm" type="button" id="themeBtn" title="Ganti tema terang/gelap">Tema</button>
      <form method="post" action="/admin/logout">@csrf<button class="ghost sm" type="submit">Keluar</button></form>
    </div>
    @endif
  </aside>
  <main>
    @if (session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    @yield('content')
  </main>
</div>
<script>
(function(){var b=document.getElementById('themeBtn');if(!b)return;
b.addEventListener('click',function(){var r=document.documentElement,n=r.getAttribute('data-theme')==='dark'?'light':'dark';r.setAttribute('data-theme',n);try{localStorage.setItem('mh-theme',n)}catch(e){}});})();
</script>
</body>
</html>
