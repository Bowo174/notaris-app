@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Dashboard ' . $role)

@section('content')
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800">Dashboard {{ $role }}</h1>
            <p class="mb-0 text-gray-600">Selamat datang, {{ auth()->user()->name }}.</p>
        </div>
    </div>

    @if ($role === 'Admin')
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <p class="text-gray-600 mb-2">Ringkasan akun dan aktivitas untuk layanan PPAT dan Notaris.</p>
            <a class="btn btn-primary mb-2" href="{{ route('admin.users.index') }}"><i class="fas fa-users-cog mr-1" aria-hidden="true"></i>Kelola Akun &amp; Role</a>
        </div>

        <div class="row mb-2">
            <div class="col-6 col-xl-3 mb-3"><div class="bg-white border-left-primary shadow-sm p-3 h-100"><div class="small text-muted">Total Akun</div><div class="h4 font-weight-bold mb-0">{{ number_format($userCounts['total']) }}</div><a class="small" href="{{ route('admin.users.index') }}">Kelola akun</a></div></div>
            <div class="col-6 col-xl-3 mb-3"><div class="bg-white border-left-danger shadow-sm p-3 h-100"><div class="small text-muted">Admin</div><div class="h4 font-weight-bold mb-0">{{ number_format($userCounts['admin']) }}</div></div></div>
            <div class="col-6 col-xl-3 mb-3"><div class="bg-white border-left-info shadow-sm p-3 h-100"><div class="small text-muted">Staff</div><div class="h4 font-weight-bold mb-0">{{ number_format($userCounts['staff']) }}</div></div></div>
            <div class="col-6 col-xl-3 mb-3"><div class="bg-white border-left-success shadow-sm p-3 h-100"><div class="small text-muted">Layanan Terdaftar</div><div class="h4 font-weight-bold mb-0">{{ number_format($roleSummary->sum('services')) }}</div><a class="small" href="{{ route('admin.services.index') }}">Kelola layanan</a></div></div>
        </div>

        <div class="row">
            @foreach (['Notaris', 'PPAT'] as $serviceRole)
                @php($summary = $roleSummary[$serviceRole])
                <div class="col-xl-6 mb-4">
                    <section class="bg-white border rounded shadow-sm p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h5 font-weight-bold mb-0">{{ $serviceRole }}</h2><a class="small" href="{{ route('admin.clients.index', ['service_type' => $serviceRole]) }}">Data client</a></div><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.backup.download', ['workspace' => $serviceRole]) }}"><i class="fas fa-download mr-1" aria-hidden="true"></i>Unduh Backup</a></div>
                        <div class="row">
                            <div class="col-6 mb-3"><div class="small text-muted">Akun</div><div class="h5 font-weight-bold mb-0">{{ number_format($summary['users']) }}</div><a class="small" href="{{ route('admin.users.index', ['role' => $serviceRole]) }}">Lihat akun</a></div>
                            <div class="col-6 mb-3"><div class="small text-muted">Layanan</div><div class="h5 font-weight-bold mb-0">{{ number_format($summary['services']) }}</div><a class="small" href="{{ route('admin.services.index', ['service_type' => $serviceRole]) }}">Lihat layanan</a></div>
                            <div class="col-6 mb-3"><div class="small text-muted">Pemesanan</div><div class="h5 font-weight-bold mb-0">{{ number_format($summary['orders']) }}</div></div>
                            <div class="col-6 mb-3"><div class="small text-muted">{{ $serviceRole === 'PPAT' ? 'Lembar Kerja' : 'Buku Akta' }}</div><div class="h5 font-weight-bold mb-0">{{ number_format($summary['book_count']) }}</div></div>
                            <div class="col-6"><div class="small text-muted">Invoice</div><div class="h5 font-weight-bold mb-0">{{ number_format($summary['invoices']) }}</div></div>
                            <div class="col-6"><div class="small text-muted">Nilai Invoice</div><div class="h5 font-weight-bold mb-0">Rp {{ number_format($summary['invoice_total'], 0, ',', '.') }}</div></div>
                        </div>
                    </section>
                </div>
            @endforeach
        </div>

        <section class="bg-white border rounded shadow-sm p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h6 font-weight-bold mb-0">Akun Terbaru</h2><a class="small" href="{{ route('admin.users.index') }}">Semua akun</a></div>
            <div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead class="thead-light"><tr><th>Nama</th><th>Email</th><th>Role</th><th>Dibuat</th></tr></thead><tbody>
                @forelse ($recentUsers as $user)<tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->getRoleNames()->implode(', ') ?: 'Belum ada role' }}</td><td>{{ $user->created_at?->format('d/m/Y') ?: '-' }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-3">Belum ada akun.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    @else
    <div class="row">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow-sm h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Akun aktif</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ auth()->user()->name }}</div>
                        </div>
                        <div class="col-auto"><i class="fas fa-user-check fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow-sm h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Hak akses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $role }}</div>
                        </div>
                        <div class="col-auto"><i class="fas fa-user-shield fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Notaris App</h2></div>
        <div class="card-body">Anda masuk sebagai <strong>{{ $role }}</strong>. Menu dan akses aplikasi akan mengikuti role akun Anda.</div>
    </div>
    @endif
@endsection
