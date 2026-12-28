@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])
@section('title', 'Pemesanan Notaris')
@push('styles')<link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">@endpush
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4"><div><h1 class="h3 mb-1 text-gray-800">Pemesanan Notaris</h1><p class="mb-0 text-gray-600">Daftar pemohon dan layanan/proses Notaris.</p></div><a href="{{ route('notaris.orders.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Pemesanan</a></div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="bg-white border rounded shadow-sm p-3"><div class="table-responsive"><table id="notaris-orders-table" class="table table-hover table-bordered mb-0" style="width:100%">
        <thead class="thead-light"><tr><th>No.</th><th>Kode</th><th>Pemohon</th><th>Layanan / Proses</th><th>Judul</th><th>Status</th><th>Tanggal</th><th>Buku Akta</th><th>Aksi</th></tr></thead><tbody></tbody>
    </table></div></section>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
<script>
$(function () {
    const table = $('#notaris-orders-table').DataTable({
        processing: true, serverSide: true, ajax: @json(route('notaris.orders.index')), order: [[6, 'desc']],
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'order_code', name: 'order_code' },
            { data: 'client_display', name: 'client_name_snapshot' },
            { data: 'processes_display', name: 'processes_display', orderable: false },
            { data: 'title', name: 'title' },
            { data: 'status_control', name: 'status', orderable: false, searchable: true },
            { data: 'created_at', name: 'created_at' },
            { data: 'book_akta_control', orderable: false, searchable: false, className: 'text-nowrap' },
            { data: 'actions', orderable: false, searchable: false, className: 'text-nowrap' }
        ],
        pageLength: 10, lengthMenu: [[10, 25, 50], [10, 25, 50]],
        language: { emptyTable: 'Belum ada pemesanan Notaris', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ pemesanan', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Pemesanan tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' } }
    });
    $('#notaris-orders-table').on('submit', '.js-delete-notaris-order', async function (event) {
        const form = this;
        if (form.dataset.confirmed === 'true') return;
        event.preventDefault();
        const result = await Swal.fire({ icon: 'warning', title: 'Hapus pemesanan?', text: `Pemesanan ${form.dataset.orderCode} beserta berkas pendukungnya akan dihapus.`, showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#c0392b' });
        if (result.isConfirmed) { form.dataset.confirmed = 'true'; form.requestSubmit(); }
    });
    $('#notaris-orders-table').on('submit', '.js-add-order-to-book', async function (event) {
        const form = this;
        if (form.dataset.confirmed === 'true') return;
        event.preventDefault();
        const result = await Swal.fire({ icon: 'question', title: 'Tambahkan ke Buku Akta?', text: `Semua proses Akta dari pemesanan ${form.dataset.orderCode} akan ditampilkan di Buku Akta untuk dilengkapi.`, showCancelButton: true, confirmButtonText: 'Ya, tambahkan', cancelButtonText: 'Batal' });
        if (result.isConfirmed) { form.dataset.confirmed = 'true'; form.requestSubmit(); }
    });
});
</script>
@endpush
