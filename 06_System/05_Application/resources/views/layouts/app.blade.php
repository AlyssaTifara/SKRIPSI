<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ASA Smart Farming')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-collapsed: 76px;
            --sidebar-bg: #198754;
            --sidebar-hover: rgba(255,255,255,.13);
        }

        body {
            background: #f5f7f6;
        }

        .app-sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 1040;
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: white;
            display: flex;
            flex-direction: column;
            transition: width .25s ease, transform .25s ease;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .sidebar-brand {
            min-height: 76px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,.18);
            white-space: nowrap;
        }

        .brand-logo {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: white;
            color: #198754;
            font-weight: 800;
            font-size: 15px;
        }

        .brand-name {
            font-weight: 700;
            font-size: 15px;
        }

        .sidebar-nav {
            padding: 16px 12px;
            flex: 1;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 14px;
            min-height: 46px;
            padding: 10px 13px;
            margin-bottom: 5px;
            border-radius: 8px;
            color: rgba(255,255,255,.88);
            text-decoration: none;
            white-space: nowrap;
            transition: background .15s;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            color: white;
            background: var(--sidebar-hover);
        }

        .sidebar-link.active {
            font-weight: 700;
            box-shadow: inset 3px 0 white;
        }

        .nav-icon {
            width: 24px;
            flex-shrink: 0;
            text-align: center;
            font-size: 18px;
        }

        .sidebar-footer {
            padding: 16px 12px;
            border-top: 1px solid rgba(255,255,255,.18);
            overflow: hidden;
        }

        .user-name {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 13px;
            margin: 0 10px 10px;
        }

        .sidebar-toggle {
            position: absolute;
            top: 22px;
            right: 12px;
            border: 0;
            background: transparent;
            color: white;
            font-size: 22px;
            line-height: 1;
            padding: 4px 8px;
        }

        .app-main {
            min-height: 100vh;
            margin-left: var(--sidebar-width);
            transition: margin-left .25s ease;
        }

        .app-content {
            padding: 28px;
        }

        body.sidebar-collapsed .app-sidebar {
            width: var(--sidebar-collapsed);
        }

        body.sidebar-collapsed .app-main {
            margin-left: var(--sidebar-collapsed);
        }

        body.sidebar-collapsed .brand-name,
        body.sidebar-collapsed .sidebar-link span:not(.nav-icon),
        body.sidebar-collapsed .user-name,
        body.sidebar-collapsed .logout-label {
            display: none;
        }

        body.sidebar-collapsed .sidebar-brand {
            padding-left: 18px;
        }

        body.sidebar-collapsed .sidebar-link {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }

        body.sidebar-collapsed .sidebar-link.active {
            box-shadow: inset 3px 0 white;
        }

        body.sidebar-collapsed .sidebar-footer {
            padding-left: 10px;
            padding-right: 10px;
        }

        .app-toast {
            min-width: 320px;
            max-width: 420px;
            border-left: 5px solid #198754 !important;
            border-radius: 10px;
        }

        .toast-icon {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #d1e7dd;
            color: #146c43;
            border-radius: 50%;
            font-size: 20px;
            font-weight: bold;
            flex-shrink: 0;
        }

        .sidebar-overlay {
            display: none;
        }

        @media (max-width: 768px) {
            .app-sidebar {
                width: var(--sidebar-width);
                transform: translateX(-100%);
            }

            body.mobile-sidebar-open .app-sidebar {
                transform: translateX(0);
            }

            .app-main,
            body.sidebar-collapsed .app-main {
                margin-left: 0;
            }

            body.sidebar-collapsed .app-sidebar {
                width: var(--sidebar-width);
            }

            body.sidebar-collapsed .brand-name,
            body.sidebar-collapsed .sidebar-link span:not(.nav-icon),
            body.sidebar-collapsed .user-name,
            body.sidebar-collapsed .logout-label {
                display: initial;
            }

            body.sidebar-collapsed .sidebar-brand {
                padding-left: 20px;
            }

            body.sidebar-collapsed .sidebar-link {
                justify-content: flex-start;
                padding: 10px 13px;
            }

            .app-content {
                padding: 20px 14px;
            }

            body.mobile-sidebar-open .sidebar-overlay {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 1030;
                background: rgba(0,0,0,.35);
            }

            .sidebar-toggle {
                right: 12px;
            }

            body.sidebar-collapsed .sidebar-toggle {
                right: 12px;
            }
        }
    </style>
</head>

<body>

<aside class="app-sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo">ASA</div>
        <span class="brand-name">ASA Smart Farming</span>

        <button
            type="button"
            class="sidebar-toggle"
            id="sidebarToggle"
            aria-label="Ciutkan atau buka menu"
            title="Ciutkan atau buka menu"
        >☰</button>
    </div>

    <nav class="sidebar-nav">
        <a href="{{ route('dashboard') }}"
           class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="nav-icon">⌂</span><span>Dashboard</span>
        </a>

        <a href="{{ route('plots.index') }}"
           class="sidebar-link {{ request()->routeIs('plots.*') ? 'active' : '' }}">
            <span class="nav-icon">▦</span><span>Lahan</span>
        </a>

        <a href="{{ route('planting-cycles.index') }}"
           class="sidebar-link {{ request()->routeIs('planting-cycles.*') ? 'active' : '' }}">
            <span class="nav-icon">♧</span><span>Siklus Tanam</span>
        </a>

        <a href="{{ route('predictions.index') }}"
           class="sidebar-link {{ request()->routeIs('predictions.*') ? 'active' : '' }}">
            <span class="nav-icon">⌁</span><span>Prediksi</span>
        </a>

        <a href="{{ route('harvests.index') }}"
           class="sidebar-link {{ request()->routeIs('harvests.*') ? 'active' : '' }}">
            <span class="nav-icon">▤</span><span>Panen</span>
        </a>

        <a href="{{ route('population-updates.index') }}"
           class="sidebar-link {{ request()->routeIs('population-updates.*') ? 'active' : '' }}">
            <span class="nav-icon">♙</span><span>Populasi Ayam</span>
        </a>

        <a href="{{ route('feed-calculations.index') }}"
           class="sidebar-link {{ request()->routeIs('feed-calculations.*') ? 'active' : '' }}">
            <span class="nav-icon">◉</span><span>Kebutuhan Pakan</span>
        </a>

        <a href="{{ route('capacity-calculations.index') }}"
           class="sidebar-link {{ request()->routeIs('capacity-calculations.*') ? 'active' : '' }}">
            <span class="nav-icon">▥</span><span>Kapasitas Ayam</span>
        </a>

        <a href="{{ route('formulations.index') }}"
           class="sidebar-link {{ request()->routeIs('formulations.*') ? 'active' : '' }}">
            <span class="nav-icon">☷</span><span>Referensi Formulasi</span>
        </a>

        <a href="{{ route('formulation-calculations.index') }}"
           class="sidebar-link {{ request()->routeIs('formulation-calculations.*') ? 'active' : '' }}">
            <span class="nav-icon">∑</span><span>Kalkulasi Formulasi</span>
        </a>

        <a href="{{ route('reports.index') }}"
           class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <span class="nav-icon">▧</span><span>Laporan</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <span class="user-name">{{ auth()->user()->name }}</span>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-outline-light btn-sm w-100">
                <span class="logout-label">Keluar</span>
                <span class="logout-icon">↪</span>
            </button>
        </form>
    </div>
</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<main class="app-main">
    <div class="app-content">
        @yield('content')
    </div>
</main>

@if (session('success'))
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090;">
        <div
            id="appToast"
            class="toast app-toast shadow"
            role="status"
            aria-live="polite"
            aria-atomic="true"
            data-bs-delay="4000"
        >
            <div class="toast-header border-0 pb-1">
                <span class="toast-icon me-2">✓</span>
                <strong class="me-auto text-success">Berhasil</strong>
                <small class="text-muted">Pemberitahuan</small>

                <button type="button" class="btn-close ms-2"
                        data-bs-dismiss="toast" aria-label="Tutup"></button>
            </div>

            <div class="toast-body pt-1 pb-3">
                {{ session('success') }}
            </div>
        </div>
    </div>
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const toggleButton = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');

    toggleButton.addEventListener('click', function () {
        if (window.innerWidth <= 768) {
            document.body.classList.toggle('mobile-sidebar-open');
        } else {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem(
                'asa-sidebar-collapsed',
                document.body.classList.contains('sidebar-collapsed')
            );
        }
    });

    overlay.addEventListener('click', function () {
        document.body.classList.remove('mobile-sidebar-open');
    });

    if (window.innerWidth > 768 &&
        localStorage.getItem('asa-sidebar-collapsed') === 'true') {
        document.body.classList.add('sidebar-collapsed');
    }

    @if (session('success'))
        document.addEventListener('DOMContentLoaded', function () {
            const toastElement = document.getElementById('appToast');

            if (toastElement) {
                new bootstrap.Toast(toastElement).show();
            }
        });
    @endif
</script>

</body>
</html>
