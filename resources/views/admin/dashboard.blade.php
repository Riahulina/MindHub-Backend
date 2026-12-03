@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
    @php
        $me = auth()->user();
        $hour = (int) now()->timezone(config('app.timezone'))->format('G');
        $sapa =
            $hour < 11
                ? 'Selamat pagi'
                : ($hour < 15
                    ? 'Selamat siang'
                    : ($hour < 18
                        ? 'Selamat sore'
                        : 'Selamat malam'));
        $rep = (int) ($stats['Laporan menunggu'] ?? 0);
        $fail = (int) ($stats['Login gagal (24 jam)'] ?? 0);
        $blk = (int) ($stats['Akun terblokir'] ?? 0);
        $meta = [
            'Pengguna' => [
                '#2563eb',
                'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
            ],
            'Akun terblokir' => ['#ef4444', 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20M4.9 4.9l14.2 14.2'],
            'Laporan menunggu' => ['#f59e0b', 'M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1zM4 22v-7'],
            'Komunitas' => [
                '#8b5cf6',
                'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20M2 12h20M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20',
            ],
            'Postingan' => [
                '#14b8a6',
                'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h5',
            ],
            'Pesan chat' => [
                '#0ea5e9',
                'M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z',
            ],
            'Berkas Vault' => [
                '#6366f1',
                'M19 11H5a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2zM7 11V7a5 5 0 0 1 10 0v4',
            ],
            'Login gagal (24 jam)' => ['#f97316', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10zM12 8v4M12 16h.01'],
        ];
    @endphp
    <style>
        .hero {
            position: relative;
            overflow: hidden;
            border-radius: 22px;
            padding: 26px 28px;
            margin-bottom: 22px;
            color: #fff;
            background: linear-gradient(135deg, #06124a, #1e48c8)
        }

        .hero:before,
        .hero:after {
            content: "";
            position: absolute;
            border-radius: 50%;
            pointer-events: none
        }

        .hero:before {
            width: 300px;
            height: 300px;
            right: -80px;
            top: -120px;
            background: radial-gradient(circle, rgba(96, 165, 250, .45), transparent 70%)
        }

        .hero:after {
            width: 320px;
            height: 320px;
            left: -100px;
            bottom: -190px;
            background: radial-gradient(circle, rgba(124, 92, 255, .35), transparent 70%)
        }

        .hero>* {
            position: relative;
            z-index: 1
        }

        .hero small {
            color: #c7dbff;
            font-size: 13.5px
        }

        .hero h2 {
            margin: 2px 0 6px;
            font-size: 28px;
            color: #fff
        }

        .hero p {
            margin: 0 0 18px;
            color: #c7dbff;
            max-width: 560px
        }

        .hero .acts {
            display: flex;
            gap: 10px;
            flex-wrap: wrap
        }

        .hero .acts a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none
        }

        .hero .acts a.main {
            background: #fff;
            color: #0b1f8f
        }

        .hero .acts a.ghost {
            background: rgba(255, 255, 255, .14);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, .25)
        }

        .hero .acts a:hover {
            filter: brightness(1.06);
            text-decoration: none
        }

        .attn {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 22px
        }

        .attn a,
        .attn span {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 14px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 13.5px;
            text-decoration: none
        }

        .attn .warn {
            background: rgba(245, 158, 11, .14);
            color: #b45309
        }

        .attn .bad {
            background: rgba(239, 68, 68, .12);
            color: var(--red)
        }

        .attn .ok {
            background: rgba(16, 185, 129, .14);
            color: var(--green)
        }

        [data-theme=dark] .attn .warn {
            color: #fbbf24
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
            gap: 14px;
            margin-bottom: 24px
        }

        .stat {
            display: flex;
            align-items: center;
            gap: 14px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 16px 18px;
            box-shadow: var(--shadow);
            transition: transform .15s, box-shadow .15s
        }

        .stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(15, 23, 42, .10)
        }

        .stat .ic {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            flex-shrink: 0
        }

        .stat .ic svg {
            width: 22px;
            height: 22px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.9;
            stroke-linecap: round;
            stroke-linejoin: round
        }

        .stat b {
            display: block;
            font-size: 26px;
            line-height: 1.1;
            letter-spacing: -.02em
        }

        .stat span {
            color: var(--gray);
            font-size: 13px
        }

        .sec {
            display: flex;
            align-items: end;
            justify-content: space-between;
            margin: 6px 0 12px
        }

        .sec h3 {
            margin: 0;
            font-size: 17px
        }

        .sec span {
            color: var(--gray);
            font-size: 13px
        }
    </style>

    <div class="hero">
        <small>{{ $sapa }} 👋</small>
        <h2>{{ $me?->name ?? 'Admin' }}</h2>
        <p>Kelola konten belajar, pantau komunitas, dan jaga keamanan MIND-HUB dari satu tempat.</p>
        <div class="acts">
            <a class="main" href="/admin/materials/create">+ Tambah materi</a>
            <a class="ghost" href="/admin/roadmaps">Roadmap</a>
            <a class="ghost" href="/admin/reports">Laporan</a>
            <a class="ghost" href="/admin/audit">Audit log</a>
        </div>
    </div>

    <div class="attn">
        @if ($rep > 0)
            <a class="warn" href="/admin/reports">⚠ {{ $rep }} laporan menunggu ditangani</a>
        @endif
        @if ($fail > 0)
            <a class="bad" href="/admin/audit">⚠ {{ $fail }} login gagal dalam 24 jam</a>
        @endif
        @if ($blk > 0)
            <a class="bad" href="/admin/users?blocked=1">⚠ {{ $blk }} akun terblokir</a>
        @endif
        @if ($rep + $fail + $blk === 0)
            <span class="ok">✓ Tidak ada yang perlu ditangani</span>
        @endif
    </div>

    <div class="stats">
        @foreach ($stats as $label => $n)
            @php $m = $meta[$label] ?? ['#64748b', 'M12 12h.01']; @endphp
            <div class="stat">
                <div class="ic" style="background:{{ $m[0] }}22;color:{{ $m[0] }}">
                    <svg viewBox="0 0 24 24">
                        <path d="{{ $m[1] }}" />
                    </svg>
                </div>
                <div><b>{{ number_format($n) }}</b><span>{{ $label }}</span></div>
            </div>
        @endforeach
    </div>

    <div class="sec">
        <h3>Aktivitas terbaru</h3><span>10 catatan audit terakhir · <a href="/admin/audit">Lihat semua</a></span>
    </div>
    <div class="box">
        @include('admin._audit_table', ['logs' => $recent])
    </div>
@endsection
