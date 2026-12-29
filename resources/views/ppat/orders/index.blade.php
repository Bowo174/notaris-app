@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Pemesanan')

@push('styles')
    <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
    <style>
        #orders-table { width: 100% !important; }
        .order-status-control { min-width: 185px; }
        .order-actions { white-space: nowrap; display: flex; justify-content: center; gap: .35rem; }
        .ppat-work-sheet-actions { display: flex; flex-direction: column; align-items: flex-start; gap: .3rem; min-width: 140px; }
        .ppat-work-sheet-button { min-width: 138px; text-align: left; white-space: nowrap; }
        .edit-order-modal .modal-dialog { max-width: 980px; }
        .edit-order-modal .modal-body { max-height: calc(100vh - 200px); overflow-y: auto; }
        .order-service-options { max-height: 180px; overflow-y: auto; }
        @media (max-width: 575.98px) {
            .edit-order-modal .modal-dialog { margin: .5rem; }
            .edit-order-modal .modal-body { max-height: calc(100vh - 150px); padding: 1rem; }
        }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">Pemesanan</h1><p class="mb-0 text-gray-600">Daftar pekerjaan layanan PPAT.</p></div>
        <a href="{{ route('ppat.orders.create') }}" class="btn btn-primary mt-3 mt-md-0"><i class="fas fa-plus mr-2" aria-hidden="true"></i>Tambah Pemesanan</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
    @endif
    @if ($errors->has('status'))
        <div class="alert alert-danger" role="alert">{{ $errors->first('status') }}</div>
    @endif

    <div class="table-responsive bg-white border rounded shadow-sm p-3">
        <table id="orders-table" class="table table-hover mb-0">
            <thead class="thead-light"><tr><th>No.</th><th>Kode Pemesanan</th><th>Pemohon</th><th>Judul Pemesanan</th><th>Proses</th><th>Status</th><th>Berkas</th><th>Tanggal</th><th>Lembar Kerja</th><th>Aksi</th><th>NIK</th></tr></thead>
        </table>
    </div>

    <div class="modal fade edit-order-modal" id="editOrderModal" tabindex="-1" role="dialog" aria-labelledby="editOrderTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable" role="document">
            <form id="editOrderForm" class="modal-content" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <div class="modal-header"><div><h2 class="modal-title h5 mb-1" id="editOrderTitle">Edit Pemesanan</h2><div id="editOrderReference" class="small text-muted"></div></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <div id="editOrderErrors" class="alert alert-danger d-none" role="alert"></div>
                    <h3 class="h6 font-weight-bold border-bottom pb-2 mb-3">Client / Pemohon</h3>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label for="edit_client_name">Nama</label><input id="edit_client_name" name="client[name]" class="form-control" maxlength="255" required></div>
                        <div class="form-group col-md-6"><label for="edit_client_type">Tipe client</label><select id="edit_client_type" name="client[client_type]" class="form-control" required><option value="perorangan">Perorangan</option><option value="badan_usaha">Badan usaha / badan hukum</option><option value="lembaga_non_ahu">Lembaga / badan / perkumpulan non AHU</option><option value="individu">Individu (data lama)</option><option value="kuasa">Kuasa (data lama)</option></select></div>
                        <div class="form-group col-md-6"><label for="edit_client_nik">NIK / nomor identitas</label><input id="edit_client_nik" name="client[nik]" class="form-control" maxlength="16" inputmode="numeric" autocomplete="off"><small class="form-text text-muted">Masukkan tepat 16 digit angka.</small></div>
                        <div class="form-group col-md-6"><label for="edit_represented">Nama pihak yang diwakili</label><input id="edit_represented" name="client[represented_party_name]" class="form-control" maxlength="255"></div>
                        <div class="form-group col-md-6"><label for="edit_client_phone">No. WhatsApp</label><input id="edit_client_phone" name="client[phone]" class="form-control" maxlength="24" required></div>
                        <div class="form-group col-md-6"><label for="edit_client_email">Email <span class="text-muted font-weight-normal">(opsional, isi - jika tidak ada)</span></label><input id="edit_client_email" name="client[email]" type="text" inputmode="email" class="form-control" maxlength="255"></div>
                        <div class="form-group col-12"><label for="edit_client_address">Alamat</label><textarea id="edit_client_address" name="client[address]" class="form-control" rows="2" required></textarea></div>
                    </div>

                    <h3 class="h6 font-weight-bold border-bottom pb-2 mb-3">Detail Pemesanan</h3>
                    <div class="form-group"><label>Jenis Akta</label><div class="order-service-options border rounded p-2">
                        @foreach ($services as $service)
                            <label class="custom-control custom-checkbox py-1 mb-1"><input class="custom-control-input edit-order-service" type="checkbox" name="services[]" value="{{ $service->id }}" disabled><span class="custom-control-label">{{ $service->code }} - {{ $service->name }}</span></label>
                        @endforeach
                    </div><small class="form-text text-muted">Jenis proses tidak dapat diubah setelah pemesanan dibuat.</small></div>
                    <div class="form-group"><label>Daftar proses</label><div id="edit-process-list" class="border rounded p-2"></div></div>
                    <div id="edit-ajb-party-fields" class="border rounded p-3 mb-3 bg-light" hidden><div class="font-weight-bold mb-2">Para pihak AJB</div><div class="form-row mb-0"><div class="form-group col-md-6 mb-md-0"><label for="edit_seller_name">Nama Penjual</label><input id="edit_seller_name" name="seller_name" class="form-control" maxlength="255"></div><div class="form-group col-md-6 mb-0"><label for="edit_buyer_name">Nama Pembeli</label><input id="edit_buyer_name" name="buyer_name" class="form-control" maxlength="255"></div></div><small class="form-text text-muted mb-0">Nama ini dipakai pada Invoice dan sebagai nilai awal pihak di Lembar Kerja AJB.</small></div>
                    <div class="form-group"><label for="edit_order_title">Judul Pemesanan</label><input id="edit_order_title" name="title" class="form-control" maxlength="255" required></div>
                    <div class="form-group"><label for="edit_object_location">Informasi objek / lokasi</label><textarea id="edit_object_location" name="object_location" class="form-control" rows="2"></textarea></div>
                    <div class="form-group"><label for="edit_related_parties">Pihak lain yang terlibat</label><textarea id="edit_related_parties" name="related_parties" class="form-control" rows="2"></textarea></div>
                    <div class="form-group"><label for="edit_internal_notes">Catatan internal</label><textarea id="edit_internal_notes" name="internal_notes" class="form-control" rows="2"></textarea></div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3"><div><h3 class="h6 font-weight-bold mb-1">Berkas Persyaratan</h3><span id="editRequirementsStatusBadge" class="badge badge-warning">Belum lengkap</span></div><button type="button" id="toggleEditRequirementsStatus" class="btn btn-sm btn-outline-success"><i class="fas fa-check mr-1" aria-hidden="true"></i>Tandai lengkap</button></div>
                    <div id="editExistingFiles" class="list-group mb-3"></div>
                    <div id="editNewFiles"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addEditOrderFile"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah berkas</button>
                    <small class="form-text text-muted">PDF, DOC, atau DOCX; maksimal 10 MB per berkas. Berkas baru akan ditambahkan ke pemesanan.</small>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="saveEditOrder"><i class="fas fa-save mr-1" aria-hidden="true"></i>Simpan Perubahan</button></div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script>
        $(function () {
            $('#orders-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: @json(route('ppat.orders.index')),
                order: [[7, 'desc']],
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'order_code', name: 'order_code' },
                    {
                        data: 'client_name_snapshot', name: 'client_name_snapshot',
                        render: function (value, type, row) {
                            if (type !== 'display') return value;
                            const name = $('<div>').text(value || '').html();
                            const nik = $('<div>').text(row.client_nik_snapshot || 'Identitas belum dicatat').html();
                            return `${name}<div class="small text-muted">${nik}</div>`;
                        }
                    },
                    { data: 'title', name: 'title' },
                    { data: 'processes_display', name: 'service_name_snapshot', orderable: false, searchable: false },
                    { data: 'status_control', name: 'status', orderable: false, searchable: false },
                    { data: 'files_count', name: 'files_count', searchable: false, className: 'text-center', render: value => `${value} berkas` },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'work_sheet_control', name: 'work_sheet_control', orderable: false, searchable: false, className: 'text-nowrap' },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'client_nik_snapshot', name: 'client_nik_snapshot', visible: false, orderable: false }
                ],
                pageLength: 10,
                lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: {
                    emptyTable: 'Belum ada pemesanan',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ pemesanan',
                    infoEmpty: 'Tidak ada pemesanan untuk ditampilkan',
                    infoFiltered: '(disaring dari _MAX_ pemesanan)',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    loadingRecords: 'Memuat data...',
                    processing: 'Memproses...',
                    search: 'Cari:',
                    zeroRecords: 'Pemesanan tidak ditemukan',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });

            const table = $('#orders-table').DataTable();
            const modal = $('#editOrderModal');
            const form = document.getElementById('editOrderForm');
            const editRequirementsButton = document.getElementById('toggleEditRequirementsStatus');
            const editRequirementsBadge = document.getElementById('editRequirementsStatusBadge');
            let editFileIndex = 0;

            function renderEditRequirementsStatus(status) {
                editRequirementsBadge.textContent = status;
                editRequirementsBadge.className = `badge ${status === 'Lengkap' ? 'badge-success' : 'badge-warning'}`;
                editRequirementsButton.className = `btn btn-sm ${status === 'Lengkap' ? 'btn-outline-warning' : 'btn-outline-success'}`;
                editRequirementsButton.innerHTML = `<i class="fas ${status === 'Lengkap' ? 'fa-undo' : 'fa-check'} mr-1" aria-hidden="true"></i>${status === 'Lengkap' ? 'Tandai belum lengkap' : 'Tandai lengkap'}`;
            }

            editRequirementsButton.addEventListener('click', async function () {
                const button = this;
                const nextStatus = editRequirementsBadge.textContent === 'Lengkap' ? 'Belum lengkap' : 'Lengkap';
                button.disabled = true;
                try {
                    const response = await fetch(`${@json(url('/ppat/pemesanan'))}/${button.dataset.orderId}/requirements-status`, {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify({ requirements_status: nextStatus }),
                    });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat().join(' · ') || 'Status persyaratan gagal diperbarui.');
                    renderEditRequirementsStatus(result.requirements_status);
                    Swal.fire({ icon: 'success', title: 'Status diperbarui', text: result.message, timer: 1400, showConfirmButton: false });
                } catch (error) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
                } finally {
                    button.disabled = false;
                }
            });

            form.elements['client[nik]'].addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 16);
            });

            function setValue(name, value) {
                const field = form.elements[name];
                if (field) field.value = value ?? '';
            }
            function escaped(value) { return $('<div>').text(value ?? '').html(); }

            $('#orders-table').on('click', '.js-edit-order', function () {
                const row = table.row($(this).closest('tr')).data();
                if (!row) return;
                form.action = @json(url('/ppat/pemesanan')) + '/' + row.id;
                editRequirementsButton.dataset.orderId = row.id;
                renderEditRequirementsStatus(row.requirements_status || 'Belum lengkap');
                form.reset();
                $('#editOrderReference').text(`${row.order_code || ''} · ${row.title || ''}`);
                $('#editOrderErrors').addClass('d-none').empty();
                $('#editNewFiles').empty();
                editFileIndex = 0;
                setValue('client[name]', row.client_name_snapshot);
                setValue('client[client_type]', row.client_type_snapshot);
                setValue('client[nik]', row.client_nik_snapshot);
                setValue('client[represented_party_name]', row.represented_party_snapshot);
                setValue('client[phone]', row.client_phone_snapshot);
                setValue('client[email]', row.client_email_snapshot);
                setValue('client[address]', row.client_address_snapshot);
                setValue('title', row.title);
                const processes = row.processes_data || [];
                $('#edit-process-list').html(processes.map(process => `<div class="mb-1"><span class="badge badge-light border">${escaped(process.process_type)}</span> ${escaped(process.name)}</div>`).join('') || '<span class="text-muted">Belum ada proses.</span>');
                const hasAjb = processes.some(process => /\bAJB\b|AKTA\s+JUAL\s+BELI/i.test(process.name || ''));
                document.getElementById('edit-ajb-party-fields').hidden = !hasAjb;
                setValue('seller_name', row.seller_name);
                setValue('buyer_name', row.buyer_name);
                form.elements.seller_name.required = hasAjb;
                form.elements.buyer_name.required = hasAjb;
                setValue('object_location', row.object_location);
                setValue('related_parties', row.related_parties);
                setValue('internal_notes', row.internal_notes);
                const serviceIds = (row.service_ids || []).map(String);
                form.querySelectorAll('.edit-order-service').forEach(input => { input.checked = serviceIds.includes(input.value); });
                const files = row.order_files || [];
                $('#editExistingFiles').html(files.map(file => { const isPdf = String(file.original_name || '').toLowerCase().endsWith('.pdf'); return `<div class="list-group-item d-flex flex-wrap align-items-center justify-content-between" data-file-id="${Number(file.id)}"><a class="mr-3" href="${@json(url('/ppat/berkas-pemesanan'))}/${Number(file.id)}" ${isPdf ? `data-pdf-preview data-pdf-preview-title="${escaped(file.label)}"` : ''}><strong class="existing-file-label">${escaped(file.label)}</strong><span class="small text-muted d-block existing-file-original">${escaped(file.original_name)}</span></a><span class="order-actions"><button type="button" class="btn btn-sm btn-outline-primary js-rename-order-file" title="Ubah nama berkas" aria-label="Ubah nama berkas"><i class="fas fa-pen" aria-hidden="true"></i></button><button type="button" class="btn btn-sm btn-outline-danger js-delete-order-file" title="Hapus berkas" aria-label="Hapus berkas"><i class="fas fa-trash" aria-hidden="true"></i></button></span></div>`; }).join('') || '<div class="small text-muted">Belum ada berkas.</div>');
                modal.modal('show');
            });

            $('#editExistingFiles').on('click', '.js-rename-order-file', async function () {
                const item = this.closest('[data-file-id]');
                const label = item.querySelector('.existing-file-label');
                const result = await Swal.fire({
                    title: 'Ubah nama berkas',
                    html: '<label for="rename-file-label">Nama/keterangan berkas</label><input id="rename-file-label" class="swal2-input" maxlength="255"><label for="rename-file-original">Nama file saat diunduh</label><input id="rename-file-original" class="swal2-input" maxlength="255">',
                    footer: 'Ekstensi file harus tetap sama (contoh: .pdf).',
                    showCancelButton: true,
                    confirmButtonText: 'Simpan',
                    cancelButtonText: 'Batal',
                    didOpen: popup => {
                        popup.querySelector('#rename-file-label').value = label.textContent;
                        popup.querySelector('#rename-file-original').value = item.querySelector('.existing-file-original').textContent;
                    },
                    preConfirm: () => {
                        const nextLabel = Swal.getPopup().querySelector('#rename-file-label').value.trim();
                        const nextName = Swal.getPopup().querySelector('#rename-file-original').value.trim();
                        if (!nextLabel || !nextName) return Swal.showValidationMessage('Kedua nama wajib diisi.');
                        return { label: nextLabel, original_name: nextName };
                    },
                });
                if (!result.isConfirmed) return;
                this.disabled = true;
                try {
                    const response = await fetch(`${@json(url('/ppat/berkas-pemesanan'))}/${item.dataset.fileId}`, {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify(result.value),
                    });
                    const data = await response.json();
                    if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' · ') || data.message || 'Nama berkas gagal diperbarui.');
                    label.textContent = data.label;
                    item.querySelector('.existing-file-original').textContent = data.original_name;
                    Swal.fire({ icon: 'success', title: 'Tersimpan', text: data.message, timer: 1500, showConfirmButton: false });
                } catch (error) {
                    Swal.fire({ icon: 'error', title: 'Gagal mengubah nama', text: error.message });
                } finally {
                    this.disabled = false;
                }
            });

            $('#editExistingFiles').on('click', '.js-delete-order-file', async function () {
                const button = this;
                const item = button.closest('[data-file-id]');
                const confirmation = await Swal.fire({
                    icon: 'warning', title: 'Hapus berkas?',
                    text: `Berkas "${item.querySelector('.existing-file-label').textContent}" akan dihapus permanen.`,
                    showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#c0392b',
                });
                if (!confirmation.isConfirmed) return;
                button.disabled = true;
                try {
                    const response = await fetch(`${@json(url('/ppat/berkas-pemesanan'))}/${item.dataset.fileId}`, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    });
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'Berkas gagal dihapus.');
                    item.remove();
                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Terhapus', text: data.message, timer: 1500, showConfirmButton: false });
                } catch (error) {
                    Swal.fire({ icon: 'error', title: 'Gagal menghapus', text: error.message });
                    button.disabled = false;
                }
            });

            $('#orders-table').on('click', '.js-delete-order', async function () {
                const button = this;
                const confirmation = await Swal.fire({
                    icon: 'warning',
                    title: 'Hapus pemesanan?',
                    text: `Pemesanan "${button.dataset.title}" beserta lembar kerja dan berkasnya akan dihapus permanen.`,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#c0392b',
                });
                if (!confirmation.isConfirmed) return;

                button.disabled = true;
                try {
                    const response = await fetch(`${@json(url('/ppat/pemesanan'))}/${button.dataset.id}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Pemesanan gagal dihapus.');

                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Terhapus', text: result.message, timer: 1800, showConfirmButton: false });
                } catch (error) {
                    Swal.fire({ icon: 'error', title: 'Gagal menghapus', text: error.message });
                    button.disabled = false;
                }
            });

            $('#orders-table').on('click', '.js-download-receipt', async function () {
                const button = this;
                button.disabled = true;
                try {
                    const response = await fetch(button.dataset.url, {
                        headers: { 'Accept': 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' },
                    });
                    const contentType = response.headers.get('Content-Type') || '';
                    if (!response.ok || !contentType.includes('wordprocessingml.document')) {
                        throw new Error('Tanda terima gagal diunduh. Pastikan sesi login masih aktif.');
                    }

                    const disposition = response.headers.get('Content-Disposition') || '';
                    const filename = disposition.match(/filename="?([^";]+)"?/i)?.[1] || 'Tanda-Terima.docx';
                    const fileUrl = URL.createObjectURL(await response.blob());
                    const downloadLink = document.createElement('a');
                    downloadLink.href = fileUrl;
                    downloadLink.download = filename;
                    document.body.appendChild(downloadLink);
                    downloadLink.click();
                    downloadLink.remove();
                    window.setTimeout(() => URL.revokeObjectURL(fileUrl), 1000);
                } catch (error) {
                    Swal.fire({ icon: 'error', title: 'Gagal mengunduh', text: error.message });
                } finally {
                    button.disabled = false;
                }
            });

            $('#addEditOrderFile').on('click', function () {
                const row = document.createElement('div');
                row.className = 'border rounded p-3 mb-2';
                row.innerHTML = `<div class="form-row align-items-end"><div class="form-group col-md-4"><label>Nama / jenis berkas</label><input name="files[${editFileIndex}][label]" class="form-control" maxlength="255" required></div><div class="form-group col-md-7"><label>File PDF, DOC, atau DOCX</label><input name="files[${editFileIndex}][file]" type="file" class="form-control-file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required></div><div class="form-group col-md-1 mb-3"><button type="button" class="btn btn-outline-danger remove-edit-file" aria-label="Hapus berkas"><i class="fas fa-trash" aria-hidden="true"></i></button></div></div>`;
                row.querySelector('.remove-edit-file').addEventListener('click', () => row.remove());
                $('#editNewFiles').append(row);
                editFileIndex++;
            });

            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                const button = document.getElementById('saveEditOrder');
                const errorBox = document.getElementById('editOrderErrors');
                button.disabled = true;
                errorBox.classList.add('d-none');
                try {
                    const payload = new FormData(form);
                    payload.delete('services[]');
                    form.querySelectorAll('.edit-order-service:checked').forEach(input => {
                        payload.append('services[]', input.value);
                    });

                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: payload
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        const messages = Object.values(result.errors || {}).flat();
                        throw new Error(messages.join(' · ') || result.message || 'Pemesanan gagal diperbarui.');
                    }
                    modal.modal('hide');
                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: result.message, timer: 1800, showConfirmButton: false });
                } catch (error) {
                    errorBox.textContent = error.message;
                    errorBox.classList.remove('d-none');
                    Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: error.message });
                } finally {
                    button.disabled = false;
                }
            });
        });
    </script>
@endpush
