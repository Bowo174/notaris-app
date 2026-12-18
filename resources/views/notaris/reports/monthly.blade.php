@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])
@section('title', 'Laporan Bulanan Notaris')
@push('styles')<link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">@endpush
@section('content')
<div class="mb-4"><h1 class="h3 text-gray-800 mb-1">Laporan Bulanan</h1><p class="text-gray-600">Rekap buku akta Notaris per bulan.</p></div>
<form class="form-inline mb-4" method="GET" action="{{ route('notaris.reports.monthly') }}"><label for="month" class="mr-2">Bulan</label><input class="form-control mr-2" id="month" name="month" type="month" value="{{ $month }}"><button class="btn btn-outline-primary" type="submit"><i class="fas fa-filter mr-1" aria-hidden="true"></i>Tampilkan</button><a class="btn btn-primary ml-2" href="{{ route('notaris.reports.monthly.download',['month'=>$month]) }}"><i class="fas fa-download mr-1" aria-hidden="true"></i>Unduh Word</a></form>
<div class="table-responsive bg-white border rounded shadow-sm p-3"><table id="notaris-monthly-reports-table" class="table table-bordered mb-0" style="width:100%">
    <thead class="thead-light"><tr><th>Nomor Urut</th><th>Nomor Bulanan</th><th>Tanggal Akta</th><th>Sifat Akta</th><th>Nama Penghadap dan/atau yang Diwakili/Kuasa</th></tr></thead><tbody></tbody>
</table></div>
@endsection
@push('scripts')
<script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
<script>
$(function () {
    $('#notaris-monthly-reports-table').DataTable({
        processing: true, serverSide: true,
        ajax: { url: @json(route('notaris.reports.monthly')), data: { month: @json($month) } },
        order: [[2, 'asc']],
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'monthly_number', name: 'monthly_number' },
            { data: 'deed_date', name: 'deed_date', render: (value, type) => { if (type !== 'display' || !value) return value; const [y, m, d] = String(value).slice(0, 10).split('-'); return `${d}/${m}/${y}`; } },
            { data: 'deed_nature', name: 'deed_nature' },
            { data: 'party_names', name: 'party_names', orderable: false }
        ], pageLength: 10, lengthMenu: [[10, 25, 50], [10, 25, 50]],
        language: { emptyTable: 'Belum ada akta tercatat pada bulan ini', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ akta', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Akta tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' } }
    });
});
</script>
@endpush
