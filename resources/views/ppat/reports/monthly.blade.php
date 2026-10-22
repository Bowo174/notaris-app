@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Laporan Bulanan PPAT')

@push('styles')
    <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">Laporan Bulanan</h1><p class="mb-0 text-gray-600">Lembar kerja berstatus Lengkap berdasarkan tanggal akta.</p></div>
    </div>
    @if (session('report_error'))<div class="alert alert-warning">{{ session('report_error') }}</div>@endif

    <form method="GET" action="{{ route('ppat.reports.monthly') }}" class="form-row align-items-end mb-3">
        <div class="form-group col-sm-4 col-md-3"><label for="report-month">Bulan</label><select id="report-month" name="month" class="form-control">
            @foreach ($months as $index => $monthName)<option value="{{ $index + 1 }}" @selected($month === $index + 1)>{{ $monthName }}</option>@endforeach
        </select></div>
        <div class="form-group col-sm-3 col-md-2"><label for="report-year">Tahun</label><input id="report-year" type="number" name="year" min="2000" max="2100" class="form-control" value="{{ $year }}" required></div>
        <div class="form-group col-sm-auto"><button class="btn btn-outline-primary" type="submit"><i class="fas fa-filter mr-1" aria-hidden="true"></i>Tampilkan</button></div>
        <div class="form-group col-sm-auto ml-sm-auto"><a href="{{ route('ppat.reports.monthly.download', ['month' => $month, 'year' => $year]) }}" download class="btn btn-primary"><i class="fas fa-file-download mr-1" aria-hidden="true"></i>Unduh Ringkasan Word</a></div>
    </form>

    <div class="table-responsive bg-white border rounded shadow-sm p-3"><table id="monthly-reports-table" class="table table-hover table-bordered mb-0" style="width:100%">
        <thead class="thead-light"><tr><th>No.</th><th>Kode Pemesanan</th><th>Pemohon</th><th>Tanggal Akta</th><th>Nomor Akta</th><th>Jenis Akta</th><th>Pihak 1</th><th>Pihak 2</th><th>Aksi</th></tr></thead>
    </table></div>
@endsection

@push('scripts')
    <script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script>
        $(function () {
            $('#monthly-reports-table').DataTable({
                processing: true, serverSide: true,
                ajax: { url: @json(route('ppat.reports.monthly')), data: { month: @json($month), year: @json($year) } },
                order: [[3, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'order_code', name: 'order.order_code' },
                    { data: 'client_name', name: 'order.client_name_snapshot' },
                    { data: 'deed_date', name: 'deed_date' },
                    { data: 'deed_number', name: 'deed_number' },
                    { data: 'service_name', name: 'service_name_snapshot' },
                    { data: 'party_one_name', name: 'party_one', searchable: false, orderable: false },
                    { data: 'party_two_name', name: 'party_two', searchable: false, orderable: false },
                    { data: 'actions', name: 'actions', searchable: false, orderable: false, className: 'text-center' }
                ],
                pageLength: 10, lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: {
                    emptyTable: 'Belum ada lembar kerja Lengkap pada bulan ini', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ lembar kerja', infoEmpty: 'Tidak ada data untuk ditampilkan', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Data tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });
        });
    </script>
@endpush
