<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sinar Mart POS')</title>
    <script>
        (function() {
            const saved = localStorage.getItem('sinarmart_theme');
            if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #FAF7F2;
            --bg-dot: #D6D3D1;
            --bg-card: #FFFDF9;
            --bg-subtle: #FAF7F2;
            --bg-input: #FFFFFF;
            --text-main: #18181B;
            --text-muted: #52525B;
            --border-main: #18181B;
            --border-soft: #E4E4E7;
            --shadow-color: #18181B;
        }

        html.dark {
            --bg-page: #111115;
            --bg-dot: #27272A;
            --bg-card: #1B1B22;
            --bg-subtle: #24242E;
            --bg-input: #141419;
            --text-main: #F4F4F5;
            --text-muted: #A1A1AA;
            --border-main: #52525B;
            --border-soft: #2E2E38;
            --shadow-color: #09090B;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-page);
            background-image: radial-gradient(var(--bg-dot) 1.1px, transparent 1.1px);
            background-size: 20px 20px;
            color: var(--text-main);
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .font-mono-code { font-family: 'JetBrains Mono', monospace; }

        .saweria-card {
            background-color: var(--bg-card);
            border: 2px solid var(--border-main);
            border-radius: 16px;
            box-shadow: 4px 4px 0px var(--shadow-color);
        }

        .saweria-btn {
            border: 2px solid var(--border-main);
            border-radius: 12px;
            box-shadow: 3px 3px 0px var(--shadow-color);
            font-weight: 700;
            transition: all 0.12s ease;
            cursor: pointer;
        }
        .saweria-btn:hover { transform: translate(-1px, -1px); box-shadow: 4px 4px 0px var(--shadow-color); }
        .saweria-btn:active { transform: translate(2px, 2px); box-shadow: 0px 0px 0px var(--shadow-color); }

        .saweria-input {
            background-color: var(--bg-input);
            color: var(--text-main);
            border: 2px solid var(--border-main);
            border-radius: 10px;
            padding: 0.55rem 0.85rem;
            outline: none;
        }
        .saweria-input:focus { box-shadow: 3px 3px 0px #FBBF24; }

        /* Penyesuaian otomatis utilitas warna di Dark Mode */
        html.dark .bg-white { background-color: var(--bg-subtle) !important; color: var(--text-main) !important; }
        html.dark .bg-\[\#FAF7F2\] { background-color: var(--bg-subtle) !important; color: var(--text-main) !important; }
        html.dark .bg-\[\#FFFDF9\] { background-color: var(--bg-card) !important; color: var(--text-main) !important; }
        html.dark .border-zinc-900 { border-color: var(--border-main) !important; }
        html.dark .border-zinc-200 { border-color: var(--border-soft) !important; }
        html.dark .text-zinc-500, html.dark .text-zinc-600 { color: var(--text-muted) !important; }
        html.dark .text-emerald-700 { color: #34D399 !important; }
        html.dark .text-red-600 { color: #FB7185 !important; }

        /* Badge aksen cerah tetap memakai teks gelap kontras tinggi */
        .accent-badge { color: #18181B !important; }

        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; color: #000 !important; }
            .saweria-card { background: #fff !important; color: #000 !important; box-shadow: none !important; border-color: #000 !important; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <header class="no-print max-w-7xl w-full mx-auto px-4 pt-5 pb-2">
        <nav class="saweria-card px-5 py-3.5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ auth()->check() ? (auth()->user()->peran === 'pemasok' ? route('pemasok.portal') : route('dashboard')) : route('login') }}" class="flex items-center gap-2.5">
                    <span class="w-10 h-10 rounded-xl bg-[#FBBF24] text-zinc-900 border-2 border-zinc-900 flex items-center justify-center font-extrabold text-lg shadow-[2px_2px_0px_#18181b]">SM</span>
                    <div>
                        <span class="font-extrabold text-lg tracking-tight block leading-none">SINAR MART</span>
                        <span class="text-xs font-semibold text-zinc-500">Point of Sale & Inventory</span>
                    </div>
                </a>
                @auth
                <span class="px-3 py-1 text-xs font-extrabold uppercase rounded-full border-2 border-zinc-900 bg-[#38BDF8] text-zinc-900">
                    {{ str_replace('_', ' ', auth()->user()->peran) }}
                </span>
                @endauth
            </div>

            <div class="flex flex-wrap items-center gap-2 text-sm">
                <button type="button" onclick="toggleDarkMode()" id="btnTheme" class="saweria-btn px-3 py-1.5 bg-white text-xs flex items-center gap-1.5" title="Ganti Tema Terang / Gelap">
                    <span id="themeIcon">🌙</span>
                    <span id="themeText">Dark</span>
                </button>

                @auth
                @if(auth()->user()->peran === 'pemasok')
                    <a href="{{ route('pemasok.portal') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('pemasok.portal') ? 'bg-[#FBBF24] text-zinc-900' : 'bg-white' }}">Portal Pemasok</a>
                @else
                    <a href="{{ route('dashboard') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('dashboard') ? 'bg-[#FBBF24] text-zinc-900' : 'bg-white' }}">Dashboard</a>
                @endif

                @if(in_array(auth()->user()->peran, ['pemilik', 'admin_gudang']))
                    <a href="{{ route('barang.index') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('barang.*') ? 'bg-[#FBBF24] text-zinc-900' : 'bg-white' }}">Barang</a>
                    <a href="{{ route('pengadaan.index') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('pengadaan.*') ? 'bg-[#FBBF24] text-zinc-900' : 'bg-white' }}">Pengadaan</a>
                @endif

                @if(auth()->user()->peran === 'kasir')
                    <a href="{{ route('shift.index') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('shift.*') ? 'bg-[#FBBF24] text-zinc-900' : 'bg-white' }}">Shift</a>
                    <a href="{{ route('pos.index') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('pos.index') ? 'bg-[#34D399] text-zinc-900' : 'bg-white' }}">Kasir POS</a>
                    <a href="{{ route('pos.sync.index') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('pos.sync.*') ? 'bg-[#FBBF24] text-zinc-900' : 'bg-white' }}">Sync</a>
                @endif

                @if(in_array(auth()->user()->peran, ['kasir', 'pemilik']))
                    <a href="{{ route('pos.riwayat') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('pos.riwayat') ? 'bg-[#38BDF8] text-zinc-900' : 'bg-white' }}">Riwayat</a>
                    <a href="{{ route('retur.index') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('retur.*') ? 'bg-[#FBBF24] text-zinc-900' : 'bg-white' }}">Retur</a>
                @endif

                @if(auth()->user()->peran === 'pemilik')
                    <a href="{{ route('laporan.index') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('laporan.*') ? 'bg-[#A78BFA] text-zinc-900' : 'bg-white' }}">Laporan</a>
                    <a href="{{ route('pengguna.index') }}" class="saweria-btn px-3.5 py-1.5 {{ request()->routeIs('pengguna.*') ? 'bg-[#FBBF24] text-zinc-900' : 'bg-white' }}">Pengguna</a>
                @endif

                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="saweria-btn px-3.5 py-1.5 bg-[#FB7185] text-zinc-900">Keluar</button>
                </form>
                @endauth
            </div>
        </nav>
    </header>

    <main class="max-w-7xl w-full mx-auto px-4 py-5 flex-1">
        @if(session('sukses'))
            <div class="no-print saweria-card bg-[#34D399] text-zinc-900 px-4 py-3 mb-5 font-bold">{{ session('sukses') }}</div>
        @endif
        @if(session('peringatan'))
            <div class="no-print saweria-card bg-[#FBBF24] text-zinc-900 px-4 py-3 mb-5 font-bold">{{ session('peringatan') }}</div>
        @endif
        @if(session('error'))
            <div class="no-print saweria-card bg-[#FB7185] text-zinc-900 px-4 py-3 mb-5 font-bold">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="no-print saweria-card bg-[#FB7185] text-zinc-900 px-4 py-3 mb-5 font-bold">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script>
        function syncThemeButton() {
            const isDark = document.documentElement.classList.contains('dark');
            const icon = document.getElementById('themeIcon');
            const text = document.getElementById('themeText');
            if (icon && text) {
                icon.textContent = isDark ? '☀️' : '🌙';
                text.textContent = isDark ? 'Light' : 'Dark';
            }
        }
        function toggleDarkMode() {
            const html = document.documentElement;
            html.classList.toggle('dark');
            localStorage.setItem('sinarmart_theme', html.classList.contains('dark') ? 'dark' : 'light');
            syncThemeButton();
        }
        syncThemeButton();
    </script>
</body>
</html>