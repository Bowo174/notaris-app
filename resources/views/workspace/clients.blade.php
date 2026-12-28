@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])
@section('title', 'Data Client')
@push('styles')<link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">@endpush
@section('content')
    <div class="mb-4"><h1 class="h3 mb-1 text-gray-800">Data Client</h1><p class="mb-0 text-gray-600">Client dengan layanan bertipe {{ $role }}.</p></div>
    <div class="table-responsive bg-white border rounded shadow-sm p-3">
        <table id="workspace-clients-table" class="table table-hover table-bordered mb-0" style="width:100%">
            <thead class="thead-light"><tr><th>No.</th><th>Nama Pemohon</th><th>NIK</th><th>NPWP</th><th>Jenis Pemohon</th><th>No. Telepon</th><th>Email</th><th>Layanan</th><th>Jumlah Pemesanan</th><th>Aksi</th></tr></thead><tbody></tbody>
        </table>
    </div>
@endsection
@push('scripts')
    <script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script>
        $(function () {
            $('#workspace-clients-table').DataTable({
                processing: true, serverSide: true, ajax: @json(route($workspaceRoute . '.clients.index')),
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'name', name: 'name' }, { data: 'nik', name: 'nik' },
                    { data: 'npwp', name: 'npwp' }, { data: 'client_type_display', name: 'client_type', orderable: false },
                    { data: 'phone', name: 'phone' }, { data: 'email', name: 'email' },
                    { data: 'services_display', name: 'services_display', orderable: false, searchable: false },
                    { data: 'orders_count', name: 'orders_count', searchable: false, className: 'text-center' },
                    { data: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ], pageLength: 10, lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: { emptyTable: 'Belum ada pemohon pada layanan {{ $role }}', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ pemohon', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Pemohon tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' } }
            });
        });
    </script>
@endpush
