@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', $service->name)

@if ($role === 'Notaris')
    @push('styles')
        <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
        <style>
            #notaris-service-clients-table { min-width: 1240px; }
            #notaris-service-clients-table th, #notaris-service-clients-table td { white-space: nowrap; vertical-align: middle; }
        </style>
    @endpush
@endif

@section('content')
    <div class="mb-4">
        <a href="{{ route($dashboardRoute) }}" class="small text-primary"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke ringkasan</a>
        <h1 class="h3 mt-2 mb-1 text-gray-800">{{ $service->name }}</h1>
        <p class="mb-0 text-gray-600">Detail layanan {{ $role }}.</p>
    </div>

    <div class="row mb-4">
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="border-left-primary bg-white shadow-sm p-3 h-100">
                <div class="small text-muted mb-1">Kode Layanan</div><div class="font-weight-bold">{{ $service->code }}</div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="border-left-success bg-white shadow-sm p-3 h-100">
                <div class="small text-muted mb-1">Jenis</div><div class="font-weight-bold">{{ $service->service_type }}</div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="border-left-info bg-white shadow-sm p-3 h-100">
                <div class="small text-muted mb-1">Harga Dasar</div><div class="font-weight-bold">{{ $service->base_price === null ? '-' : 'Rp ' . number_format($service->base_price, 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="border-left-warning bg-white shadow-sm p-3 h-100">
                <div class="small text-muted mb-1">Estimasi</div><div class="font-weight-bold">{{ $service->estimated_duration === null ? '-' : $service->estimated_duration . ' ' . $service->estimate_unit }}</div>
            </div>
        </div>
    </div>

    <section class="mb-3"><h2 class="h5 font-weight-bold text-gray-800">{{ $role === 'PPAT' ? 'Pemesanan untuk layanan ini' : 'Client untuk layanan ini' }}</h2></section>
    @if ($role === 'PPAT')
        <div class="table-responsive bg-white border rounded shadow-sm">
            <table class="table table-hover mb-0"><thead class="thead-light"><tr><th>Pemohon</th><th>Judul</th><th>Status</th><th>Tanggal</th><th></th></tr></thead><tbody>
                @forelse ($orders as $order)<tr><td>{{ $order->client_name_snapshot }}<div class="small text-muted">{{ $order->client_nik_snapshot ?: '-' }}</div></td><td>{{ $order->title }}</td><td>{{ $order->status }}</td><td>{{ $order->created_at->format('d/m/Y') }}</td><td class="text-right"><a class="btn btn-sm btn-outline-primary" href="{{ route('ppat.orders.show', $order) }}">Detail</a></td></tr>
                @empty<tr><td colspan="5" class="text-center text-muted py-4">Belum ada pemesanan untuk layanan ini.</td></tr>@endforelse
            </tbody></table>
        </div>
        <div class="mt-3">{{ $orders->links() }}</div>
    @else
    <div class="bg-white border rounded shadow-sm p-3">
        <table id="notaris-service-clients-table" class="table table-hover table-bordered mb-0" style="width:100%">
            <thead class="thead-light"><tr><th>No.</th><th>Nama Pemohon</th><th>NIK</th><th>NPWP</th><th>Jenis Pemohon</th><th>No. Telepon</th><th>Email</th><th>Jumlah Pemesanan</th><th>Aksi</th></tr></thead><tbody></tbody>
        </table>
    </div>
    @endif
@endsection

@if ($role === 'Notaris')
    @push('scripts')
        <script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
        <script>
        $(function () {
            $('#notaris-service-clients-table').DataTable({
                processing: true, serverSide: true, scrollX: true, autoWidth: false,
                ajax: @json(route('notaris.services.show', $service)), order: [[1, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false }, { data: 'name', name: 'name' },
                    { data: 'nik', name: 'nik' }, { data: 'npwp', name: 'npwp' },
                    { data: 'client_type_display', name: 'client_type', orderable: false }, { data: 'phone', name: 'phone' },
                    { data: 'email', name: 'email' }, { data: 'orders_count', name: 'orders_count', searchable: false },
                    { data: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ], pageLength: 10, lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: { emptyTable: 'Belum ada pemohon untuk layanan ini', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ pemohon', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Pemohon tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' } }
            });
        });
        </script>
    @endpush
@endif
