@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])

@section('title', 'Detail Pemesanan')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">{{ $order->order_code }}</h1><p class="text-gray-600 mb-0">Dibuat {{ $order->created_at->format('d/m/Y H:i') }}</p></div>
        <div><a href="{{ route('notaris.orders.edit', $order) }}" class="btn btn-primary mr-1"><i class="fas fa-pen mr-1" aria-hidden="true"></i>Edit Pemesanan</a><a href="{{ route('notaris.orders.index') }}" class="btn btn-outline-secondary">Kembali</a></div>
    </div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="row">
        <div class="col-lg-7">
            <section class="bg-white border rounded shadow-sm p-4 mb-4">
                <h2 class="h6 font-weight-bold mb-3">Pemohon</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Nama</dt><dd class="col-sm-8">{{ $order->client_name_snapshot }}</dd>
                    <dt class="col-sm-4">NIK</dt><dd class="col-sm-8">{{ $order->client_nik_snapshot ?: '-' }}</dd>
                    <dt class="col-sm-4">NPWP</dt><dd class="col-sm-8">{{ $order->client_npwp_snapshot ?: '-' }}</dd>
                    <dt class="col-sm-4">Jenis pemohon</dt><dd class="col-sm-8">{{ str_replace('_', ' ', ucfirst($order->client_type_snapshot)) }}</dd>
                    <dt class="col-sm-4">Telepon</dt><dd class="col-sm-8">{{ $order->client_phone_snapshot }}</dd>
                    <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $order->client_email_snapshot ?: '-' }}</dd>
                    <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $order->client_address_snapshot }}</dd>
                    <dt class="col-sm-4">Judul / pokok</dt><dd class="col-sm-8">{{ $order->title }}</dd>
                    <dt class="col-sm-4">Pihak terkait</dt><dd class="col-sm-8">{{ $order->related_parties ?: '-' }}</dd>
                    <dt class="col-sm-4">Catatan internal</dt><dd class="col-sm-8">{{ $order->internal_notes ?: '-' }}</dd>
                </dl>
            </section>
            <section class="bg-white border rounded shadow-sm p-4 mb-4">
                <h2 class="h6 font-weight-bold mb-3">Layanan dan Proses</h2>
                <div class="table-responsive"><table class="table table-sm mb-0"><thead class="thead-light"><tr><th>Layanan</th><th>Proses / keterangan</th></tr></thead><tbody>
                    @foreach ($order->processes as $process)<tr><td>{{ $process->service?->name ?: $process->name_snapshot }}</td><td>{{ $process->action_snapshot ?: '-' }}</td></tr>@endforeach
                </tbody></table></div>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="bg-white border rounded shadow-sm p-4 mb-4">
                <h2 class="h6 font-weight-bold mb-3">Status</h2>
                <span class="badge badge-primary">{{ $order->status }}</span>
            </section>
            <section class="bg-white border rounded shadow-sm p-4 mb-4">
                <h2 class="h6 font-weight-bold mb-3">Berkas Pendukung ({{ $order->files->count() }})</h2>
                @forelse ($order->files as $file)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-3">
                        <div><strong>{{ $file->label }}</strong><div class="small text-muted">{{ $file->original_name }} · {{ number_format($file->size / 1024, 0) }} KB</div></div>
                        @if (strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION)) === 'pdf')
                            <button class="btn btn-sm btn-outline-primary ml-2" type="button" data-pdf-preview-url="{{ route('notaris.orders.files.preview', $file) }}" data-pdf-preview-title="{{ $file->label }}" aria-label="Pratinjau {{ $file->label }}" title="Pratinjau PDF"><i class="fas fa-eye" aria-hidden="true"></i></button>
                        @else
                            <a class="btn btn-sm btn-outline-secondary ml-2" href="{{ route('notaris.orders.files.preview', $file) }}" aria-label="Unduh {{ $file->label }}" title="Unduh berkas"><i class="fas fa-download" aria-hidden="true"></i></a>
                        @endif
                    </div>
                @empty<p class="text-muted mb-0">Belum ada berkas pendukung.</p>@endforelse
            </section>
        </div>
    </div>
@endsection
