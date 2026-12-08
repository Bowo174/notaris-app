@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])

@section('title', 'Pemesanan Notaris')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">Pemesanan Notaris</h1><p class="mb-0 text-gray-600">Daftar pemohon dan layanan/proses Notaris.</p></div>
        <a href="{{ route('notaris.orders.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Pemesanan</a>
    </div>

    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <section class="bg-white border rounded shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light"><tr><th>No.</th><th>Kode</th><th>Pemohon</th><th>Layanan / Proses</th><th>Judul</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $orders->firstItem() + $loop->index }}</td>
                            <td class="text-nowrap">{{ $order->order_code }}</td>
                            <td>{{ $order->client_name_snapshot }}</td>
                            <td>{{ $order->processes->map(fn ($process) => $process->service?->name . ($process->action_snapshot ? ' · '.$process->action_snapshot : ''))->join(', ') }}</td>
                            <td>{{ $order->title }}</td>
                            <td><span class="badge badge-info">{{ $order->status }}</span></td>
                            <td class="text-nowrap">{{ $order->created_at->format('d/m/Y') }}</td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('notaris.orders.show', $order) }}" aria-label="Lihat pemesanan"> <i class="fas fa-eye" aria-hidden="true"></i></a></td>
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
