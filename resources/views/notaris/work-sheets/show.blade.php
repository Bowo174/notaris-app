@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])

@section('title', 'Detail Buku Akta')

@section('content')
    @php($deed = $process->notarisDeed)
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div>
            <a href="{{ route('notaris.work-sheets.index') }}" class="small text-primary"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Buku Akta</a>
            <h1 class="h3 mt-2 mb-1 text-gray-800">Detail Akta</h1>
            <p class="mb-0 text-gray-600">{{ $process->order?->order_code }} · {{ $process->order?->client_name_snapshot }}</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="{{ route('notaris.work-sheets.edit', $process) }}" class="btn btn-primary"><i class="fas fa-pen mr-1" aria-hidden="true"></i>Edit Data Akta</a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <section class="bg-white border rounded shadow-sm p-4 mb-4">
                <h2 class="h5 font-weight-bold mb-3">Informasi Akta</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Layanan / Proses</dt><dd class="col-sm-8">{{ $process->service?->name ?: $process->name_snapshot }}{{ $process->action_snapshot ? ' · '.$process->action_snapshot : '' }}</dd>
                    <dt class="col-sm-4">Tanggal Akta</dt><dd class="col-sm-8">{{ $deed?->deed_date?->format('d/m/Y') ?: '-' }}</dd>
                    <dt class="col-sm-4">Nomor Bulanan</dt><dd class="col-sm-8">{{ $deed?->monthly_number ?: '-' }}</dd>
                    <dt class="col-sm-4">Sifat Akta</dt><dd class="col-sm-8">{{ $deed?->deed_nature ?: '-' }}</dd>
                    <dt class="col-sm-4">Status Berkas Saat Ini</dt><dd class="col-sm-8">{{ $deed?->file_status ?: 'Drafting' }}</dd>
                    <dt class="col-sm-4">Keterangan</dt><dd class="col-sm-8">{{ $deed?->description ?: '-' }}</dd>
                </dl>
            </section>

            <section class="bg-white border rounded shadow-sm">
                <div class="p-4 border-bottom"><h2 class="h5 font-weight-bold mb-0">Data Penghadap</h2></div>
                @forelse ($deed?->appearers ?? [] as $index => $person)
                    <div class="p-4 border-bottom">
                        <h3 class="h6 font-weight-bold">Penghadap {{ $index + 1 }} · {{ $person->name }}</h3>
                        <dl class="row mb-0">
                            <dt class="col-sm-3">Tempat, tanggal lahir</dt><dd class="col-sm-9">{{ $person->birth_place }}, {{ $person->birth_date?->format('d/m/Y') ?: '-' }}</dd>
                            <dt class="col-sm-3">Pekerjaan</dt><dd class="col-sm-9">{{ $person->occupation }}</dd>
                            <dt class="col-sm-3">NIK</dt><dd class="col-sm-9">{{ $person->nik }}</dd>
                            <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{!! nl2br(e($person->address)) !!}</dd>
                        </dl>
                    </div>
                @empty
                    <p class="text-muted p-4 mb-0">Data penghadap belum diisi.</p>
                @endforelse
            </section>

            <section class="bg-white border rounded shadow-sm mt-4">
                <div class="p-4 border-bottom"><h2 class="h5 font-weight-bold mb-0">Berkas lainnya</h2></div>
                @forelse ($deed?->files ?? [] as $file)
                    @php($isPdf = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION)) === 'pdf')
                    <div class="d-flex flex-wrap align-items-center justify-content-between p-3 border-bottom">
                        <div class="mr-3 mb-2 mb-sm-0"><strong class="d-block">{{ $file->label }}</strong><small class="text-muted">{{ $file->original_name }} · {{ number_format($file->size / 1024, 0) }} KB</small></div>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('notaris.work-sheets.files.preview', $file) }}" @if ($isPdf) data-pdf-preview data-pdf-preview-title="{{ $file->label }}" @else target="_blank" rel="noopener" @endif><i class="fas {{ $isPdf ? 'fa-file-pdf' : 'fa-download' }} mr-1" aria-hidden="true"></i>{{ $isPdf ? 'Pratinjau PDF' : 'Unduh berkas' }}</a>
                    </div>
                @empty
                    <p class="text-muted p-4 mb-0">Belum ada berkas lainnya.</p>
                @endforelse
            </section>
        </div>

        <div class="col-lg-4">
            <section class="bg-white border rounded shadow-sm p-4 text-center">
                <h2 class="h5 font-weight-bold mb-3">Barcode Akta</h2>
                @if ($deed?->deed_date)
                    <img src="{{ route('notaris.work-sheets.qr', $process) }}" alt="Barcode akta {{ $process->order?->order_code }}" class="img-fluid mb-3" width="260" height="260">
                    <p class="small text-muted">Pindai barcode untuk membuka detail akta ini setelah login.</p>
                    <a href="{{ route('notaris.work-sheets.qr', $process) }}" download="NOTARIS-{{ $process->id }}-QR.jpg" class="btn btn-outline-primary"><i class="fas fa-download mr-1" aria-hidden="true"></i>Unduh Barcode JPG</a>
                @else
                    <p class="text-muted mb-0">Barcode tersedia setelah tanggal akta diisi.</p>
                @endif
            </section>
        </div>
    </div>
@endsection
