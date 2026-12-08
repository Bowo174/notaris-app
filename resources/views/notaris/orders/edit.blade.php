@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])

@section('title', 'Edit Pemesanan Notaris')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-4"><div><h1 class="h3 mb-1 text-gray-800">Edit Pemesanan</h1><p class="mb-0 text-gray-600">{{ $order->order_code }}</p></div><a href="{{ route('notaris.orders.show', $order) }}" class="btn btn-outline-secondary">Kembali</a></div>
    @if ($errors->any())<div class="alert alert-danger"><strong>Periksa kembali data berikut:</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('notaris.orders.update', $order) }}" enctype="multipart/form-data" id="notaris-order-edit-form">
        @csrf @method('PATCH')
        <section class="bg-white border rounded shadow-sm p-4 mb-4">
            <h2 class="h6 font-weight-bold mb-3">Data Pemohon</h2>
            <div class="form-row">
                <div class="form-group col-md-6"><label for="client-name">Nama pemohon</label><input id="client-name" name="client[name]" class="form-control" value="{{ old('client.name', $order->client_name_snapshot) }}" required maxlength="255"></div>
                <div class="form-group col-md-6"><label for="client-nik">NIK</label><input id="client-nik" name="client[nik]" class="form-control" value="{{ old('client.nik', $order->client_nik_snapshot) }}" inputmode="numeric" maxlength="16" pattern="[0-9]{16}"></div>
                <div class="form-group col-md-6"><label for="client-npwp">NPWP <span class="text-muted">(opsional)</span></label><input id="client-npwp" name="client[npwp]" class="form-control" value="{{ old('client.npwp', $order->client_npwp_snapshot) }}" inputmode="numeric" maxlength="32" pattern="[0-9. -]+" placeholder="Contoh: 12.345.678.9-012.000"></div>
                <div class="form-group col-md-4"><label for="client-type">Jenis pemohon</label><select id="client-type" name="client[client_type]" class="form-control" required><option value="perorangan" @selected(old('client.client_type', $order->client_type_snapshot) === 'perorangan')>Perorangan</option><option value="badan_usaha" @selected(old('client.client_type', $order->client_type_snapshot) === 'badan_usaha')>Badan usaha / badan hukum</option><option value="lembaga_non_ahu" @selected(old('client.client_type', $order->client_type_snapshot) === 'lembaga_non_ahu')>Lembaga / badan non-AHU</option></select></div>
                <div class="form-group col-md-4"><label for="client-phone">Nomor telepon</label><input id="client-phone" name="client[phone]" class="form-control" value="{{ old('client.phone', $order->client_phone_snapshot) }}" required maxlength="24"></div>
                <div class="form-group col-md-4"><label for="client-email">Email <span class="text-muted">(opsional)</span></label><input id="client-email" type="email" name="client[email]" class="form-control" value="{{ old('client.email', $order->client_email_snapshot) }}" maxlength="255"></div>
                <div class="form-group col-12"><label for="client-address">Alamat</label><textarea id="client-address" name="client[address]" class="form-control" rows="2" required>{{ old('client.address', $order->client_address_snapshot) }}</textarea></div>
                <div class="form-group col-12"><label for="order-title">Judul / pokok permohonan</label><input id="order-title" name="title" class="form-control" value="{{ old('title', $order->title) }}" required maxlength="255"></div>
                <div class="form-group col-12"><label for="related-parties">Pihak terkait <span class="text-muted">(opsional)</span></label><textarea id="related-parties" name="related_parties" class="form-control" rows="2">{{ old('related_parties', $order->related_parties) }}</textarea></div>
                <div class="form-group col-12 mb-0"><label for="internal-notes">Catatan internal <span class="text-muted">(opsional)</span></label><textarea id="internal-notes" name="internal_notes" class="form-control" rows="2">{{ old('internal_notes', $order->internal_notes) }}</textarea></div>
            </div>
        </section>

        <section class="bg-white border rounded shadow-sm p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 font-weight-bold mb-0">Layanan dan Proses</h2><button class="btn btn-sm btn-outline-primary" type="button" id="add-process"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Proses</button></div>
            <div id="process-rows">
                @foreach ($order->processes as $index => $process)
                    <div class="process-row border-bottom pb-3 mb-3" data-index="{{ $index }}">
                        <input type="hidden" name="processes[{{ $index }}][id]" value="{{ $process->id }}">
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-5 mb-md-0"><label>Layanan / badan</label><select name="processes[{{ $index }}][service_id]" class="form-control process-service" required><option value="">Pilih layanan</option>@foreach ($services as $service)<option value="{{ $service->id }}" data-name="{{ $service->name }}" @selected($process->service_id === $service->id)>{{ $service->name }}</option>@endforeach</select></div>
                            <div class="form-group col-md-5 mb-md-0"><label class="process-action-label">Proses / keterangan</label><select class="form-control process-action-select"><option value="">Pilih proses PT</option>@foreach ($ptActions as $action)<option value="{{ $action }}" @selected($process->action_snapshot === $action)>{{ $action }}</option>@endforeach</select><input class="form-control process-action-text d-none" value="{{ $process->action_snapshot }}" maxlength="255" placeholder="Tuliskan jenis proses"></div>
                            <div class="form-group col-md-2 mb-md-0 text-md-right"><button class="btn btn-outline-danger remove-process" type="button" aria-label="Hapus proses" title="Hapus proses"><i class="fas fa-trash" aria-hidden="true"></i></button></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="bg-white border rounded shadow-sm p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 font-weight-bold mb-0">Tambah Berkas Pendukung</h2><button class="btn btn-sm btn-outline-primary" type="button" id="add-file"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Berkas</button></div>
            <div id="file-rows"></div><small class="form-text text-muted">PDF, DOC, atau DOCX, maksimal 10 MB per berkas. Berkas lama dikelola dari halaman detail.</small>
        </section>
        <div class="d-flex justify-content-end mb-4"><a href="{{ route('notaris.orders.show', $order) }}" class="btn btn-light mr-2">Batal</a><button class="btn btn-primary" type="submit"><i class="fas fa-save mr-1" aria-hidden="true"></i>Simpan Perubahan</button></div>
    </form>

    <template id="new-process-template"><div class="process-row border-bottom pb-3 mb-3"><div class="form-row align-items-end"><div class="form-group col-md-5 mb-md-0"><label>Layanan / badan</label><select class="form-control process-service" required><option value="">Pilih layanan</option>@foreach ($services as $service)<option value="{{ $service->id }}" data-name="{{ $service->name }}">{{ $service->name }}</option>@endforeach</select></div><div class="form-group col-md-5 mb-md-0"><label class="process-action-label">Proses / keterangan</label><select class="form-control process-action-select"><option value="">Pilih proses PT</option>@foreach ($ptActions as $action)<option value="{{ $action }}">{{ $action }}</option>@endforeach</select><input class="form-control process-action-text d-none" maxlength="255" placeholder="Tuliskan jenis proses"></div><div class="form-group col-md-2 mb-md-0 text-md-right"><button class="btn btn-outline-danger remove-process" type="button" aria-label="Hapus proses"><i class="fas fa-trash" aria-hidden="true"></i></button></div></div></div></template>
    <template id="file-template"><div class="form-row align-items-end file-row mb-2"><div class="form-group col-md-4 mb-2"><label>Nama / jenis berkas</label><input class="form-control" data-name="label" maxlength="255" required></div><div class="form-group col-md-6 mb-2"><label>Pilih berkas</label><input class="form-control-file" data-name="file" type="file" accept=".pdf,.doc,.docx" required></div><div class="form-group col-md-2 mb-2"><button class="btn btn-outline-danger remove-file" type="button" aria-label="Hapus berkas"><i class="fas fa-trash" aria-hidden="true"></i></button></div></div></template>
@endsection

@push('scripts')
<script>
    (() => {
        const processRows = document.getElementById('process-rows');
        const fileRows = document.getElementById('file-rows');
        let nextProcessIndex = Math.max(-1, ...[...processRows.children].map(row => Number(row.dataset.index))) + 1;
        let nextFileIndex = 0;
        const setupRow = row => {
            const service = row.querySelector('.process-service');
            const select = row.querySelector('.process-action-select');
            const text = row.querySelector('.process-action-text');
            const refresh = () => {
                const name = service.options[service.selectedIndex]?.dataset.name || '';
                const isPt = name === 'PT';
                const index = row.dataset.index;
                select.classList.toggle('d-none', !isPt);
                text.classList.toggle('d-none', isPt);
                select.required = isPt;
                text.required = !isPt && service.value !== '';
                select.name = isPt ? `processes[${index}][action]` : '';
                text.name = isPt ? '' : `processes[${index}][action]`;
                row.querySelector('.process-action-label').textContent = isPt ? 'Proses PT' : 'Uraian proses';
            };
            service.addEventListener('change', refresh);
            row.querySelector('.remove-process').addEventListener('click', () => row.remove());
            refresh();
        };
        document.querySelectorAll('.process-row').forEach(setupRow);
        document.getElementById('add-process').addEventListener('click', () => {
            const row = document.getElementById('new-process-template').content.firstElementChild.cloneNode(true);
            const index = nextProcessIndex++;
            row.dataset.index = index;
            row.querySelector('.process-service').name = `processes[${index}][service_id]`;
            processRows.append(row);
            setupRow(row);
        });
        document.getElementById('add-file').addEventListener('click', () => {
            const row = document.getElementById('file-template').content.firstElementChild.cloneNode(true);
            row.querySelectorAll('[data-name]').forEach(input => input.name = `files[${nextFileIndex}][${input.dataset.name}]`);
            nextFileIndex++;
            row.querySelector('.remove-file').addEventListener('click', () => row.remove());
            fileRows.append(row);
        });
    })();
</script>
@endpush
