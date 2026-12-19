<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Download Aplikasi Mobile') - Tata Metal Lestari</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            min-height: 100vh;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 24px;
        }
        .brand-text {
            color: #135b9f;
            font-weight: 800;
            letter-spacing: 0.3px;
            font-size: 16px;
        }
    </style>
    @stack('css')
</head>
<body>
    <header class="topbar d-flex align-items-center justify-content-between sticky-top shadow-sm">
        <a href="{{ route('welcome') }}" class="d-flex align-items-center gap-2 text-decoration-none">
            <img src="{{ asset('assets/img/Logo TML.png') }}" alt="TML" height="34" onerror="this.style.display='none'">
            <span class="brand-text">TATA METAL LESTARI</span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('welcome') }}" class="btn btn-light border btn-sm px-3" style="border-radius: 8px; font-weight: 600;">
                <i class="fas fa-home me-1"></i> Menu Utama
            </a>
            @if(Auth::check())
            <div class="d-flex align-items-center gap-2">
                <div class="text-end d-none d-sm-block" style="line-height: 1.2;">
                    <div class="fw-semibold" style="font-size: 13px; color: #1e293b;">{{ Auth::user()->name }}</div>
                    <div class="text-muted" style="font-size: 11px;">
                        {{ Auth::user()->role == 5 ? 'Super Admin' : (Auth::user()->role == 0 ? 'Admin' : 'Pegawai') }}
                    </div>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold"
                     style="width: 34px; height: 34px; background-color: #135b9f; font-size: 14px;">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
            </div>
            @endif
        </div>
    </header>

    <main class="container-xl py-4">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    @stack('js')
</body>
</html>
