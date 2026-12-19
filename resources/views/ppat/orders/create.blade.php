@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Tambah Pemesanan')

@push('styles')
    <style>
        #create-order-form .order-form-section {
            border-color: #d7dde8 !important;
            border-left: 4px solid #174a45 !important;
            background: #fff;
        }

        #create-order-form label,
        #create-order-form legend,
        #create-order-form .custom-control-label {
            color: #343a40;
            font-weight: 600;
        }

        #create-order-form .form-control {
            color: #252b33;
            background-color: #f8fafc;
            border-color: #b9c2d0;
        }

        #create-order-form .form-control::placeholder {
            color: #687384;
            opacity: 1;
        }

        #create-order-form .form-control:focus {
            color: #212529;
            background-color: #fff;
            border-color: #4e73df;
            box-shadow: 0 0 0 .18rem rgba(78, 115, 223, .16);
        }

        #create-order-form .form-text,
        #create-order-form .text-muted {
            color: #626c79 !important;
        }

        #service-options {
            background: #f8fafc;
            border-color: #b9c2d0 !important;
        }

        #service-options .service-option {
            display: block;
            margin: 0;
            padding: .55rem .6rem .55rem 2rem;
            border-bottom: 1px solid #e6eaf0;
            border-radius: .25rem;
        }

        #service-options .service-option:last-child { border-bottom: 0; }
        #service-options .service-option.is-selected { background: #eaf2f1; }

        .section-toggle .fa-chevron-up {
            transition: transform .2s ease;
        }

        .section-toggle[aria-expanded="false"] .fa-chevron-up {
            transform: rotate(180deg);
        }
    </style>
@endpush

@section('content')
    <div class="mb-4">
        <a href="{{ route('ppat.orders.index') }}" class="small text-primary"><i class="fas fa-arrow-left mr-1"></i>Kembali
            ke
            pemesanan</a>
        <h1 class="h3 mt-2 mb-1 text-gray-800">Tambah Pemesanan</h1>
        <p class="mb-0 text-gray-600">Catat permintaan layanan dan data pemohonnya.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="font-weight-bold mb-1">Periksa kembali data berikut:</div>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="create-order-form" method="POST" action="{{ route('ppat.orders.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        <section class="order-form-section bg-white border rounded shadow-sm p-3 p-md-4 mb-4">
            <h2 class="h5 mb-3"><button class="section-toggle btn btn-link p-0 text-gray-800 font-weight-bold" type="button"
                    data-toggle="collapse" data-target="#client-section-fields" aria-expanded="true"
                    aria-controls="client-section-fields">Client / Pemohon <i class="fas fa-chevron-up ml-1"
                        aria-hidden="true"></i></button></h2>
            <div id="client-section-fields" class="collapse show">
                <div class="form-group">
                    <label for="client-mode">Data pemohon</label>
                    <select id="client-mode" name="client_mode" class="form-control" required>
                        <option value="new" {{ old('client_mode', 'new') === 'new' ? 'selected' : '' }}>Client baru
                        </option>
                        <option value="existing" {{ old('client_mode') === 'existing' ? 'selected' : '' }}>Pilih client
                            terdaftar</option>
                    </select>
                </div>
                <div class="form-group" id="existing-client-fields" hidden>
                    <label for="client-search">Cari nama, NIK, atau nomor WhatsApp</label>
                    <input id="client-search" type="search" class="form-control" autocomplete="off"
                        placeholder="Ketik minimal 2 karakter">
                    <div id="client-search-results" class="list-group mt-2" role="listbox"></div>
                    <input id="client_profile_id" type="hidden" name="client_profile_id"
                        value="{{ old('client_profile_id') }}">
                    <div id="selected-client" class="small text-success mt-2" aria-live="polite">
                        @if ($selectedClient)
                            Terpilih:
                            {{ $selectedClient->name }}{{ $selectedClient->nik ? ' · ' . $selectedClient->nik : '' }}
                        @endif
                    </div>
                </div>
                <div id="new-client-fields" class="row">
                    <div class="form-group col-md-6"><label for="client_name">Nama client / badan usaha</label><input
                            id="client_name" name="client[name]" value="{{ old('client.name') }}" class="form-control"
                            maxlength="255"></div>
                    <div class="form-group col-md-6"><label for="client_type">Tipe client</label><select id="client_type"
                            name="client[client_type]" class="form-control">
                            <option value="">Pilih tipe client</option>
                            <option value="perorangan" @selected(old('client.client_type') === 'perorangan')>Perorangan
                            </option>
                            <option value="badan_usaha" @selected(old('client.client_type') === 'badan_usaha')>Badan usaha /
                                badan hukum</option>
                            <option value="lembaga_non_ahu" @selected(old('client.client_type') === 'lembaga_non_ahu')>Lembaga
                                / badan / perkumpulan non AHU</option>
                        </select>
                    </div>
                    <div class="form-group col-md-6"><label for="client_nik">NIK / nomor identitas</label>
                        <input id="client_nik" name="client[nik]" value="{{ old('client.nik') }}" class="form-control"
                            maxlength="16" inputmode="numeric" autocomplete="off" aria-describedby="client-nik-help">
                    </div>
                    <small id="client-nik-help" class="form-text text-muted">Masukkan tepat 16 digit angka.</small>
                    <div class="form-group col-md-6"><label for="represented_party_name">Nama pihak yang diwakili <span
                                class="text-muted font-weight-normal">(opsional)</span></label><input
                            id="represented_party_name" name="client[represented_party_name]"
                            value="{{ old('client.represented_party_name') }}" class="form-control" maxlength="255"></div>
                    <div class="form-group col-md-6"><label for="client_phone">No. WhatsApp</label><input id="client_phone"
                            name="client[phone]" value="{{ old('client.phone') }}" class="form-control" maxlength="24">
                    </div>
                    <div class="form-group col-md-6"><label for="client_email">Email <span
                                class="text-muted font-weight-normal">(opsional, isi - jika tidak ada)</span></label><input id="client_email"
                            name="client[email]" type="text" inputmode="email" value="{{ old('client.email') }}" class="form-control"
                            maxlength="255"></div>
                    <div class="form-group col-12"><label for="client_address">Alamat</label>
                        <textarea id="client_address" name="client[address]" class="form-control"
                            rows="3" maxlength="5000">{{ old('client.address') }}</textarea>
                    </div>
                </div>
            </div>
        </section>

        <section class="order-form-section bg-white border rounded shadow-sm p-3 p-md-4 mb-4">
            <h2 class="h5 mb-3"><button class="section-toggle btn btn-link p-0 text-gray-800 font-weight-bold" type="button"
                    data-toggle="collapse" data-target="#order-section-fields" aria-expanded="true"
                    aria-controls="order-section-fields">Detail Pemesanan <i class="fas fa-chevron-up ml-1"
                        aria-hidden="true"></i></button></h2>
            <div id="order-section-fields" class="collapse show">
                <div class="form-group">
                    <label>Jenis Akta</label>
                    <input id="service-filter" type="search" class="form-control mb-2" placeholder="Cari jenis akta">
                    <div id="service-options" class="border rounded p-2" style="max-height: 240px; overflow-y: auto;">
                        @foreach ($services as $service)
                            <label class="custom-control custom-checkbox py-1 service-option"
                                data-search="{{ strtolower($service->code . ' ' . $service->name) }}" data-service-name="{{ $service->name }}">
                                <input class="custom-control-input" type="checkbox" name="services[]" value="{{ $service->id }}"
                                    @checked(in_array((string) $service->id, array_map('strval', old('services', []))))>
                                <span class="custom-control-label">{{ $service->code }} - {{ $service->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <small class="form-text text-muted">Pilih satu atau lebih jenis akta.</small>
                </div>
                <div id="ajb-party-fields" class="border rounded p-3 mb-3 bg-light" @if (!collect($services)->contains(fn ($service) => preg_match('/\bAJB\b|AKTA\s+JUAL\s+BELI/i', $service->name) === 1 && in_array((string) $service->id, array_map('strval', old('services', [])), true))) hidden @endif>
                    <div class="font-weight-bold mb-2">Para pihak AJB</div>
                    <div class="form-row mb-0">
                        <div class="form-group col-md-6 mb-md-0"><label for="seller-name">Nama Penjual</label><input id="seller-name" name="seller_name" value="{{ old('seller_name') }}" class="form-control" maxlength="255" autocomplete="name"></div>
                        <div class="form-group col-md-6 mb-0"><label for="buyer-name">Nama Pembeli</label><input id="buyer-name" name="buyer_name" value="{{ old('buyer_name') }}" class="form-control" maxlength="255" autocomplete="name"></div>
                    </div>
                    <small class="form-text text-muted mb-0">Data ini akan digunakan untuk Invoice dan mengisi awal pihak Penjual/Pembeli di Lembar Kerja AJB.</small>
                </div>
                <div class="custom-control custom-checkbox mb-3">
                    <input class="custom-control-input" type="checkbox" id="has_other_process" name="has_other_process"
                        value="1" @checked(old('has_other_process'))>
                    <label class="custom-control-label" for="has_other_process">Ada proses yang lainnya?</label>
                </div>
                @php($extraProcesses = is_array(old('extra_processes')) && count(old('extra_processes')) ? old('extra_processes') : [[]])
                <div id="other-process-fields" class="border rounded p-3 mb-3" @if (!old('has_other_process')) hidden @endif>
                    <div id="extra-process-list">
                        @foreach ($extraProcesses as $index => $extraProcess)
                            <div class="extra-process-row border-bottom pb-3 mb-3">
                                <fieldset class="form-group mb-2">
                                    <legend class="col-form-label pt-0">Apakah proses ini termasuk Akta atau Non-Akta?</legend>
                                    @foreach (['Akta', 'Non-Akta'] as $type)
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input class="custom-control-input extra-process-type" type="radio"
                                                id="extra-type-{{ $index }}-{{ $type === 'Akta' ? 'akta' : 'non-akta' }}"
                                                name="extra_processes[{{ $index }}][process_type]" value="{{ $type }}"
                                                @checked(($extraProcess['process_type'] ?? '') === $type)>
                                            <label class="custom-control-label"
                                                for="extra-type-{{ $index }}-{{ $type === 'Akta' ? 'akta' : 'non-akta' }}">{{ $type }}</label>
                                        </div>
                                    @endforeach
                                </fieldset>
                                <div class="extra-process-akta form-group mb-2">
                                    <label>Jenis Akta Lainnya</label>
                                    <input class="form-control extra-process-value" name="extra_processes[{{ $index }}][value]"
                                        maxlength="255" value="{{ ($extraProcess['process_type'] ?? '') === 'Akta' ? ($extraProcess['value'] ?? '') : '' }}">
                                </div>
                                <div class="extra-process-non-akta form-group mb-0" hidden>
                                    <label>Jenis Permohonan</label>
                                    <select class="form-control extra-process-value" name="extra_processes[{{ $index }}][value]">
                                        <option value="">Pilih jenis permohonan</option>
                                        @foreach ($nonAktaRequestTypes as $requestType)
                                            <option value="{{ $requestType }}" @selected(($extraProcess['process_type'] ?? '') === 'Non-Akta' && ($extraProcess['value'] ?? '') === $requestType)>{{ $requestType }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger remove-extra-process mt-2" @if (count($extraProcesses) < 2) hidden @endif>
                                    <i class="fas fa-trash mr-1" aria-hidden="true"></i>Hapus proses
                                </button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="add-extra-process" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah proses lainnya
                    </button>
                </div>
                <div class="form-group"><label for="title">Judul Pemesanan</label><input id="title" name="title"
                        value="{{ old('title') }}" class="form-control" maxlength="255" required></div>
                <div class="form-group"><label for="object_location">Informasi objek / lokasi</label>
                    <textarea id="object_location" name="object_location" class="form-control"
                        rows="2" maxlength="5000">{{ old('object_location') }}</textarea>
                </div>
                <div class="form-group"><label for="related_parties">Pihak lain yang terlibat <span
                            class="text-muted font-weight-normal">(opsional)</span></label>
                    <textarea id="related_parties" name="related_parties" class="form-control" rows="2"
                        maxlength="5000" placeholder="Nama dan peran pihak terkait">{{ old('related_parties') }}</textarea>
                </div>
                <div class="form-group mb-0"><label for="internal_notes">Catatan internal</label>
                    <textarea id="internal_notes" name="internal_notes" class="form-control"
                        rows="2" maxlength="5000">{{ old('internal_notes') }}</textarea>
                </div>
            </div>
        </section>

        <section class="order-form-section bg-white border rounded shadow-sm p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                <div>
                    <h2 class="h5 font-weight-bold text-gray-800 mb-1">Berkas Pendukung</h2>
                    <div class="small text-muted">PDF, DOC, atau DOCX; maksimal 10 MB per berkas.</div>
                </div><button type="button" class="btn btn-sm btn-outline-primary mt-2 mt-sm-0" id="add-order-file"><i
                        class="fas fa-plus mr-1"></i>Tambah Berkas</button>
            </div>
            <div id="order-files"></div>
        </section>

        <div class="d-flex justify-content-end mb-4"><a href="{{ route('ppat.orders.index') }}"
                class="btn btn-light mr-2">Batal</a><button class="btn btn-primary" type="submit"><i
                    class="fas fa-save mr-1"></i>Simpan Pemesanan</button></div>
    </form>
@endsection

@push('scripts')
    <script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            const form = document.getElementById('create-order-form');
            const mode = document.getElementById('client-mode');
            const existing = document.getElementById('existing-client-fields');
            const fresh = document.getElementById('new-client-fields');
            const requiredFields = ['client_name', 'client_type', 'client_phone', 'client_address'];
            const serviceFilter = document.getElementById('service-filter');
            const nikInput = document.getElementById('client_nik');
            const hasOtherProcess = document.getElementById('has_other_process');
            const otherProcessFields = document.getElementById('other-process-fields');
            const serviceInputs = document.querySelectorAll('#service-options input[name="services[]"]');
            const ajbPartyFields = document.getElementById('ajb-party-fields');
            const extraProcessList = document.getElementById('extra-process-list');
            let extraProcessIndex = {{ count($extraProcesses) }};
            let submitting = false;

            function updateServiceSelection() {
                serviceInputs.forEach((input) => input.closest('.service-option').classList.toggle('is-selected', input.checked));
                const hasAjb = [...serviceInputs].some(input => input.checked && /\bAJB\b|AKTA\s+JUAL\s+BELI/i.test(input.closest('.service-option').dataset.serviceName || ''));
                ajbPartyFields.hidden = !hasAjb;
                ajbPartyFields.querySelectorAll('input').forEach(input => { input.required = hasAjb; input.disabled = !hasAjb; });
            }
            serviceInputs.forEach((input) => input.addEventListener('change', updateServiceSelection));
            updateServiceSelection();

            nikInput.addEventListener('input', function () {
                nikInput.value = nikInput.value.replace(/\D/g, '').slice(0, 16);
            });

            function updateClientMode() {
                const isExisting = mode.value === 'existing';
                if (existing) existing.hidden = !isExisting;
                fresh.hidden = isExisting;
                const selector = document.getElementById('client_profile_id');
                selector.required = isExisting;
                fresh.querySelectorAll('input, select, textarea').forEach((field) => {
                    field.disabled = isExisting;
                });
                requiredFields.forEach((id) => {
                    document.getElementById(id).required = !isExisting;
                });
            }
            mode.addEventListener('change', updateClientMode);
            updateClientMode();

            serviceFilter.addEventListener('input', function () {
                const term = serviceFilter.value.trim().toLowerCase();
                document.querySelectorAll('.service-option').forEach((option) => {
                    option.hidden = !option.dataset.search.includes(term);
                });
            });

            function updateProcessFields() {
                const isShown = hasOtherProcess.checked;
                otherProcessFields.hidden = !isShown;
                extraProcessList.querySelectorAll('.extra-process-row').forEach(row => {
                    const isNonAkta = row.querySelector('.extra-process-type:checked')?.value === 'Non-Akta';
                    const aktaField = row.querySelector('.extra-process-akta');
                    const nonAktaField = row.querySelector('.extra-process-non-akta');
                    const aktaInput = aktaField.querySelector('.extra-process-value');
                    const nonAktaInput = nonAktaField.querySelector('.extra-process-value');
                    const radios = row.querySelectorAll('.extra-process-type');
                    radios.forEach(input => { input.required = isShown; input.disabled = !isShown; });
                    aktaField.hidden = isNonAkta;
                    nonAktaField.hidden = !isNonAkta;
                    aktaInput.disabled = !isShown || isNonAkta;
                    nonAktaInput.disabled = !isShown || !isNonAkta;
                    aktaInput.required = isShown && !isNonAkta;
                    nonAktaInput.required = isShown && isNonAkta;
                });
            }

            hasOtherProcess.addEventListener('change', updateProcessFields);
            extraProcessList.addEventListener('change', updateProcessFields);
            serviceInputs.forEach(input => input.addEventListener('change', updateProcessFields));
            document.getElementById('add-extra-process').addEventListener('click', function () {
                const index = extraProcessIndex++;
                const row = document.createElement('div');
                row.className = 'extra-process-row border-bottom pb-3 mb-3';
                row.innerHTML = `<fieldset class="form-group mb-2"><legend class="col-form-label pt-0">Apakah proses ini termasuk Akta atau Non-Akta?</legend><div class="custom-control custom-radio custom-control-inline"><input class="custom-control-input extra-process-type" type="radio" id="extra-type-${index}-akta" name="extra_processes[${index}][process_type]" value="Akta" required><label class="custom-control-label" for="extra-type-${index}-akta">Akta</label></div><div class="custom-control custom-radio custom-control-inline"><input class="custom-control-input extra-process-type" type="radio" id="extra-type-${index}-non-akta" name="extra_processes[${index}][process_type]" value="Non-Akta"><label class="custom-control-label" for="extra-type-${index}-non-akta">Non-Akta</label></div></fieldset><div class="extra-process-akta form-group mb-2"><label>Jenis Akta Lainnya</label><input class="form-control extra-process-value" name="extra_processes[${index}][value]" maxlength="255"></div><div class="extra-process-non-akta form-group mb-0" hidden><label>Jenis Permohonan</label><select class="form-control extra-process-value" name="extra_processes[${index}][value]" disabled><option value="">Pilih jenis permohonan</option>${@json($nonAktaRequestTypes).map(value => `<option value="${value}">${value}</option>`).join('')}</select></div><button type="button" class="btn btn-sm btn-outline-danger remove-extra-process mt-2"><i class="fas fa-trash mr-1" aria-hidden="true"></i>Hapus proses</button>`;
                extraProcessList.appendChild(row);
                updateProcessFields();
            });
            extraProcessList.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-extra-process');
                if (!button) return;
                button.closest('.extra-process-row').remove();
                const rows = extraProcessList.querySelectorAll('.extra-process-row');
                rows.forEach(row => { row.querySelector('.remove-extra-process').hidden = rows.length < 2; });
                updateProcessFields();
            });
            updateProcessFields();

            const search = document.getElementById('client-search');
            const results = document.getElementById('client-search-results');
            const selectedId = document.getElementById('client_profile_id');
            const selectedLabel = document.getElementById('selected-client');
            let searchTimer;
            search.addEventListener('input', function () {
                window.clearTimeout(searchTimer);
                selectedId.value = '';
                selectedLabel.textContent = '';
                const term = search.value.trim();
                if (term.length < 2) {
                    results.replaceChildren();
                    return;
                }
                searchTimer = window.setTimeout(async function () {
                    try {
                        const response = await fetch(
                            `{{ route('ppat.orders.clients.search') }}?q=${encodeURIComponent(term)}`, {
                            headers: {
                                Accept: 'application/json'
                            }
                        });
                        if (!response.ok) throw new Error('Pencarian client gagal.');
                        const clients = await response.json();
                        results.replaceChildren();
                        if (!clients.length) {
                            const empty = document.createElement('div');
                            empty.className = 'list-group-item small text-muted';
                            empty.textContent =
                                'Client tidak ditemukan. Pilih Client baru untuk mendaftarkannya.';
                            results.appendChild(empty);
                            return;
                        }
                        clients.forEach(function (client) {
                            const option = document.createElement('button');
                            option.type = 'button';
                            option.className =
                                'list-group-item list-group-item-action text-left';
                            option.textContent =
                                `${client.name} · ${client.nik || 'Tanpa NIK'} · ${client.phone}`;
                            option.addEventListener('click', function () {
                                selectedId.value = client.id;
                                selectedLabel.textContent =
                                    `Terpilih: ${client.name}${client.nik ? ` · ${client.nik}` : ''}`;
                                search.value = client.name;
                                results.replaceChildren();
                            });
                            results.appendChild(option);
                        });
                    } catch (error) {
                        results.replaceChildren();
                        const failure = document.createElement('div');
                        failure.className = 'list-group-item small text-danger';
                        failure.textContent = error.message;
                        results.appendChild(failure);
                    }
                }, 250);
            });

            let fileIndex = 0;
            document.getElementById('add-order-file').addEventListener('click', function () {
                const row = document.createElement('div');
                row.className = 'row align-items-end border-top pt-3 mt-3';
                row.innerHTML =
                    `<div class="form-group col-md-4"><label>Nama / jenis berkas</label><input name="files[${fileIndex}][label]" class="form-control" maxlength="255" required></div><div class="form-group col-md-6"><label>File PDF, DOC, atau DOCX</label><input name="files[${fileIndex}][file]" type="file" class="form-control-file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required></div><div class="form-group col-md-2"><button type="button" class="btn btn-outline-danger btn-block remove-order-file" aria-label="Hapus berkas"><i class="fas fa-trash"></i></button></div>`;
                row.querySelector('.remove-order-file').addEventListener('click', () => row.remove());
                document.getElementById('order-files').appendChild(row);
                fileIndex++;
            });

            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (submitting) return;

                const email = document.getElementById('client_email');
                const nik = document.getElementById('client_nik');
                const serviceSelected = [...serviceInputs].some(input => input.checked);
                let invalidField = null;
                let errorMessage = '';

                if (mode.value === 'new' && nik.value && !/^\d{16}$/.test(nik.value)) {
                    invalidField = nik;
                    errorMessage = 'NIK / nomor identitas harus terdiri dari tepat 16 digit angka.';
                } else if (mode.value === 'new' && email.value.trim() && email.value.trim() !== '-' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
                    invalidField = email;
                    errorMessage = 'Format email belum benar. Isi alamat email yang valid atau gunakan tanda - jika tidak ada.';
                } else if (mode.value === 'existing' && !document.getElementById('client_profile_id').value) {
                    invalidField = document.getElementById('client-search');
                    errorMessage = 'Pilih client dari hasil pencarian terlebih dahulu.';
                } else if (!serviceSelected && !hasOtherProcess.checked) {
                    invalidField = serviceFilter;
                    errorMessage = 'Pilih minimal satu jenis akta atau tambahkan proses lainnya.';
                }

                const extraProcessRows = extraProcessList.querySelectorAll('.extra-process-row');
                if (!errorMessage && hasOtherProcess.checked && extraProcessRows.length > 20) {
                    invalidField = document.getElementById('add-extra-process');
                    errorMessage = 'Jumlah proses tambahan maksimal 20.';
                }

                const fileRows = [...document.querySelectorAll('#order-files > .row')];
                if (!errorMessage && fileRows.length > 20) {
                    invalidField = document.getElementById('add-order-file');
                    errorMessage = 'Jumlah berkas pendukung maksimal 20 file.';
                }

                const allowedExtensions = ['pdf', 'doc', 'docx'];
                for (const row of fileRows) {
                    if (errorMessage) break;
                    const label = row.querySelector('input[name$="[label]"]');
                    const input = row.querySelector('input[type="file"]');
                    const file = input?.files?.[0];
                    if (!label?.value.trim() || !file) {
                        invalidField = !label?.value.trim() ? label : input;
                        errorMessage = 'Lengkapi nama berkas dan pilih file untuk setiap baris berkas.';
                        break;
                    }

                    const extension = file.name.split('.').pop().toLowerCase();
                    if (!allowedExtensions.includes(extension)) {
                        invalidField = input;
                        errorMessage = 'Berkas harus berformat PDF, DOC, atau DOCX.';
                        break;
                    }
                    if (file.size > 10 * 1024 * 1024) {
                        invalidField = input;
                        errorMessage = `Ukuran file "${file.name}" melebihi batas 10 MB.`;
                        break;
                    }
                }

                if (!errorMessage && !form.checkValidity()) {
                    invalidField = form.querySelector(':invalid');
                    const label = invalidField?.labels?.[0]?.textContent?.trim();
                    errorMessage = label ? `Mohon lengkapi atau periksa input: ${label}.` : (invalidField?.validationMessage || 'Mohon periksa kembali semua input.');
                }

                if (errorMessage) {
                    if (window.Swal) {
                        await Swal.fire({ icon: 'warning', title: 'Data belum valid', text: errorMessage, confirmButtonText: 'Periksa' });
                    } else {
                        window.alert(errorMessage);
                    }
                    if (invalidField) {
                        const collapsedSection = invalidField.closest('.collapse:not(.show)');
                        if (collapsedSection) $(collapsedSection).collapse('show');
                        window.setTimeout(() => {
                            invalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            invalidField.focus({ preventScroll: true });
                        }, collapsedSection ? 250 : 0);
                    }
                    return;
                }

                submitting = true;
                const submitButton = form.querySelector('button[type="submit"]');
                if (submitButton) submitButton.disabled = true;
                HTMLFormElement.prototype.submit.call(form);
            });
        })();
    </script>
@endpush
