@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Detail Pemesanan')

@section('content')
    <div class="mb-4"><a href="{{ route('ppat.orders.index') }}" class="small text-primary"><i class="fas fa-arrow-left mr-1"></i>Kembali ke pemesanan</a><div class="d-flex flex-wrap align-items-center justify-content-between mt-2"><div><h1 class="h3 mb-1 text-gray-800">{{ $order->title }}</h1><p class="mb-0 text-gray-600">Dibuat {{ $order->created_at->format('d/m/Y H:i') }} oleh {{ $order->creator->name }}</p></div><form method="POST" action="{{ route('ppat.orders.status.update', $order) }}" class="d-flex align-items-center mt-2 mt-md-0">@csrf @method('PATCH')<label for="order-status" class="sr-only">Status pemesanan</label><select id="order-status" name="status" class="form-control form-control-sm mr-2">@foreach ($statuses as $status)<option value="{{ $status }}" @selected($order->status === $status)>{{ $status }}</option>@endforeach</select><button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-save mr-1"></i>Simpan</button></form></div></div>
    @if (session('success'))<div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>@endif
    @if ($errors->has('status'))<div class="alert alert-danger" role="alert">{{ $errors->first('status') }}</div>@endif

    <div class="row">
        <div class="col-lg-6 mb-4"><section class="bg-white border rounded shadow-sm p-4 h-100"><h2 class="h5 font-weight-bold mb-3">Client / Pemohon</h2><dl class="row mb-0"><dt class="col-sm-4">Nama</dt><dd class="col-sm-8">{{ $order->client_name_snapshot }}</dd><dt class="col-sm-4">Tipe</dt><dd class="col-sm-8">{{ ['perorangan' => 'Perorangan', 'individu' => 'Individu', 'badan_usaha' => 'Badan usaha / badan hukum', 'lembaga_non_ahu' => 'Lembaga / badan / perkumpulan non AHU', 'kuasa' => 'Kuasa'][$order->client_type_snapshot] ?? $order->client_type_snapshot }}</dd>@if ($order->represented_party_snapshot)<dt class="col-sm-4">Mewakili</dt><dd class="col-sm-8">{{ $order->represented_party_snapshot }}</dd>@endif<dt class="col-sm-4">Identitas</dt><dd class="col-sm-8">{{ $order->client_nik_snapshot ?: '-' }}</dd><dt class="col-sm-4">WhatsApp</dt><dd class="col-sm-8">{{ $order->client_phone_snapshot }}</dd><dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $order->client_email_snapshot ?: '-' }}</dd><dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{!! nl2br(e($order->client_address_snapshot)) !!}</dd></dl></section></div>
        <div class="col-lg-6 mb-4"><section class="bg-white border rounded shadow-sm p-4 h-100"><h2 class="h5 font-weight-bold mb-3">Detail Pemesanan</h2><dl class="row mb-0"><dt class="col-sm-4">Proses</dt><dd class="col-sm-8">@forelse ($order->processes as $process)<div><span class="badge badge-light border">{{ $process->process_type }}</span> {{ $process->name_snapshot }}</div>@empty{{ $order->service_name_snapshot ?: '-' }}@endforelse</dd>@if ($order->seller_name || $order->buyer_name)<dt class="col-sm-4">Nama Penjual</dt><dd class="col-sm-8">{{ $order->seller_name ?: '-' }}</dd><dt class="col-sm-4">Nama Pembeli</dt><dd class="col-sm-8">{{ $order->buyer_name ?: '-' }}</dd>@endif<dt class="col-sm-4">Judul Pemesanan</dt><dd class="col-sm-8">{{ $order->title }}</dd><dt class="col-sm-4">Objek / lokasi</dt><dd class="col-sm-8">{!! $order->object_location ? nl2br(e($order->object_location)) : '-' !!}</dd><dt class="col-sm-4">Pihak terkait</dt><dd class="col-sm-8">{!! $order->related_parties ? nl2br(e($order->related_parties)) : '-' !!}</dd><dt class="col-sm-4">Catatan internal</dt><dd class="col-sm-8">{!! $order->internal_notes ? nl2br(e($order->internal_notes)) : '-' !!}</dd></dl></section></div>
    </div>

    <section class="bg-white border rounded shadow-sm"><div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center"><div><h2 class="h5 font-weight-bold mb-1">Berkas Persyaratan</h2><span id="requirements-status-badge" class="badge {{ $order->requirements_status === 'Lengkap' ? 'badge-success' : 'badge-warning' }}" data-status="{{ $order->requirements_status }}">{{ $order->requirements_status }}</span></div><button type="button" id="toggle-requirements-status" class="btn btn-sm {{ $order->requirements_status === 'Lengkap' ? 'btn-outline-warning' : 'btn-outline-success' }}" data-order-id="{{ $order->id }}"><i class="fas {{ $order->requirements_status === 'Lengkap' ? 'fa-undo' : 'fa-check' }} mr-1" aria-hidden="true"></i>{{ $order->requirements_status === 'Lengkap' ? 'Tandai belum lengkap' : 'Tandai lengkap' }}</button></div>
        @forelse ($order->files as $file)
            @php($isPdf = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION)) === 'pdf')
            <div class="d-flex flex-wrap align-items-center justify-content-between p-3 border-bottom" data-order-file-id="{{ $file->id }}">
                <div class="mr-3 mb-2 mb-sm-0"><div class="font-weight-bold order-file-label">{{ $file->label }}</div><div class="small text-muted"><span class="order-file-original">{{ $file->original_name }}</span> · {{ number_format($file->size / 1024, 0) }} KB</div></div>
                <div class="d-flex align-items-center"><button type="button" class="btn btn-sm btn-outline-primary mr-2 js-rename-order-file" title="Ubah nama berkas" aria-label="Ubah nama berkas"><i class="fas fa-pen" aria-hidden="true"></i></button><button type="button" class="btn btn-sm btn-outline-danger mr-2 js-delete-order-file" title="Hapus berkas" aria-label="Hapus berkas"><i class="fas fa-trash" aria-hidden="true"></i></button><a class="btn btn-sm btn-outline-primary" href="{{ route('ppat.orders.files.preview', $file) }}" @if ($isPdf) data-pdf-preview data-pdf-preview-title="{{ $file->label }}" @endif><i class="fas {{ $isPdf ? 'fa-file-pdf' : 'fa-file-word' }} mr-1"></i>{{ $isPdf ? 'Lihat PDF' : 'Unduh Word' }}</a></div>
            </div>
        @empty<p class="text-muted p-4 mb-0">Belum ada berkas pendukung.</p>@endforelse
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('toggle-requirements-status').addEventListener('click', async function () {
            const button = this;
            const badge = document.getElementById('requirements-status-badge');
            const nextStatus = badge.dataset.status === 'Lengkap' ? 'Belum lengkap' : 'Lengkap';
            button.disabled = true;
            try {
                const response = await fetch(`${@json(url('/ppat/pemesanan'))}/${button.dataset.orderId}/requirements-status`, {
                    method: 'PATCH',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ requirements_status: nextStatus }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat().join(' · ') || 'Status persyaratan gagal diperbarui.');
                badge.dataset.status = result.requirements_status;
                badge.textContent = result.requirements_status;
                badge.className = `badge ${result.requirements_status === 'Lengkap' ? 'badge-success' : 'badge-warning'}`;
                button.className = `btn btn-sm ${result.requirements_status === 'Lengkap' ? 'btn-outline-warning' : 'btn-outline-success'}`;
                button.innerHTML = `<i class="fas ${result.requirements_status === 'Lengkap' ? 'fa-undo' : 'fa-check'} mr-1" aria-hidden="true"></i>${result.requirements_status === 'Lengkap' ? 'Tandai belum lengkap' : 'Tandai lengkap'}`;
                Swal.fire({ icon: 'success', title: 'Status diperbarui', text: result.message, timer: 1400, showConfirmButton: false });
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
            } finally {
                button.disabled = false;
            }
        });

        document.addEventListener('click', async event => {
            const rename = event.target.closest('.js-rename-order-file');
            const remove = event.target.closest('.js-delete-order-file');
            if (!rename && !remove) return;

            const button = rename || remove;
            const row = button.closest('[data-order-file-id]');
            const label = row.querySelector('.order-file-label');
            const url = `${@json(url('/ppat/berkas-pemesanan'))}/${row.dataset.orderFileId}`;

            if (rename) {
                const result = await Swal.fire({
                    title: 'Ubah nama berkas',
                    html: '<label for="rename-file-label">Nama/keterangan berkas</label><input id="rename-file-label" class="swal2-input" maxlength="255"><label for="rename-file-original">Nama file saat diunduh</label><input id="rename-file-original" class="swal2-input" maxlength="255">',
                    footer: 'Ekstensi file harus tetap sama (contoh: .pdf).',
                    showCancelButton: true, confirmButtonText: 'Simpan', cancelButtonText: 'Batal',
                    didOpen: popup => {
                        popup.querySelector('#rename-file-label').value = label.textContent;
                        popup.querySelector('#rename-file-original').value = row.querySelector('.order-file-original').textContent;
                    },
                    preConfirm: () => {
                        const nextLabel = Swal.getPopup().querySelector('#rename-file-label').value.trim();
                        const nextName = Swal.getPopup().querySelector('#rename-file-original').value.trim();
                        if (!nextLabel || !nextName) return Swal.showValidationMessage('Kedua nama wajib diisi.');
                        return { label: nextLabel, original_name: nextName };
                    },
                });
                if (!result.isConfirmed) return;
                button.disabled = true;
                try {
                    const response = await fetch(url, {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify(result.value),
                    });
                    const data = await response.json();
                    if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' · ') || data.message || 'Nama berkas gagal diperbarui.');
                    label.textContent = data.label;
                    row.querySelector('.order-file-original').textContent = data.original_name;
                    Swal.fire({ icon: 'success', title: 'Tersimpan', text: data.message, timer: 1500, showConfirmButton: false });
                } catch (error) {
                    Swal.fire({ icon: 'error', title: 'Gagal mengubah nama', text: error.message });
                } finally {
                    button.disabled = false;
                }
                return;
            }

            const confirmation = await Swal.fire({
                icon: 'warning', title: 'Hapus berkas?', text: `Berkas "${label.textContent}" akan dihapus permanen.`,
                showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#c0392b',
            });
            if (!confirmation.isConfirmed) return;
            button.disabled = true;
            try {
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                });
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Berkas gagal dihapus.');
                row.remove();
                Swal.fire({ icon: 'success', title: 'Terhapus', text: data.message, timer: 1500, showConfirmButton: false });
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Gagal menghapus', text: error.message });
                button.disabled = false;
            }
        });
    </script>
@endpush
