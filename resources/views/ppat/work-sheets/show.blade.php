@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Detail Lembar Kerja')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('ppat.work-sheets.index', ['process_type' => $isDeed ? 'Akta' : 'Non-Akta']) }}" class="small text-primary"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali ke Lembar Kerja</a>
            <h1 class="h3 text-gray-800 mt-2 mb-1">{{ $sheet->service_name_snapshot ?: $sheet->service?->name ?: 'Lembar Kerja' }}</h1>
            @if ($sheet->completion_status === 'Lengkap' && $sheet->code)<div class="small text-muted">{{ $sheet->code }}</div>@endif
            <p class="text-muted mb-0">{{ $sheet->order?->client_name_snapshot }} · {{ $sheet->order?->title }}</p>
        </div>
        <div class="mt-3 mt-md-0"><a href="{{ route('ppat.work-sheets.edit', $sheet->id) }}" class="btn btn-primary mr-2"><i class="fas fa-pen mr-1" aria-hidden="true"></i>Lengkapi lembar kerja</a>@if ($sheet->completion_status === 'Lengkap' && $sheet->code)<a href="{{ route('ppat.work-sheets.qr', $sheet->code) }}" download="{{ $sheet->code }}-QR.jpg" class="btn btn-outline-primary"><i class="fas fa-download mr-1" aria-hidden="true"></i>Unduh QR JPG</a>@endif</div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="alert {{ $sheet->completion_status === 'Lengkap' ? 'alert-success' : 'alert-warning' }}">Status kelengkapan: <strong>{{ $sheet->completion_status ?: 'Belum lengkap' }}</strong></div>
            <section class="bg-white border rounded shadow-sm p-4 mb-4">
                <h2 class="h5 font-weight-bold text-gray-800 mb-3">{{ $isDeed ? 'Data Akta' : 'Data Non-Akta' }}</h2>
                <dl class="row mb-0">
                    @if ($isDeed)
                        <dt class="col-sm-4">Tanggal</dt><dd class="col-sm-8">{{ $sheet->deed_date?->format('d/m/Y') ?? '-' }}</dd>
                        <dt class="col-sm-4">Nomor akta</dt><dd class="col-sm-8">{{ $sheet->deed_number ?: '-' }}</dd>
                        <dt class="col-sm-4">Jenis Akta</dt>
                    @else
                        <dt class="col-sm-4">Jenis Permohonan</dt>
                    @endif
                    <dd class="col-sm-8">{{ $sheet->service_name_snapshot ?: $sheet->service?->name ?: $sheet->order?->other_service ?: '-' }}</dd>
                </dl>
            </section>

            @foreach ($partyGroups as $partyIndex => $party)
                <section class="bg-white border rounded shadow-sm p-4 mb-4">
                    <h2 class="h5 font-weight-bold text-gray-800 mb-3">{{ $isDeed ? 'Pihak '.($partyIndex + 1) : 'Daftar Orang' }}</h2>
                    @php($people = $party['people'] ?? [])
                    @forelse ($people as $personIndex => $person)
                        <div class="border rounded p-3 mb-3"><h3 class="h6">Orang {{ $personIndex + 1 }} · {{ data_get($person, 'name') ?: '-' }}</h3>
                            <dl class="row mb-0"><dt class="col-sm-4">Jenis pihak</dt><dd class="col-sm-8">{{ ['perorangan' => 'Perorangan', 'badan_usaha' => 'Badan usaha / badan hukum', 'lembaga_non_ahu' => 'Lembaga / badan / perkumpulan non AHU'][data_get($person, 'type')] ?? '-' }}</dd>
                            @if (in_array(data_get($person, 'type'), ['badan_usaha', 'lembaga_non_ahu'], true))
                                <dt class="col-sm-4">SK Pendirian/Perubahan</dt><dd class="col-sm-8">{{ data_get($person, 'establishment_document') ?: '-' }}</dd><dt class="col-sm-4">Tanggal Pendirian / Perubahan</dt><dd class="col-sm-8">{{ data_get($person, 'establishment_date') ?: '-' }}</dd><dt class="col-sm-4">NIB / perizinan lainnya</dt><dd class="col-sm-8">{{ data_get($person, 'business_license') ?: '-' }}</dd>
                            @else
                                <dt class="col-sm-4">Tempat / tanggal lahir</dt><dd class="col-sm-8">{{ trim(data_get($person, 'birth_place', data_get($person, 'birth_info', '')).' '.data_get($person, 'birth_date', '')) ?: '-' }}</dd>
                            @endif
                            <dt class="col-sm-4">Identitas</dt><dd class="col-sm-8">{{ data_get($person, 'identity') ?: '-' }}</dd><dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ data_get($person, 'address') ?: '-' }}</dd></dl>
                            @foreach ($sheet->files->where('category', "party_{$partyIndex}_person_{$personIndex}") as $personFile)@php($personFileIsPdf = strtolower(pathinfo($personFile->original_name, PATHINFO_EXTENSION)) === 'pdf')<a class="d-block small" href="{{ route('ppat.work-sheets.files.preview', $personFile) }}" @if ($personFileIsPdf) data-pdf-preview data-pdf-preview-title="{{ $personFile->label }}" @endif>{{ $personFile->label }} · {{ $personFile->original_name }}</a>@endforeach
                        </div>
                    @empty<p class="text-muted">Belum ada data pihak.</p>@endforelse
                </section>
            @endforeach

            <section class="bg-white border rounded shadow-sm p-4 mb-4">
                <h2 class="h5 font-weight-bold text-gray-800 mb-3">Sertipikat dan Pajak</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Data sertipikat</dt><dd class="col-sm-8">{!! $sheet->certificate_details ? nl2br(e($sheet->certificate_details)) : '-' !!}</dd>
                    <dt class="col-sm-4">Letak Tanah dan Bangunan</dt><dd class="col-sm-8">{!! $sheet->land_location ? nl2br(e($sheet->land_location)) : '-' !!}</dd>
                    <dt class="col-sm-4">Luas Tanah</dt><dd class="col-sm-8">{{ $invoiceData['has_invoice'] ? ($invoiceData['land_area'] ?: '-') : ($sheet->land_area ?: '-') }}</dd>
                    <dt class="col-sm-4">Luas Bangunan (BGN)</dt><dd class="col-sm-8">{{ $invoiceData['has_invoice'] ? ($invoiceData['building_area'] ?: '-') : ($sheet->building_area ?: '-') }}</dd>
                    @if ($invoiceData['has_invoice'])<dt class="col-sm-4">NJOP Tanah / m²</dt><dd class="col-sm-8">Rp {{ number_format((int) $invoiceData['land_njop_rate'], 0, ',', '.') }}</dd><dt class="col-sm-4">NJOP Bangunan / m²</dt><dd class="col-sm-8">Rp {{ number_format((int) $invoiceData['building_njop_rate'], 0, ',', '.') }}</dd>@endif
                    <dt class="col-sm-4">Nilai transaksi</dt><dd class="col-sm-8">{{ $invoiceData['has_invoice'] ? 'Rp '.number_format((int) $invoiceData['transaction_value'], 0, ',', '.') : ($sheet->transaction_value === null ? '-' : 'Rp '.number_format($sheet->transaction_value, 0, ',', '.')) }}</dd>
                    <dt class="col-sm-4">Nomor PBB</dt><dd class="col-sm-8">{{ $sheet->pbb_amount ?: '-' }}</dd>
                    <dt class="col-sm-4">Tanggal BPHTB</dt><dd class="col-sm-8">{{ $sheet->bphtb_date?->format('d/m/Y') ?: '-' }}</dd><dt class="col-sm-4">BPHTB</dt><dd class="col-sm-8">{{ $invoiceData['has_invoice'] ? 'Rp '.number_format((int) $invoiceData['bphtb_amount'], 0, ',', '.') : ($sheet->bphtb_amount === null ? '-' : 'Rp '.number_format($sheet->bphtb_amount, 0, ',', '.')) }}</dd>
                    <dt class="col-sm-4">Tanggal PPh</dt><dd class="col-sm-8">{{ $sheet->pph_date?->format('d/m/Y') ?: '-' }}</dd><dt class="col-sm-4">PPh</dt><dd class="col-sm-8">{{ $invoiceData['has_invoice'] ? 'Rp '.number_format((int) $invoiceData['pph_amount'], 0, ',', '.') : ($sheet->pph_amount === null ? '-' : 'Rp '.number_format($sheet->pph_amount, 0, ',', '.')) }}</dd>
                </dl>
            </section>

            <section class="bg-white border rounded shadow-sm p-4 mb-4">
                <h2 class="h5 font-weight-bold text-gray-800 mb-3">Berkas lainnya</h2>
                @forelse ($sheet->files->where('category', 'other') as $file)
                    @php($isPdf = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION)) === 'pdf')
                    <a href="{{ route('ppat.work-sheets.files.preview', $file) }}" @if ($isPdf) data-pdf-preview data-pdf-preview-title="{{ $file->label }}" @endif class="d-flex flex-wrap justify-content-between border rounded p-3 mb-2 text-decoration-none">
                        <span><strong class="d-block">{{ $file->label }}</strong><small class="text-muted">{{ $file->original_name }}</small></span>
                    </a>
                @empty
                    <p class="text-muted mb-0">Belum ada berkas lainnya.</p>
                @endforelse
            </section>
        </div>

        <div class="col-lg-4">
            <section class="bg-white border rounded shadow-sm p-4 text-center mb-4">
                <h2 class="h5 font-weight-bold text-gray-800 mb-3">QR Lembar Kerja</h2>
                @if ($sheet->completion_status === 'Lengkap' && $sheet->code)<img src="{{ route('ppat.work-sheets.qr', $sheet->code) }}" alt="QR menuju detail lembar kerja {{ $sheet->code }}" class="img-fluid mb-3" width="260" height="260"><p class="small text-muted mb-0">Memindai QR akan membuka halaman ini setelah login role PPAT.</p>@else<p class="text-muted mb-0">QR tersedia setelah lembar kerja berstatus Lengkap.</p>@endif
            </section>
            <section class="bg-white border rounded shadow-sm p-4">
                <h2 class="h6 font-weight-bold text-gray-800 mb-3">Asal Pemesanan</h2>
                <div class="mb-2"><span class="small text-muted d-block">Pemohon</span>{{ $sheet->order?->client_name_snapshot ?: '-' }}</div>
                <div class="mb-2"><span class="small text-muted d-block">{{ $isDeed ? 'Jenis Akta' : 'Jenis Permohonan' }}</span>{{ $sheet->service_name_snapshot ?: $sheet->service?->name ?: $sheet->order?->other_service ?: '-' }}</div>
                <div><span class="small text-muted d-block">Dibuat</span>{{ $sheet->order?->created_at?->format('d/m/Y H:i') ?: '-' }}</div>
            </section>
        </div>
    </div>
@endsection
