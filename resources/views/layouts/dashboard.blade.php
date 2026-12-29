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
        #accordionSidebar { position: sticky; top: 0; align-self: flex-start; height: 100vh; min-height: 100vh; overflow-y: auto; overflow-x: hidden; flex-shrink: 0; }
        #workspaceServices .collapse-inner { max-height: min(65vh, 36rem); overflow-y: auto; }
        #workspaceServices .collapse-item { height: auto; min-height: 2.25rem; white-space: normal; overflow-wrap: anywhere; line-height: 1.3; padding-top: .55rem; padding-bottom: .55rem; }
        #accordionSidebar, #content-wrapper { transition-duration: .28s; transition-timing-function: ease; }
        .app-pdf-backdrop { position: fixed; inset: 0; z-index: 1089; background: rgba(0, 0, 0, .58); opacity: 0; visibility: hidden; transition: opacity .28s ease, visibility .28s ease; }
        .app-pdf-backdrop.open { opacity: 1; visibility: visible; }
        .app-pdf-drawer { position: fixed; z-index: 1090; top: 0; right: 0; width: min(940px, 94vw); height: 100vh; height: 100dvh; background: #fff; box-shadow: -10px 0 35px rgba(0, 0, 0, .24); transform: translateX(102%); transition: transform .3s ease; display: flex; flex-direction: column; }
        .app-pdf-drawer.open { transform: translateX(0); }
        .app-pdf-drawer-header { min-height: 64px; padding: .75rem 1rem; border-bottom: 1px solid #e3e6f0; display: flex; align-items: center; justify-content: space-between; }
        .app-pdf-drawer iframe { border: 0; flex: 1; width: 100%; min-height: 0; background: #f8f9fc; }
        body.app-pdf-open { overflow: hidden; }
        @media (prefers-reduced-motion: reduce) {
            #accordionSidebar, #content-wrapper, .app-pdf-backdrop, .app-pdf-drawer { transition: none !important; }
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
            @if ($role !== 'Staff')
                <li class="nav-item {{ request()->routeIs($dashboardRoute) ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route($dashboardRoute) }}"><i class="fas fa-fw fa-tachometer-alt"></i><span>Dashboard</span></a>
                </li>
            @endif
            @if ($role === 'Admin')
                <li class="nav-item {{ request()->routeIs('admin.services.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.services.index') }}"><i class="fas fa-fw fa-concierge-bell"></i><span>Layanan</span></a>
                </li>
                <li class="nav-item {{ request()->routeIs('admin.clients.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.clients.index') }}"><i class="fas fa-fw fa-address-book"></i><span>Data Client</span></a>
                </li>
                <li class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.users.index') }}"><i class="fas fa-fw fa-users-cog"></i><span>Akun &amp; Role</span></a>
                </li>
                <li class="nav-item {{ request()->routeIs('admin.backup.*') ? 'active' : '' }}">
                    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#adminBackups" aria-expanded="{{ request()->routeIs('admin.backup.*') ? 'true' : 'false' }}" aria-controls="adminBackups"><i class="fas fa-fw fa-download"></i><span>Backup Data</span></a>
                    <div id="adminBackups" class="collapse {{ request()->routeIs('admin.backup.*') ? 'show' : '' }}"><div class="bg-white py-2 collapse-inner rounded"><h6 class="collapse-header">Pilih layanan</h6><a class="collapse-item" href="{{ route('admin.backup.download', ['workspace' => 'PPAT']) }}">Backup PPAT</a><a class="collapse-item" href="{{ route('admin.backup.download', ['workspace' => 'Notaris']) }}">Backup Notaris</a></div></div>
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
            @elseif ($role === 'Staff')
                <li class="nav-item {{ request()->routeIs('staff.tasks.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('staff.tasks.index') }}"><i class="fas fa-fw fa-tasks"></i><span>Task</span></a>
                </li>
                <li class="nav-item {{ request()->routeIs('staff.work-sheets.*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('staff.work-sheets.index') }}"><i class="fas fa-fw fa-file-signature"></i><span>Data Lembar Kerja</span></a>
                </li>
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
    <div class="app-pdf-backdrop" id="app-pdf-backdrop" aria-hidden="true"></div>
    <aside class="app-pdf-drawer" id="app-pdf-drawer" role="dialog" aria-modal="true" aria-labelledby="app-pdf-title" aria-hidden="true">
        <header class="app-pdf-drawer-header">
            <h2 class="h6 mb-0 text-truncate" id="app-pdf-title">Pratinjau PDF</h2>
            <button type="button" class="btn btn-sm btn-light ml-3" id="app-pdf-close" aria-label="Tutup pratinjau"><i class="fas fa-times" aria-hidden="true"></i></button>
        </header>
        <iframe id="app-pdf-frame" title="Pratinjau berkas PDF" src="about:blank"></iframe>
    </aside>
    <script src="{{ asset('template_dashboard/vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/jquery-easing/jquery.easing.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/js/sb-admin-2.min.js') }}"></script>
    @if ($role === 'Admin')
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            (() => {
                let backupConfirmationOpen = false;
                document.addEventListener('click', async event => {
                    const link = event.target.closest('a[href*="/admin/backup?"]');
                    if (!link) return;
                    event.preventDefault();
                    if (backupConfirmationOpen || link.dataset.backupPending === 'true') return;
                    backupConfirmationOpen = true;
                    link.dataset.backupPending = 'true';
                    link.classList.add('disabled');
                    let startedDownload = false;
                    try {
                        const result = await Swal.fire({
                            icon: 'question',
                            title: 'Unduh backup?',
                            text: 'Sistem akan menyiapkan arsip data dan berkas '+(new URL(link.href).searchParams.get('workspace') || '')+'. Proses ini bisa memerlukan waktu.',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, siapkan backup',
                            cancelButtonText: 'Batal',
                            confirmButtonColor: '#174a45',
                            allowOutsideClick: false
                        });
                        if (!result.isConfirmed) return;
                        const frame = document.createElement('iframe');
                        frame.hidden = true;
                        frame.src = link.href;
                        document.body.appendChild(frame);
                        startedDownload = true;
                        window.setTimeout(() => frame.remove(), 120000);
                    } finally {
                        if (startedDownload) {
                            window.setTimeout(() => {
                                backupConfirmationOpen = false;
                                link.dataset.backupPending = 'false';
                                link.classList.remove('disabled');
                            }, 5000);
                        } else {
                            backupConfirmationOpen = false;
                            link.dataset.backupPending = 'false';
                            link.classList.remove('disabled');
                        }
                    }
                });
            })();
        </script>
    @endif
    <script>
        (() => {
            const drawer = document.getElementById('app-pdf-drawer');
            const backdrop = document.getElementById('app-pdf-backdrop');
            const frame = document.getElementById('app-pdf-frame');
            const title = document.getElementById('app-pdf-title');
            const closeButton = document.getElementById('app-pdf-close');
            let previousFocus = null;

            function openPreview({ url, name, trigger }) {
                if (!url) return;
                previousFocus = trigger || document.activeElement;
                title.textContent = name || 'Pratinjau PDF';
                frame.src = url;
                drawer.setAttribute('aria-hidden', 'false');
                backdrop.setAttribute('aria-hidden', 'false');
                document.body.classList.add('app-pdf-open');
                requestAnimationFrame(() => {
                    drawer.classList.add('open');
                    backdrop.classList.add('open');
                    closeButton.focus();
                });
            }

            function closePreview() {
                drawer.classList.remove('open');
                backdrop.classList.remove('open');
                drawer.setAttribute('aria-hidden', 'true');
                backdrop.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('app-pdf-open');
                frame.src = 'about:blank';
                if (previousFocus?.isConnected) previousFocus.focus();
            }

            document.addEventListener('click', event => {
                const trigger = event.target.closest('[data-pdf-preview], [data-pdf-preview-url]');
                if (!trigger) return;
                event.preventDefault();
                openPreview({
                    url: trigger.dataset.pdfPreviewUrl || trigger.href,
                    name: trigger.dataset.pdfPreviewTitle || trigger.dataset.fileName || trigger.textContent.trim(),
                    trigger,
                });
            });
            window.addEventListener('app:pdf-preview', event => openPreview(event.detail || {}));
            closeButton.addEventListener('click', closePreview);
            backdrop.addEventListener('click', closePreview);
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && drawer.classList.contains('open')) closePreview();
            });
        })();
    </script>
    @stack('scripts')
    <script>
        (function () {
            const sidebarKey = @json('notaris.sidebar.collapsed.' . strtolower($role));
            const sidebar = document.getElementById('accordionSidebar');

            if (sidebar && document.body.classList.contains('sidebar-toggled')) {
                sidebar.classList.add('toggled');
            }

            const servicesLink = sidebar?.querySelector('[data-target="#workspaceServices"]');
            const servicesMenu = document.getElementById('workspaceServices');
            const sidebarToggle = document.getElementById('sidebarToggle');

            if (sidebar?.classList.contains('toggled') && servicesMenu?.classList.contains('show')) {
                sidebarToggle?.click();
                saveSidebarState();
            }

            servicesLink?.addEventListener('click', function (event) {
                if (!sidebar?.classList.contains('toggled')) return;
                event.preventDefault();
                event.stopImmediatePropagation();
                sidebarToggle?.click();
                this.classList.remove('collapsed');
                this.setAttribute('aria-expanded', 'true');
                if (window.jQuery && servicesMenu) window.jQuery(servicesMenu).collapse('show');
            }, true);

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
