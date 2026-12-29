@extends('layouts.dashboard', ['role' => $role ?? 'Notaris', 'workspaceRoute' => $workspaceRoute ?? 'notaris', 'dashboardRoute' => $dashboardRoute ?? 'notaris.dashboard'])
@section('title', 'Lengkapi Buku Akta')
@section('content')
<div class="mb-4">
    <h1 class="h3 text-gray-800">Data Akta</h1>
    <p class="text-gray-600">{{ $process->order->order_code }} · {{ $process->order->client_name_snapshot }} · {{ $process->service?->name ?: $process->name_snapshot }}{{ $process->action_snapshot ? ' · '.$process->action_snapshot : '' }}</p>
</div>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@php
    $savedPeople = $process->notarisDeed?->appearers->sortBy('pivot.position')->map(fn ($person) => [
        'name' => $person->name,
        'birth_place' => $person->birth_place,
        'birth_date' => $person->birth_date?->format('Y-m-d'),
        'occupation' => $person->occupation,
        'nik' => $person->nik,
        'address' => $person->address,
    ])->all() ?? [];
    $people = old('appearers', $savedPeople ?: [[ 'name' => '', 'birth_place' => '', 'birth_date' => '', 'occupation' => '', 'nik' => '', 'address' => '' ]]);
@endphp
<form method="POST" action="{{ ($staffMode ?? false) ? route('staff.work-sheets.update', ['workspace' => 'notaris', 'source' => $process->id]) : route('notaris.work-sheets.update',$process) }}" class="bg-white border rounded shadow-sm p-4" enctype="multipart/form-data">
    @csrf @method('PATCH')
    <details open class="border rounded p-3 mb-4">
    <summary class="h5 font-weight-bold mb-3">Data Akta dan Status Berkas</summary>
    <div class="form-row">
        <div class="form-group col-md-4"><label for="deed-date">Tanggal Akta</label><input id="deed-date" class="form-control" type="date" name="deed_date" required value="{{ old('deed_date',$process->notarisDeed?->deed_date?->format('Y-m-d')) }}"></div>
        <div class="form-group col-md-4"><label for="deed-nature">Sifat Akta</label><select id="deed-nature" class="form-control" name="deed_nature" required><option value="">Pilih sifat akta</option>@foreach($natures as $nature)<option value="{{ $nature }}" @selected(old('deed_nature',$process->notarisDeed?->deed_nature)===$nature)>{{ $nature }}</option>@endforeach</select></div>
        <div class="form-group col-md-4"><label for="description">Keterangan (opsional)</label><input id="description" class="form-control" name="description" value="{{ old('description',$process->notarisDeed?->description) }}" maxlength="255"></div>
        <div class="form-group col-md-6 mb-0"><label for="file-status">Status Berkas Saat Ini</label><select id="file-status" class="form-control" name="file_status" required>@foreach(['Drafting', 'Sudah Ditandatangani', 'Cetak Salinan', 'Salinan Sudah Diterima'] as $fileStatus)<option value="{{ $fileStatus }}" @selected(old('file_status', $process->notarisDeed?->file_status ?? 'Drafting') === $fileStatus)>{{ $fileStatus }}</option>@endforeach</select></div>
    </div>
    </details>
    <details open class="border rounded p-3 mb-4">
    <summary class="h5 font-weight-bold mb-3">Data Penghadap</summary>
    <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3">
        <div><h2 class="h6 font-weight-bold mb-1">Penghadap</h2><small class="text-muted">Isi data setiap orang yang tercantum dalam akta, maksimal 6 orang.</small></div>
        <button class="btn btn-sm btn-outline-primary" type="button" id="add-appearer"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Penghadap</button>
    </div>
    <div id="appearer-rows">
        @foreach($people as $index => $person)
            <div class="appearer-row border-bottom pb-3 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2"><strong class="appearer-title">Penghadap {{ $index+1 }}</strong><button class="btn btn-sm btn-outline-danger remove-appearer" type="button" aria-label="Hapus penghadap" title="Hapus penghadap"><i class="fas fa-trash" aria-hidden="true"></i></button></div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label>Nama lengkap</label><input class="form-control" data-field="name" name="appearers[{{ $index }}][name]" value="{{ $person['name'] ?? '' }}" required maxlength="255"></div>
                    <div class="form-group col-md-6"><label>NIK (16 digit)</label><input class="form-control" data-field="nik" name="appearers[{{ $index }}][nik]" value="{{ $person['nik'] ?? '' }}" required inputmode="numeric" maxlength="16" pattern="[0-9]{16}"></div>
                    <div class="form-group col-md-4"><label>Tempat lahir</label><input class="form-control" data-field="birth_place" name="appearers[{{ $index }}][birth_place]" value="{{ $person['birth_place'] ?? '' }}" required maxlength="255"></div>
                    <div class="form-group col-md-4"><label>Tanggal lahir</label><input class="form-control" data-field="birth_date" type="date" name="appearers[{{ $index }}][birth_date]" value="{{ $person['birth_date'] ?? '' }}" required></div>
                    <div class="form-group col-md-4"><label>Pekerjaan</label><input class="form-control" data-field="occupation" name="appearers[{{ $index }}][occupation]" value="{{ $person['occupation'] ?? '' }}" required maxlength="255"></div>
                    <div class="form-group col-12 mb-0"><label>Alamat lengkap</label><textarea class="form-control" data-field="address" name="appearers[{{ $index }}][address]" rows="2" required maxlength="2000">{{ $person['address'] ?? '' }}</textarea></div>
                </div>
            </div>
        @endforeach
    </div>
    </details>
    <details open class="border rounded p-3 mb-4">
    <summary class="h5 font-weight-bold mb-3">Berkas Lainnya</summary>
    <section class="border rounded p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div><h2 class="h5 font-weight-bold mb-1">Berkas lainnya</h2><small class="text-muted">PDF, DOC, atau DOCX, maksimal 10 MB per file.</small></div>
            <button class="btn btn-sm btn-outline-primary mt-2 mt-sm-0" type="button" id="add-notaris-deed-file"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Berkas</button>
        </div>
        <div id="existing-notaris-deed-files">
            @forelse ($process->notarisDeed?->files ?? [] as $file)
                @php($isPdf = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION)) === 'pdf')
                <div class="border rounded p-2 mb-2 d-flex flex-wrap align-items-center justify-content-between notaris-deed-file" data-file-id="{{ $file->id }}">
                    <a class="mr-3" href="{{ ($staffMode ?? false) ? route('staff.work-sheets.files.preview', ['workspace' => 'notaris', 'file' => $file->id]) : route('notaris.work-sheets.files.preview', $file) }}" @if ($isPdf) data-pdf-preview data-pdf-preview-title="{{ $file->label }}" @else target="_blank" rel="noopener" @endif>
                        <strong class="d-block managed-file-label">{{ $file->label }}</strong>
                        <small class="text-muted managed-file-original">{{ $file->original_name }} · {{ number_format($file->size / 1024, 0) }} KB</small>
                    </a>
                    <span class="btn-group btn-group-sm mt-2 mt-sm-0 {{ ($staffMode ?? false) ? 'd-none' : '' }}">
                        <button type="button" class="btn btn-outline-primary js-rename-notaris-deed-file" data-update-url="{{ route('notaris.work-sheets.files.update', $file) }}" title="Ubah nama berkas" aria-label="Ubah nama berkas"><i class="fas fa-pen" aria-hidden="true"></i></button>
                        <button type="button" class="btn btn-outline-danger js-delete-notaris-deed-file" data-delete-url="{{ route('notaris.work-sheets.files.destroy', $file) }}" title="Hapus berkas" aria-label="Hapus berkas"><i class="fas fa-trash" aria-hidden="true"></i></button>
                    </span>
                </div>
            @empty
                <p class="text-muted small" id="no-notaris-deed-files">Belum ada berkas lainnya.</p>
            @endforelse
        </div>
        <div id="new-notaris-deed-files"></div>
        <small class="form-text text-muted">Berkas baru tersimpan bersama data akta. Nama berkas lama dapat diubah atau dihapus langsung.</small>
    </section>
    </details>
    @if ($staffMode ?? false)<div class="custom-control custom-checkbox mb-3"><input class="custom-control-input" type="checkbox" id="staff-validation-confirmed" name="staff_validation_confirmed" value="1" required><label class="custom-control-label" for="staff-validation-confirmed">Saya sudah memeriksa data dan siap mengirimkannya ke Buku Akta Notaris.</label></div>@endif
    <div class="d-flex justify-content-end"><a class="btn btn-light mr-2" href="{{ ($staffMode ?? false) ? route('staff.work-sheets.index') : route('notaris.work-sheets.index') }}">Kembali</a><button class="btn btn-primary"><i class="fas fa-save mr-1" aria-hidden="true"></i>{{ ($staffMode ?? false) ? 'Validasi & Kirim ke Notaris' : 'Simpan Data Akta' }}</button></div>
</form>
<template id="appearer-template">
    <div class="appearer-row border-bottom pb-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2"><strong class="appearer-title"></strong><button class="btn btn-sm btn-outline-danger remove-appearer" type="button" aria-label="Hapus penghadap" title="Hapus penghadap"><i class="fas fa-trash" aria-hidden="true"></i></button></div>
        <div class="form-row">
            <div class="form-group col-md-6"><label>Nama lengkap</label><input class="form-control" data-field="name" required maxlength="255"></div>
            <div class="form-group col-md-6"><label>NIK (16 digit)</label><input class="form-control" data-field="nik" required inputmode="numeric" maxlength="16" pattern="[0-9]{16}"></div>
            <div class="form-group col-md-4"><label>Tempat lahir</label><input class="form-control" data-field="birth_place" required maxlength="255"></div>
            <div class="form-group col-md-4"><label>Tanggal lahir</label><input class="form-control" data-field="birth_date" type="date" required></div>
            <div class="form-group col-md-4"><label>Pekerjaan</label><input class="form-control" data-field="occupation" required maxlength="255"></div>
            <div class="form-group col-12 mb-0"><label>Alamat lengkap</label><textarea class="form-control" data-field="address" rows="2" required maxlength="2000"></textarea></div>
        </div>
    </div>
</template>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(() => {
    const rows = document.getElementById('appearer-rows');
    const template = document.getElementById('appearer-template');
    const addButton = document.getElementById('add-appearer');
    const refresh = () => {
        const items = [...rows.querySelectorAll('.appearer-row')];
        items.forEach((row, index) => {
            row.querySelector('.appearer-title').textContent = `Penghadap ${index + 1}`;
            row.querySelectorAll('[data-field]').forEach(input => input.name = `appearers[${index}][${input.dataset.field}]`);
            row.querySelector('.remove-appearer').hidden = items.length === 1;
        });
        addButton.disabled = items.length >= 6;
    };
    addButton.addEventListener('click', () => {
        if (rows.querySelectorAll('.appearer-row').length >= 6) return;
        rows.append(template.content.cloneNode(true));
        refresh();
        rows.lastElementChild.querySelector('[data-field="name"]').focus();
    });
    rows.addEventListener('click', event => {
        const button = event.target.closest('.remove-appearer');
        if (button && rows.querySelectorAll('.appearer-row').length > 1) {
            button.closest('.appearer-row').remove();
            refresh();
        }
    });
    refresh();

    const newFiles = document.getElementById('new-notaris-deed-files');
    let fileIndex = 0;
    document.getElementById('add-notaris-deed-file').addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'form-row align-items-end border rounded p-2 mb-2';
        row.innerHTML = `<div class="form-group col-md-4 mb-2"><label>Nama / keterangan berkas</label><input class="form-control" name="documents[${fileIndex}][label]" maxlength="255" required></div><div class="form-group col-md-6 mb-2"><label>Pilih file</label><input class="form-control-file" type="file" name="documents[${fileIndex}][file]" accept=".pdf,.doc,.docx" required></div><div class="form-group col-md-2 mb-2"><button class="btn btn-outline-danger remove-new-notaris-file" type="button" aria-label="Hapus baris"><i class="fas fa-trash" aria-hidden="true"></i></button></div>`;
        row.querySelector('.remove-new-notaris-file').addEventListener('click', () => row.remove());
        newFiles.append(row);
        fileIndex++;
    });

    document.addEventListener('click', async event => {
        const renameButton = event.target.closest('.js-rename-notaris-deed-file');
        const deleteButton = event.target.closest('.js-delete-notaris-deed-file');
        if (!renameButton && !deleteButton) return;
        const button = renameButton || deleteButton;
        const item = button.closest('.notaris-deed-file');
        const csrf = document.querySelector('meta[name="csrf-token"]').content;

        if (renameButton) {
            const result = await Swal.fire({
                title: 'Ubah nama berkas',
                html: '<label for="notaris-file-label">Nama/keterangan berkas</label><input id="notaris-file-label" class="swal2-input" maxlength="255"><label for="notaris-file-name">Nama file</label><input id="notaris-file-name" class="swal2-input" maxlength="255">',
                footer: 'Ekstensi file harus tetap sama.', showCancelButton: true, confirmButtonText: 'Simpan', cancelButtonText: 'Batal',
                didOpen: popup => {
                    popup.querySelector('#notaris-file-label').value = item.querySelector('.managed-file-label').textContent;
                    popup.querySelector('#notaris-file-name').value = item.querySelector('.managed-file-original').textContent.split(' · ')[0];
                },
                preConfirm: () => {
                    const label = Swal.getPopup().querySelector('#notaris-file-label').value.trim();
                    const original_name = Swal.getPopup().querySelector('#notaris-file-name').value.trim();
                    if (!label || !original_name) return Swal.showValidationMessage('Nama berkas wajib diisi.');
                    return { label, original_name };
                }
            });
            if (!result.isConfirmed) return;
            button.disabled = true;
            try {
                const response = await fetch(button.dataset.updateUrl, { method: 'PATCH', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(result.value) });
                const payload = await response.json();
                if (!response.ok) throw new Error(Object.values(payload.errors || {}).flat().join(' · ') || payload.message || 'Nama berkas gagal diperbarui.');
                item.querySelector('.managed-file-label').textContent = payload.label;
                item.querySelector('.managed-file-original').textContent = payload.original_name;
                item.querySelector('a').dataset.pdfPreviewTitle = payload.label;
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: payload.message, timer: 1400, showConfirmButton: false });
            } catch (error) { Swal.fire({ icon: 'error', title: 'Gagal mengubah nama', text: error.message }); }
            finally { button.disabled = false; }
            return;
        }

        const confirmation = await Swal.fire({ icon: 'warning', title: 'Hapus berkas?', text: `Berkas "${item.querySelector('.managed-file-label').textContent}" akan dihapus permanen.`, showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#c0392b' });
        if (!confirmation.isConfirmed) return;
        button.disabled = true;
        try {
            const response = await fetch(button.dataset.deleteUrl, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Berkas gagal dihapus.');
            item.remove();
            Swal.fire({ icon: 'success', title: 'Terhapus', text: payload.message, timer: 1400, showConfirmButton: false });
        } catch (error) { button.disabled = false; Swal.fire({ icon: 'error', title: 'Gagal menghapus', text: error.message }); }
    });
})();
</script>
@endpush
