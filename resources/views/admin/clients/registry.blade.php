@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Data Client')

@push('styles')
    <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
    <style>
        #admin-clients-table { width: 100% !important; min-width: 980px; }
        #admin-clients-table th, #admin-clients-table td { vertical-align: middle; }
    </style>
@endpush

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1 text-gray-800">Data Client</h1>
        <p class="mb-0 text-gray-600">Daftar pemohon dari pemesanan PPAT dan Notaris.</p>
    </div>

    <ul class="nav nav-tabs mb-3" role="tablist" aria-label="Pilih data client berdasarkan role">
        <li class="nav-item"><a class="nav-link {{ $serviceType === 'PPAT' ? 'active' : '' }}" href="{{ route('admin.clients.index', ['service_type' => 'PPAT']) }}" @if ($serviceType === 'PPAT') aria-current="page" @endif>PPAT</a></li>
        <li class="nav-item"><a class="nav-link {{ $serviceType === 'Notaris' ? 'active' : '' }}" href="{{ route('admin.clients.index', ['service_type' => 'Notaris']) }}" @if ($serviceType === 'Notaris') aria-current="page" @endif>Notaris</a></li>
    </ul>

    <section class="bg-white border rounded shadow-sm p-3">
        <div class="table-responsive">
            <table id="admin-clients-table" class="table table-hover table-bordered mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>No.</th>
                        <th>Pemohon</th>
                        <th>NPWP</th>
                        <th>Jenis Pemohon</th>
                        <th>No. Telepon</th>
                        <th>Email</th>
                        <th>Layanan</th>
                        <th>Jumlah Pemesanan</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script>
        $(function () {
            $('#admin-clients-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: @json(route('admin.clients.index', ['service_type' => $serviceType])),
                order: [[1, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'client_display', name: 'name' },
                    { data: 'npwp', name: 'npwp', defaultContent: '-' },
                    { data: 'client_type_display', name: 'client_type', orderable: false, searchable: false },
                    { data: 'phone', name: 'phone', defaultContent: '-' },
                    { data: 'email', name: 'email', defaultContent: '-' },
                    { data: 'services_display', name: 'services_display', orderable: false },
                    { data: 'orders_count', name: 'orders_count', className: 'text-center' }
                ],
                pageLength: 10,
                lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: {
                    emptyTable: 'Belum ada pemohon pada role ini',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ pemohon',
                    infoEmpty: 'Tidak ada pemohon untuk ditampilkan',
                    infoFiltered: '(disaring dari _MAX_ pemohon)',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    loadingRecords: 'Memuat data...',
                    processing: 'Memproses...',
                    search: 'Cari:',
                    zeroRecords: 'Pemohon tidak ditemukan',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });
        });
    </script>
@endpush
