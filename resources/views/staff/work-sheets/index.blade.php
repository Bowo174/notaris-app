@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', $tasksOnly ? 'Task' : 'Data Lembar Kerja')

@push('styles')
    <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
    <style>
        #staff-work-sheets-table { width: 100% !important; min-width: 920px; }
        #staff-work-sheets-table th, #staff-work-sheets-table td { vertical-align: middle; }
    </style>
@endpush

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1 text-gray-800">{{ $tasksOnly ? 'Task' : 'Data Lembar Kerja' }}</h1>
        <p class="mb-0 text-gray-600">{{ $tasksOnly ? 'Data PPAT dan Notaris yang masih perlu dilengkapi dan divalidasi.' : 'Daftar data lembar kerja dari layanan yang diberikan kepada akun Staff ini.' }}</p>
    </div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <section class="bg-white border rounded shadow-sm p-3">
        @if ($tasksOnly)
            <div class="alert alert-info py-2"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Setelah data lengkap, centang konfirmasi validasi pada formulir. Submit akan menyimpan langsung ke lembar kerja PPAT atau Buku Akta Notaris.</div>
        @endif
        <div class="table-responsive">
            <table id="staff-work-sheets-table" class="table table-hover table-bordered mb-0">
                <thead class="thead-light"><tr><th>No.</th><th>Sumber</th><th>Kode Pemesanan</th><th>Pemohon</th><th>Layanan</th><th>Proses</th><th>Tanggal Akta</th><th>Status</th><th>Aksi</th></tr></thead>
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
            $('#staff-work-sheets-table').DataTable({
                processing: true,
                serverSide: false,
                ajax: @json($tasksOnly ? route('staff.tasks.index') : route('staff.work-sheets.index')),
                order: [[2, 'desc']],
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'workspace', name: 'workspace' },
                    { data: 'order_code', name: 'order_code' },
                    { data: 'applicant', name: 'applicant' },
                    { data: 'service_name', name: 'service_name' },
                    { data: 'action_name', name: 'action_name' },
                    { data: 'deed_date', name: 'deed_date' },
                    { data: 'status', name: 'status' },
                    { data: 'action', orderable: false, searchable: false }
                ],
                pageLength: 10,
                lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: {
                    emptyTable: @json($tasksOnly ? 'Tidak ada task yang perlu dilengkapi.' : 'Belum ada data lembar kerja untuk akses Staff ini.'),
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data', infoEmpty: 'Tidak ada data untuk ditampilkan',
                    infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...',
                    processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Data tidak ditemukan',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });
        });
    </script>
@endpush
