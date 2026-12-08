@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])

@section('title', 'Pemesanan Notaris')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">Pemesanan Notaris</h1><p class="mb-0 text-gray-600">Daftar pemohon dan layanan/proses Notaris.</p></div>
        <a href="{{ route('notaris.orders.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Pemesanan</a>
    </div>

    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="bg-white border rounded shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light"><tr><th>No.</th><th>Kode</th><th>Pemohon</th><th>Layanan / Proses</th><th>Judul</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $orders->firstItem() + $loop->index }}</td>
                            <td class="text-nowrap">{{ $order->order_code }}</td>
                            <td>{{ $order->client_name_snapshot }}<div class="small text-muted">NPWP: {{ $order->client_npwp_snapshot ?: '-' }}</div></td>
                            <td>{{ $order->processes->map(fn ($process) => $process->service?->name . ($process->action_snapshot ? ' · '.$process->action_snapshot : ''))->join(', ') }}</td>
                            <td>{{ $order->title }}</td>
                            <td>
                                <form method="POST" action="{{ route('notaris.orders.status.update', $order) }}" class="d-flex align-items-center" style="min-width: 170px">
                                    @csrf @method('PATCH')
                                    <label class="sr-only" for="notaris-status-{{ $order->id }}">Status {{ $order->order_code }}</label>
                                    <select id="notaris-status-{{ $order->id }}" name="status" class="form-control form-control-sm mr-1">
                                        @foreach ($statuses as $status)<option value="{{ $status }}" @selected($order->status === $status)>{{ $status }}</option>@endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary" type="submit" title="Simpan status" aria-label="Simpan status"><i class="fas fa-save" aria-hidden="true"></i></button>
                                </form>
                            </td>
                            <td class="text-nowrap">{{ $order->created_at->format('d/m/Y') }}</td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('notaris.orders.show', $order) }}" aria-label="Lihat pemesanan" title="Lihat"><i class="fas fa-eye" aria-hidden="true"></i></a>
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('notaris.orders.edit', $order) }}" aria-label="Edit pemesanan" title="Edit"><i class="fas fa-pen" aria-hidden="true"></i></a>
                                <form method="POST" action="{{ route('notaris.orders.destroy', $order) }}" class="d-inline js-delete-notaris-order" data-order-code="{{ $order->order_code }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus pemesanan" title="Hapus"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pemesanan Notaris.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $orders->links() }}</div>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.querySelectorAll('.js-delete-notaris-order').forEach(form => {
            form.addEventListener('submit', async event => {
                if (form.dataset.confirmed === 'true') return;
                event.preventDefault();

                const result = await Swal.fire({
                    icon: 'warning',
                    title: 'Hapus pemesanan?',
                    text: `Pemesanan ${form.dataset.orderCode} beserta berkas pendukungnya akan dihapus.`,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#c0392b',
                });

                if (result.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    form.requestSubmit();
                }
            });
        });
    </script>
@endpush
