<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | Notaris App</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ asset('template_dashboard/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i&display=swap" rel="stylesheet"></noscript>
    <link href="{{ asset('template_dashboard/css/sb-admin-2.min.css') }}" rel="stylesheet">
    <style>
        .bg-gradient-primary { background-color: #174a45; background-image: linear-gradient(180deg, #205b54 10%, #123d39 100%); }
        .text-primary { color: #174a45 !important; }
        .border-left-primary { border-left-color: #174a45 !important; }
        .btn-primary { background-color: #174a45; border-color: #174a45; }
        .btn-primary:hover { background-color: #123d39; border-color: #123d39; }
        .sidebar-brand-text { font-size: .92rem; }
        #accordionSidebar, #content-wrapper { transition-duration: .28s; transition-timing-function: ease; }
        @media (prefers-reduced-motion: reduce) {
            #accordionSidebar, #content-wrapper { transition: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body id="page-top">
    <script>
        try {
            if (localStorage.getItem(@json('notaris.sidebar.collapsed.' . strtolower($role))) === 'true') {
                document.body.classList.add('sidebar-toggled');
            }
        } catch (error) {}
    </script>
    <div id="wrapper">
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="{{ route($dashboardRoute) }}">
                <span class="sidebar-brand-icon"><i class="fas fa-balance-scale" aria-hidden="true"></i></span>
                <span class="sidebar-brand-text mx-2">{{ $role }}</span>
            </a>
            <hr class="sidebar-divider my-0">
            <li class="nav-item {{ request()->routeIs($dashboardRoute) ? 'active' : '' }}">
                <a class="nav-link" href="{{ route($dashboardRoute) }}"><i class="fas fa-fw fa-tachometer-alt"></i><span>Dashboard</span></a>
            </li>
            @if ($role === 'Admin')
                <li class="nav-item {{ request()->routeIs('admin.services.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.services.index') }}"><i class="fas fa-fw fa-concierge-bell"></i><span>Layanan</span></a>
                </li>
                <li class="nav-item {{ request()->routeIs('admin.clients.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.clients.index') }}"><i class="fas fa-fw fa-address-book"></i><span>Data Client</span></a>
                </li>
            @elseif (in_array($role, ['Notaris', 'PPAT'], true))
                @if ($role === 'PPAT')
                    <li class="nav-item {{ request()->routeIs('ppat.orders.*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('ppat.orders.index') }}"><i class="fas fa-fw fa-clipboard-list"></i><span>Pemesanan</span></a>
                    </li>
                    <li class="nav-item {{ request()->routeIs('ppat.work-sheets.*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('ppat.work-sheets.index') }}"><i class="fas fa-fw fa-file-signature"></i><span>Lembar Kerja</span></a>
                    </li>
                    <li class="nav-item {{ request()->routeIs('ppat.reports.*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('ppat.reports.monthly') }}"><i class="fas fa-fw fa-chart-bar"></i><span>Laporan Bulanan</span></a>
                    </li>
                    <li class="nav-item {{ request()->routeIs('ppat.invoices.*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('ppat.invoices.index') }}"><i class="fas fa-fw fa-file-invoice-dollar"></i><span>Invoice</span></a>
                    </li>
                @else
                <li class="nav-item {{ request()->routeIs('notaris.orders.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('notaris.orders.index') }}"><i class="fas fa-fw fa-clipboard-list"></i><span>Pemesanan</span></a>
                </li>
                <li class="nav-item {{ request()->routeIs('notaris.invoices.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('notaris.invoices.index') }}"><i class="fas fa-fw fa-file-invoice-dollar"></i><span>Invoice</span></a>
                </li>
                <li class="nav-item {{ request()->routeIs('notaris.work-sheets.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('notaris.work-sheets.index') }}"><i class="fas fa-fw fa-book"></i><span>Buku Akta</span></a>
                </li>
                <li class="nav-item {{ request()->routeIs('notaris.reports.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('notaris.reports.monthly') }}"><i class="fas fa-fw fa-chart-bar"></i><span>Laporan Bulanan</span></a>
                </li>
                <li class="nav-item {{ request()->routeIs($workspaceRoute . '.services.*') ? 'active' : '' }}">
                    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#workspaceServices" aria-expanded="{{ request()->routeIs($workspaceRoute . '.services.*') ? 'true' : 'false' }}" aria-controls="workspaceServices">
                        <i class="fas fa-fw fa-concierge-bell"></i><span>Layanan</span>
                    </a>
                    <div id="workspaceServices" class="collapse {{ request()->routeIs($workspaceRoute . '.services.*') ? 'show' : '' }}">
                        <div class="bg-white py-2 collapse-inner rounded">
                            {{-- <h6 class="collapse-header">{{ $role }}</h6> --}}
                            <h6 class="collapse-header">Akta</h6>
                            <a class="collapse-item" href="{{ route($dashboardRoute) }}">Ringkasan</a>
                            @foreach (($accessibleServices ?? collect()) as $menuService)
                                <a class="collapse-item {{ request()->route('service')?->id === $menuService->id ? 'active' : '' }}" href="{{ route($workspaceRoute . '.services.show', $menuService) }}">
                                    {{ $menuService->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </li>
                <li class="nav-item {{ request()->routeIs($workspaceRoute . '.clients.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route($workspaceRoute . '.clients.index') }}"><i class="fas fa-fw fa-address-book"></i><span>Data Client</span></a>
                </li>
                @endif
            @endif
            <hr class="sidebar-divider">
            <div class="sidebar-heading">Akun</div>
            <li class="nav-item">
                <span class="nav-link"><i class="fas fa-fw fa-user-shield"></i><span>{{ $role }}</span></span>
            </li>
            <hr class="sidebar-divider d-none d-md-block">
            <div class="text-center d-none d-md-inline"><button class="rounded-circle border-0" id="sidebarToggle" aria-label="Tutup menu"></button></div>
        </ul>
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow-sm">
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3" aria-label="Buka menu"><i class="fa fa-bars"></i></button>
                    <ul class="navbar-nav ml-auto align-items-center">
                        <li class="nav-item mr-3 d-none d-sm-inline text-gray-600 small">{{ $role }}</li>
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small">{{ auth()->user()->name }}</span>
                                <img class="img-profile rounded-circle" src="{{ asset('template_dashboard/img/undraw_profile.svg') }}" alt="">
                            </a>
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
                                <div class="dropdown-item-text small text-gray-600">{{ auth()->user()->email }}</div>
                                <div class="dropdown-divider"></div>
                                <form method="POST" action="{{ route('logout') }}">@csrf
                                    <button class="dropdown-item" type="submit"><i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>Keluar</button>
                                </form>
                            </div>
                        </li>
                    </ul>
                </nav>
                <main class="container-fluid">
                    @yield('content')
                </main>
            </div>
            <footer class="sticky-footer bg-white"><div class="container my-auto"><div class="copyright text-center my-auto"><span>Notaris App</span></div></div></footer>
        </div>
    </div>
    <a class="scroll-to-top rounded" href="#page-top" aria-label="Kembali ke atas"><i class="fas fa-angle-up"></i></a>
    <script src="{{ asset('template_dashboard/vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/jquery-easing/jquery.easing.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/js/sb-admin-2.min.js') }}"></script>
    @stack('scripts')
    <script>
        (function () {
            const sidebarKey = @json('notaris.sidebar.collapsed.' . strtolower($role));
            const sidebar = document.getElementById('accordionSidebar');

            if (sidebar && document.body.classList.contains('sidebar-toggled')) {
                sidebar.classList.add('toggled');
            }

            document.getElementById('sidebarToggle')?.addEventListener('click', saveSidebarState);
            document.getElementById('sidebarToggleTop')?.addEventListener('click', saveSidebarState);

            function saveSidebarState() {
                window.setTimeout(function () {
                    try {
                        localStorage.setItem(sidebarKey, String(sidebar?.classList.contains('toggled') ?? false));
                    } catch (error) {}
                }, 0);
            }

        })();
    </script>
</body>
</html>
