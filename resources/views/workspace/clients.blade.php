@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])
@section('title', 'Data Client')
@if ($role === 'Notaris')
    @push('styles')<link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">@endpush
@endif
@section('content')
    <div class="mb-4"><h1 class="h3 mb-1 text-gray-800">Data Client</h1><p class="mb-0 text-gray-600">Client dengan layanan bertipe {{ $role }}.</p></div>
    <div class="table-responsive bg-white border rounded shadow-sm p-3">
        @if ($role === 'Notaris')
            <table id="notaris-clients-table" class="table table-hover table-bordered mb-0" style="width:100%">
                <thead class="thead-light"><tr><th>Judul Akta</th><th>Jenis Layanan</th><th>NIK KTP</th><th>Tipe Client</th><th>No. WA</th><th>Email</th><th>Berkas</th><th>Aksi</th></tr></thead><tbody></tbody>
            </table>
        @else
            <table class="table table-hover mb-0">
                <thead class="thead-light"><tr><th>Judul Akta</th><th>Jenis Layanan</th><th>NIK KTP</th><th>Tipe Client</th><th>No. WA</th><th>Email</th><th>Berkas</th><th></th></tr></thead>
                <tbody>
                    @forelse ($clients as $client)
                        <tr><td>{{ $client->deed_title }}</td><td>{{ $client->service->name }}</td><td>{{ $client->nik }}</td><td>{{ ['individu' => 'Individu', 'badan_usaha' => 'Badan usaha/badan hukum', 'kuasa' => 'Kuasa'][$client->client_type] ?? $client->client_type }}</td><td>{{ $client->phone }}</td><td>{{ $client->email ?: '-' }}</td><td>{{ $client->files_count }}</td><td class="text-right"><a class="btn btn-sm btn-outline-primary" href="{{ route($workspaceRoute . '.clients.show', $client) }}">Lihat</a></td></tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data client untuk jenis layanan {{ $role }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
    @if ($role !== 'Notaris')<div class="mt-3">{{ $clients->links() }}</div>@endif
@endsection
@if ($role === 'Notaris')
    @push('scripts')
        <script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
        <script>
        $(function () {
            $('#notaris-clients-table').DataTable({
                processing: true, serverSide: true, ajax: @json(route('notaris.clients.index')),
                columns: [
                    { data: 'deed_title', name: 'deed_title' }, { data: 'service_name', name: 'service.name' },
                    { data: 'nik', name: 'nik' }, { data: 'client_type_display', name: 'client_type' },
                    { data: 'phone', name: 'phone' }, { data: 'email', name: 'email' },
                    { data: 'files_count', name: 'files_count', searchable: false },
                    { data: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ], pageLength: 10, lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: { emptyTable: 'Belum ada data client untuk layanan Notaris', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ client', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Client tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' } }
            });
        });
        </script>
    @endpush
@endif
