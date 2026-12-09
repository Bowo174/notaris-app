@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])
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
<form method="POST" action="{{ route('notaris.work-sheets.update',$process) }}" class="bg-white border rounded shadow-sm p-4">
    @csrf @method('PATCH')
    <div class="form-row">
        <div class="form-group col-md-4"><label for="deed-date">Tanggal Akta</label><input id="deed-date" class="form-control" type="date" name="deed_date" required value="{{ old('deed_date',$process->notarisDeed?->deed_date?->format('Y-m-d')) }}"></div>
        <div class="form-group col-md-4"><label for="deed-nature">Sifat Akta</label><select id="deed-nature" class="form-control" name="deed_nature" required><option value="">Pilih sifat akta</option>@foreach($natures as $nature)<option value="{{ $nature }}" @selected(old('deed_nature',$process->notarisDeed?->deed_nature)===$nature)>{{ $nature }}</option>@endforeach</select></div>
        <div class="form-group col-md-4"><label for="description">Keterangan (opsional)</label><input id="description" class="form-control" name="description" value="{{ old('description',$process->notarisDeed?->description) }}" maxlength="255"></div>
    </div>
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
    <div class="d-flex justify-content-end"><a class="btn btn-light mr-2" href="{{ route('notaris.work-sheets.index') }}">Kembali</a><button class="btn btn-primary"><i class="fas fa-save mr-1" aria-hidden="true"></i>Simpan Data Akta</button></div>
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
})();
</script>
@endpush
