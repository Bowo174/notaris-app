@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])
@section('title', 'Buku Akta')
@push('styles')<link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">@endpush
@section('content')
<div class="mb-4"><h1 class="h3 text-gray-800 mb-1">Lembar Kerja Notaris</h1><p class="text-gray-600 mb-0">Lengkapi nomor dan data akta beserta para penghadap.</p></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="table-responsive bg-white border rounded shadow-sm p-3"><table id="notaris-work-sheets-table" class="table table-bordered mb-0" style="width:100%">
    <thead class="thead-light"><tr><th>No.</th><th>Barcode</th><th>Pemesanan</th><th>Pemohon</th><th>Proses</th><th>Sifat Akta</th><th>Penghadap</th><th>Tanggal Akta</th><th>Status Berkas Saat Ini</th><th>Aksi</th></tr></thead><tbody></tbody>
</table></div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
<script>
$(function () {
    $('#notaris-work-sheets-table').DataTable({
        processing: true, serverSide: true, ajax: @json(route('notaris.work-sheets.index')), order: [[7, 'desc']],
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'qr_display', orderable: false, searchable: false, className: 'text-center' },
            { data: 'order_code', name: 'order.order_code' },
            { data: 'client_name', name: 'order.client_name_snapshot' },
            { data: 'process_display', name: 'process_display', orderable: false },
            { data: 'deed_nature_display', name: 'notarisDeed.deed_nature' },
            { data: 'appearers_display', name: 'appearers_display', orderable: false },
            { data: 'deed_date_display', name: 'notarisDeed.deed_date' },
            { data: 'completion_status', orderable: false, searchable: false },
            { data: 'actions', orderable: false, searchable: false, className: 'text-nowrap' }
        ], pageLength: 10, lengthMenu: [[10, 25, 50], [10, 25, 50]],
        language: { emptyTable: 'Belum ada proses akta dari pemesanan Notaris', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ lembar kerja', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Lembar kerja tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' } }
    });
    $('#notaris-work-sheets-table').on('submit', '.js-delete-notaris-deed', async function (event) {
        const form = this;
        if (form.dataset.confirmed === 'true') return;
        event.preventDefault();
        const result = await Swal.fire({ icon: 'warning', title: 'Hapus dari Buku Akta?', text: `Entri nomor bulanan ${form.dataset.deedNumber} dan data akta/penghadapnya akan dihapus. Data Pemesanan dan Invoice tetap tersimpan.`, showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#c0392b' });
        if (result.isConfirmed) { form.dataset.confirmed = 'true'; form.requestSubmit(); }
    });
});
</script>
@endpush
