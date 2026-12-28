@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Detail Client')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div>
            <a href="{{ route($workspaceRoute . '.clients.index') }}" class="small text-primary"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Data Client</a>
            <h1 class="h3 mt-2 mb-1 text-gray-800">{{ $client->name }}</h1>
            <p class="mb-0 text-gray-600">Data pemohon dari pemesanan {{ $role }}.</p>
        </div>
    </div>

    <section class="bg-white border rounded shadow-sm p-4 mb-4">
        <h2 class="h5 font-weight-bold mb-3">Informasi Pemohon</h2>
        <dl class="row mb-0">
            <dt class="col-sm-3">Nama</dt><dd class="col-sm-9">{{ $client->name }}</dd>
            <dt class="col-sm-3">NIK</dt><dd class="col-sm-9">{{ $client->nik ?: '-' }}</dd>
            <dt class="col-sm-3">NPWP</dt><dd class="col-sm-9">{{ $client->npwp ?: '-' }}</dd>
            <dt class="col-sm-3">Jenis Pemohon</dt><dd class="col-sm-9">{{ ['perorangan' => 'Perorangan', 'individu' => 'Perorangan', 'badan_usaha' => 'Badan usaha / badan hukum', 'lembaga_non_ahu' => 'Lembaga non-AHU', 'kuasa' => 'Kuasa'][$client->client_type ?? ''] ?? ($client->client_type ?: '-') }}</dd>
            <dt class="col-sm-3">No. Telepon</dt><dd class="col-sm-9">{{ $client->phone ?: '-' }}</dd>
            <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $client->email ?: '-' }}</dd>
            <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{!! nl2br(e($client->address ?: '-')) !!}</dd>
        </dl>
    </section>

    <section class="bg-white border rounded shadow-sm">
        <div class="p-4 border-bottom"><h2 class="h5 font-weight-bold mb-0">Riwayat Pemesanan</h2></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light"><tr><th>Kode Pemesanan</th><th>Layanan</th><th>Judul / Pokok Permohonan</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
                <tbody>
                    @forelse ($client->orders as $order)
                        @php($serviceNames = $order->services->pluck('name')->push($order->service?->name)->filter()->unique()->implode(', '))
                        <tr>
                            <td>{{ $order->order_code }}</td>
                            <td>{{ $serviceNames ?: '-' }}</td>
                            <td>{{ $order->title ?: '-' }}</td>
                            <td>{{ $order->status ?: '-' }}</td>
                            <td>{{ $order->created_at?->format('d/m/Y') ?: '-' }}</td>
                            <td class="text-right"><a class="btn btn-sm btn-outline-primary" href="{{ route($workspaceRoute . '.orders.show', $order) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pemesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
