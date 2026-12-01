@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Laporan Bulanan PPAT')

@push('styles')
    <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">Laporan Bulanan</h1><p class="mb-0 text-gray-600">Lembar kerja berdasarkan bulan, jenis data, dan status. Non-Akta menggunakan tanggal pembaruan lembar kerja.</p></div>
    </div>
    @if (session('report_error'))<div class="alert alert-warning">{{ session('report_error') }}</div>@endif

    <form method="GET" action="{{ route('ppat.reports.monthly') }}" class="form-row align-items-end mb-3">
        <div class="form-group col-sm-4 col-md-2"><label for="report-month">Bulan</label><select id="report-month" name="month" class="form-control">
            @foreach ($months as $index => $monthName)<option value="{{ $index + 1 }}" @selected($month === $index + 1)>{{ $monthName }}</option>@endforeach
        </select></div>
        <div class="form-group col-sm-3 col-md-2"><label for="report-year">Tahun</label><input id="report-year" type="number" name="year" min="2000" max="2100" class="form-control" value="{{ $year }}" required></div>
        <div class="form-group col-sm-4 col-md-2"><label for="report-process-type">Jenis Data</label><select id="report-process-type" name="process_type" class="form-control"><option value="Semua" @selected($processType === 'Semua')>Semua</option><option value="Akta" @selected($processType === 'Akta')>Akta</option><option value="Non-Akta" @selected($processType === 'Non-Akta')>Non-Akta</option></select></div>
        <div class="form-group col-sm-4 col-md-2"><label for="report-status">Status</label><select id="report-status" name="status" class="form-control"><option value="Lengkap" @selected($status === 'Lengkap')>Lengkap</option><option value="Belum lengkap" @selected($status === 'Belum lengkap')>Belum lengkap</option><option value="Semua" @selected($status === 'Semua')>Semua status</option></select></div>
        <div class="form-group col-sm-auto"><button class="btn btn-outline-primary" type="submit"><i class="fas fa-filter mr-1" aria-hidden="true"></i>Tampilkan</button></div>
        @if ($processType !== 'Non-Akta' && $status === 'Lengkap')
            <div class="form-group col-sm-auto ml-sm-auto"><a href="{{ route('ppat.reports.monthly.download', ['month' => $month, 'year' => $year]) }}" download class="btn btn-primary"><i class="fas fa-file-download mr-1" aria-hidden="true"></i>Unduh Ringkasan Akta Word</a></div>
        @endif
    </form>

    <div class="table-responsive bg-white border rounded shadow-sm p-3"><table id="monthly-reports-table" class="table table-hover table-bordered mb-0" style="width:100%">
        <thead class="thead-light"><tr><th>No.</th><th>Kode Pemesanan</th><th>Pemohon</th><th>Jenis Data</th><th>Proses</th><th>Tanggal Akta / Pembaruan</th><th>Nomor Akta</th><th>Para Pihak</th><th>Status</th><th>Aksi</th></tr></thead>
    </table></div>
@endsection

@push('scripts')
    <script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script>
        $(function () {
            $('#monthly-reports-table').DataTable({
                processing: true, serverSide: true,
                ajax: { url: @json(route('ppat.reports.monthly')), data: { month: @json($month), year: @json($year), process_type: @json($processType), status: @json($status) } },
                order: [[5, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'order_code', name: 'order.order_code' },
                    { data: 'client_name', name: 'order.client_name_snapshot' },
                    { data: 'process_type', name: 'process_type', searchable: false, orderable: false },
                    { data: 'service_name', name: 'service_name_snapshot' },
                    { data: 'report_date', name: 'report_date_sort', searchable: false },
                    { data: 'deed_number', name: 'deed_number', render: value => value || '-' },
                    { data: 'party_names', name: 'party_names', searchable: false, orderable: false },
                    { data: 'completion_status', name: 'completion_status', render: value => value === 'Lengkap' ? '<span class="badge badge-success">Lengkap</span>' : '<span class="badge badge-warning">Belum lengkap</span>' },
                    { data: 'actions', name: 'actions', searchable: false, orderable: false, className: 'text-center' }
                ],
                pageLength: 10, lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: {
                    emptyTable: 'Tidak ada lembar kerja sesuai filter', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ lembar kerja', infoEmpty: 'Tidak ada data untuk ditampilkan', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Data tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });
        });
    </script>
@endpush
