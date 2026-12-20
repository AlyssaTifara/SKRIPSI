<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ASA Smart Farming')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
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
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="{{ route('plots.index') }}">
            ASA Smart Farming
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('plots.index') }}">Lahan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('planting-cycles.index') }}">Siklus Tanam</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('predictions.index') }}">Prediksi</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('harvests.index') }}">Panen</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('feed-calculations.index') }}">Kebutuhan Pakan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('capacity-calculations.index') }}">Kapasitas Ayam</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('formulations.index') }}">Formulasi Pakan</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-3 text-white">
                <span>{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-outline-light btn-sm">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</nav>

<main class="container-fluid px-4 py-4">
    @yield('content')
</main>

@if (session('success'))
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090;">
        <div id="appToast" class="toast app-toast shadow"
             role="status" aria-live="polite" aria-atomic="true"
             data-bs-delay="4000">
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

@if (session('success'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toastElement = document.getElementById('appToast');

        if (toastElement) {
            const toast = new bootstrap.Toast(toastElement);
            toast.show();
        }
    });
</script>
@endif

</body>
</html>