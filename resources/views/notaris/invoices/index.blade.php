@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])
@section('title', 'Invoice Notaris')
@push('styles')<link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">@endpush
@section('content')
<div class="d-flex justify-content-between align-items-start mb-4"><div><h1 class="h3 text-gray-800 mb-1">Invoice</h1><p class="text-gray-600 mb-0">Satu invoice untuk setiap pemesanan Notaris.</p></div><a class="btn btn-primary" href="{{ route('notaris.invoices.create') }}"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Buat Invoice</a></div>
@if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="table-responsive bg-white border rounded shadow-sm p-3"><table id="notaris-invoices-table" class="table table-bordered table-sm mb-0" style="width:100%">
    <thead class="thead-light"><tr><th>No.</th><th>Invoice</th><th>Kode Pemesanan</th><th>Pemohon</th><th>Tanggal</th><th>Total</th><th>Dibayar</th><th>Status Pembayaran</th><th>Aksi</th></tr></thead><tbody></tbody>
</table></div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
<script>
$(function () {
    const money = value => 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(value || 0));
    $('#notaris-invoices-table').DataTable({
        processing: true, serverSide: true, ajax: @json(route('notaris.invoices.index')), order: [[4, 'desc']],
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'invoice_number', name: 'invoice_number' },
            { data: 'order_code', name: 'order.order_code' },
            { data: 'client_name', name: 'order.client_name_snapshot' },
            { data: 'invoice_date', name: 'invoice_date', render: (value, type) => { if (type !== 'display' || !value) return value; const [y, m, d] = String(value).slice(0, 10).split('-'); return `${d}/${m}/${y}`; } },
            { data: 'total_amount', name: 'total_amount', render: money },
            { data: 'paid_amount', orderable: false, searchable: false, render: money },
            { data: 'payment_status', orderable: false, searchable: false },
            { data: 'actions', orderable: false, searchable: false, className: 'text-center' }
        ], pageLength: 10, lengthMenu: [[10, 25, 50], [10, 25, 50]],
        language: { emptyTable: 'Belum ada invoice', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ invoice', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Invoice tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' } }
    });
    $('#notaris-invoices-table').on('submit', '.js-delete-notaris-invoice', async function (event) {
        event.preventDefault();
        const form = this;
        const result = await Swal.fire({ icon: 'warning', title: 'Hapus invoice?', text: `Invoice ${form.dataset.invoiceNumber} dan catatan pembayarannya akan dihapus. Data Buku Akta tetap tersimpan.`, showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#c0392b' });
        if (!result.isConfirmed) return;
        form.dataset.confirmed = 'true';
        form.submit();
    });
});
</script>
@endpush
