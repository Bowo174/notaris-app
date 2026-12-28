@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])

@section('title', 'Tambah Pemesanan Notaris')

@section('content')
    <div class="mb-4"><h1 class="h3 mb-1 text-gray-800">Tambah Pemesanan</h1><p class="mb-0 text-gray-600">Satu pemesanan dapat mencakup beberapa layanan dan proses.</p></div>
    @if ($errors->any())<div class="alert alert-danger"><strong>Periksa kembali data berikut:</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <form method="POST" action="{{ route('notaris.orders.store') }}" enctype="multipart/form-data" id="notaris-order-form">
        @csrf
        <section class="bg-white border rounded shadow-sm p-4 mb-4">
            <h2 class="h6 font-weight-bold mb-3">Data Pemohon</h2>
            <div class="form-row">
                <div class="form-group col-md-6"><label for="client-name">Nama pemohon <span class="text-danger">*</span></label><input id="client-name" name="client[name]" class="form-control" value="{{ old('client.name') }}" required maxlength="255"></div>
                <div class="form-group col-md-6"><label for="client-nik">NIK</label><input id="client-nik" name="client[nik]" class="form-control" value="{{ old('client.nik') }}" inputmode="numeric" maxlength="16" pattern="[0-9]{16}"></div>
                <div class="form-group col-md-6"><label for="client-npwp">NPWP <span class="text-muted">(opsional)</span></label><input id="client-npwp" name="client[npwp]" class="form-control" value="{{ old('client.npwp') }}" inputmode="numeric" maxlength="32" pattern="[0-9. -]+" placeholder="Contoh: 12.345.678.9-012.000"></div>
                <div class="form-group col-md-6"><label for="client-type">Jenis pemohon</label><select id="client-type" name="client[client_type]" class="form-control" required><option value="perorangan" @selected(old('client.client_type', 'perorangan') === 'perorangan')>Perorangan</option><option value="badan_usaha" @selected(old('client.client_type') === 'badan_usaha')>Badan usaha / badan hukum</option><option value="lembaga_non_ahu" @selected(old('client.client_type') === 'lembaga_non_ahu')>Lembaga / badan non-AHU</option></select></div>
                <div class="form-group col-md-6"><label for="client-phone">Nomor telepon</label><input id="client-phone" name="client[phone]" class="form-control" value="{{ old('client.phone') }}" required maxlength="24"></div>
                <div class="form-group col-md-6"><label for="client-email">Email <span class="text-muted">(opsional)</span></label><input id="client-email" type="email" name="client[email]" class="form-control" value="{{ old('client.email') }}" maxlength="255"></div>
                <div class="form-group col-12"><label for="client-address">Alamat</label><textarea id="client-address" name="client[address]" class="form-control" rows="2" required>{{ old('client.address') }}</textarea></div>
                <div class="form-group col-12"><label for="order-title">Judul / pokok permohonan</label><input id="order-title" name="title" class="form-control" value="{{ old('title') }}" required maxlength="255"></div>
                <div class="form-group col-12"><label for="related-parties">Pihak terkait <span class="text-muted">(opsional)</span></label><textarea id="related-parties" name="related_parties" class="form-control" rows="2">{{ old('related_parties') }}</textarea></div>
                <div class="form-group col-12"><label for="internal-notes">Catatan internal <span class="text-muted">(opsional)</span></label><textarea id="internal-notes" name="internal_notes" class="form-control" rows="2">{{ old('internal_notes') }}</textarea></div>
            </div>
        </section>

        <section class="bg-white border rounded shadow-sm p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><div><h2 class="h6 font-weight-bold mb-1">Layanan dan Proses</h2><small class="text-muted">PT, CV, Koperasi, Perkumpulan, Yayasan, dan Usaha Dagang memakai pilihan proses yang sama.</small></div><button class="btn btn-sm btn-outline-primary mt-2 mt-sm-0" type="button" id="add-process"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Proses</button></div>
            <div id="process-rows"></div>
        </section>

        <section class="bg-white border rounded shadow-sm p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 font-weight-bold mb-0">Berkas Pendukung</h2><button class="btn btn-sm btn-outline-primary" type="button" id="add-file"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Berkas</button></div>
            <div id="file-rows"></div><small class="form-text text-muted">PDF, DOC, atau DOCX, maksimal 10 MB per berkas.</small>
        </section>
        <div class="d-flex justify-content-end mb-4"><a href="{{ route('notaris.orders.index') }}" class="btn btn-light mr-2">Batal</a><button class="btn btn-primary" type="submit"><i class="fas fa-save mr-1" aria-hidden="true"></i>Simpan Pemesanan</button></div>
    </form>

    <template id="process-template"><div class="process-row border rounded bg-light p-3 mb-3"><div class="form-row align-items-end"><div class="form-group col-md-5 mb-md-0"><label>Layanan / badan</label><select class="form-control process-service" required><option value="">Pilih layanan atau bentuk badan</option>@foreach ($services as $service)<option value="{{ $service->id }}" data-name="{{ $service->name }}" @if (in_array(strtoupper(trim($service->name)), $processActionServices, true)) data-process-options="1" @endif>{{ $service->name }}</option>@endforeach</select></div><div class="form-group col-md-5 mb-md-0 process-action-wrap"><label class="process-action-label">Proses</label><select class="form-control process-action"><option value="">Pilih proses</option>@foreach ($ptActions as $action)<option value="{{ $action }}">{{ $action }}</option>@endforeach</select><input class="form-control process-custom-action d-none" type="text" maxlength="255" placeholder="Tuliskan uraian proses"></div><div class="form-group col-md-2 mb-0 text-md-right"><button class="btn btn-outline-danger remove-process" type="button" aria-label="Hapus proses" title="Hapus proses"><i class="fas fa-trash" aria-hidden="true"></i></button></div></div></div></template>
    <template id="file-template"><div class="form-row align-items-end file-row mb-2"><div class="form-group col-md-4 mb-2"><label>Nama / jenis berkas</label><input class="form-control" data-name="label" maxlength="255" required></div><div class="form-group col-md-6 mb-2"><label>Pilih berkas</label><input class="form-control-file" data-name="file" type="file" accept=".pdf,.doc,.docx" required></div><div class="form-group col-md-2 mb-2"><button class="btn btn-outline-danger remove-file" type="button" aria-label="Hapus berkas"><i class="fas fa-trash" aria-hidden="true"></i></button></div></div></template>
@endsection

@push('scripts')
<script>
    (() => {
        const processRows = document.getElementById('process-rows');
        const fileRows = document.getElementById('file-rows');
        const addProcess = () => {
            const row = document.getElementById('process-template').content.firstElementChild.cloneNode(true);
            const service = row.querySelector('.process-service');
            const action = row.querySelector('.process-action');
            const custom = row.querySelector('.process-custom-action');
            const refresh = () => {
                const selected = service.options[service.selectedIndex];
                const name = selected?.dataset.name || '';
                const hasOptions = selected?.dataset.processOptions === '1';
                action.classList.toggle('d-none', !hasOptions);
                action.required = hasOptions;
                custom.classList.toggle('d-none', hasOptions);
                custom.required = !hasOptions && service.value !== '';
                row.querySelector('.process-action-label').textContent = hasOptions ? `Proses ${name}` : 'Uraian proses';
            };
            service.addEventListener('change', refresh);
            row.querySelector('.remove-process').addEventListener('click', () => row.remove());
            processRows.append(row);
            refresh();
        };
        const addFile = () => {
            const row = document.getElementById('file-template').content.firstElementChild.cloneNode(true);
            row.querySelectorAll('[data-name]').forEach(input => input.name = `files[${fileRows.children.length}][${input.dataset.name}]`);
            row.querySelector('.remove-file').addEventListener('click', () => row.remove());
            fileRows.append(row);
        };
        document.getElementById('add-process').addEventListener('click', addProcess);
        document.getElementById('add-file').addEventListener('click', addFile);
        addProcess();
        document.getElementById('notaris-order-form').addEventListener('submit', event => {
            [...processRows.children].forEach((row, index) => {
                const service = row.querySelector('.process-service');
                const hasOptions = service.options[service.selectedIndex]?.dataset.processOptions === '1';
                const action = hasOptions ? row.querySelector('.process-action') : row.querySelector('.process-custom-action');
                service.name = `processes[${index}][service_id]`;
                action.name = `processes[${index}][action]`;
            });
            [...fileRows.children].forEach((row, index) => row.querySelectorAll('[data-name]').forEach(input => input.name = `files[${index}][${input.dataset.name}]`));
            if (!processRows.children.length) { event.preventDefault(); window.alert('Tambahkan minimal satu proses.'); }
        });
    })();
</script>
@endpush
