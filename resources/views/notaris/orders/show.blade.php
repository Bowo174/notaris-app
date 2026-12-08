@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])

@section('title', 'Detail Pemesanan')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4"><div><h1 class="h3 mb-1 text-gray-800">{{ $order->order_code }}</h1><p class="text-gray-600 mb-0">Dibuat {{ $order->created_at->format('d/m/Y H:i') }}</p></div><div><a href="{{ route('notaris.orders.edit', $order) }}" class="btn btn-primary mr-1"><i class="fas fa-pen mr-1" aria-hidden="true"></i>Edit Pemesanan</a><a href="{{ route('notaris.orders.index') }}" class="btn btn-outline-secondary">Kembali</a></div></div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="row">
        <div class="col-lg-7">
            <section class="bg-white border rounded shadow-sm p-4 mb-4"><h2 class="h6 font-weight-bold mb-3">Pemohon</h2><dl class="row mb-0"><dt class="col-sm-4">Nama</dt><dd class="col-sm-8">{{ $order->client_name_snapshot }}</dd><dt class="col-sm-4">NIK</dt><dd class="col-sm-8">{{ $order->client_nik_snapshot ?: '-' }}</dd><dt class="col-sm-4">NPWP</dt><dd class="col-sm-8">{{ $order->client_npwp_snapshot ?: '-' }}</dd><dt class="col-sm-4">Jenis pemohon</dt><dd class="col-sm-8">{{ str_replace('_', ' ', ucfirst($order->client_type_snapshot)) }}</dd><dt class="col-sm-4">Telepon</dt><dd class="col-sm-8">{{ $order->client_phone_snapshot }}</dd><dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $order->client_email_snapshot ?: '-' }}</dd><dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $order->client_address_snapshot }}</dd><dt class="col-sm-4">Judul / pokok</dt><dd class="col-sm-8">{{ $order->title }}</dd><dt class="col-sm-4">Pihak terkait</dt><dd class="col-sm-8">{{ $order->related_parties ?: '-' }}</dd><dt class="col-sm-4">Catatan internal</dt><dd class="col-sm-8">{{ $order->internal_notes ?: '-' }}</dd></dl></section>
            <section class="bg-white border rounded shadow-sm p-4 mb-4"><h2 class="h6 font-weight-bold mb-3">Layanan dan Proses</h2><div class="table-responsive"><table class="table table-sm mb-0"><thead class="thead-light"><tr><th>Layanan</th><th>Proses / keterangan</th></tr></thead><tbody>@foreach ($order->processes as $process)<tr><td>{{ $process->service?->name ?: $process->name_snapshot }}</td><td>{{ $process->action_snapshot ?: '-' }}</td></tr>@endforeach</tbody></table></div></section>
        </div>
        <div class="col-lg-5">
            <section class="bg-white border rounded shadow-sm p-4 mb-4"><h2 class="h6 font-weight-bold mb-3">Status</h2><form method="POST" action="{{ route('notaris.orders.status.update', $order) }}">@csrf @method('PATCH')<div class="input-group"><select name="status" class="custom-select">@foreach ($statuses as $status)<option value="{{ $status }}" @selected($order->status === $status)>{{ $status }}</option>@endforeach</select><div class="input-group-append"><button class="btn btn-primary" type="submit">Simpan</button></div></div></form></section>
            <section class="bg-white border rounded shadow-sm p-4 mb-4">
                <h2 class="h6 font-weight-bold mb-3">Berkas Pendukung ({{ $order->files->count() }})</h2>
                @forelse ($order->files as $file)
                    <div class="border-bottom py-3">
                        <form method="POST" action="{{ route('notaris.orders.files.update', $file) }}" class="mb-2">
                            @csrf @method('PATCH')
                            <div class="form-group mb-2"><label for="file-label-{{ $file->id }}" class="small mb-1">Nama / jenis berkas</label><input id="file-label-{{ $file->id }}" name="label" class="form-control form-control-sm" value="{{ $file->label }}" required maxlength="255"></div>
                            <div class="form-group mb-2"><label for="file-name-{{ $file->id }}" class="small mb-1">Nama file</label><input id="file-name-{{ $file->id }}" name="original_name" class="form-control form-control-sm" value="{{ $file->original_name }}" required maxlength="255"><small class="form-text text-muted">Ekstensi harus tetap {{ pathinfo($file->original_name, PATHINFO_EXTENSION) }}.</small></div>
                            <div class="d-flex justify-content-between align-items-center"><small class="text-muted">{{ number_format($file->size / 1024, 0) }} KB</small><div><a class="btn btn-sm btn-outline-secondary" href="{{ route('notaris.orders.files.preview', $file) }}" target="_blank" rel="noopener">Buka</a><button class="btn btn-sm btn-outline-primary" type="submit" title="Simpan nama berkas" aria-label="Simpan nama berkas"><i class="fas fa-save" aria-hidden="true"></i></button></div></div>
                        </form>
                        <form method="POST" action="{{ route('notaris.orders.files.destroy', $file) }}" class="js-delete-notaris-file" data-file-label="{{ $file->label }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-trash mr-1" aria-hidden="true"></i>Hapus berkas</button></form>
                    </div>
                @empty<p class="text-muted mb-3">Belum ada berkas.</p>@endforelse
                <form method="POST" action="{{ route('notaris.orders.update', $order) }}" enctype="multipart/form-data" class="pt-3">
                    @csrf @method('PATCH')
                    <input type="hidden" name="client[name]" value="{{ $order->client_name_snapshot }}"><input type="hidden" name="client[nik]" value="{{ $order->client_nik_snapshot }}"><input type="hidden" name="client[npwp]" value="{{ $order->client_npwp_snapshot }}"><input type="hidden" name="client[client_type]" value="{{ $order->client_type_snapshot }}"><input type="hidden" name="client[phone]" value="{{ $order->client_phone_snapshot }}"><input type="hidden" name="client[email]" value="{{ $order->client_email_snapshot }}"><input type="hidden" name="client[address]" value="{{ $order->client_address_snapshot }}"><input type="hidden" name="title" value="{{ $order->title }}"><input type="hidden" name="related_parties" value="{{ $order->related_parties }}"><input type="hidden" name="internal_notes" value="{{ $order->internal_notes }}">
                    @foreach ($order->processes as $index => $process)<input type="hidden" name="processes[{{ $index }}][id]" value="{{ $process->id }}"><input type="hidden" name="processes[{{ $index }}][service_id]" value="{{ $process->service_id }}"><input type="hidden" name="processes[{{ $index }}][action]" value="{{ $process->action_snapshot }}">@endforeach
                    <div class="form-group mb-2"><label for="new-order-file-label">Tambah berkas</label><input id="new-order-file-label" name="files[0][label]" class="form-control form-control-sm mb-2" placeholder="Nama / jenis berkas" required maxlength="255"><input name="files[0][file]" type="file" class="form-control-file" accept=".pdf,.doc,.docx" required></div>
                    <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-upload mr-1" aria-hidden="true"></i>Unggah Berkas</button>
                </form>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.querySelectorAll('.js-delete-notaris-file').forEach(form => {
            form.addEventListener('submit', async event => {
                if (form.dataset.confirmed === 'true') return;
                event.preventDefault();
                const result = await Swal.fire({
                    icon: 'warning',
                    title: 'Hapus berkas?',
                    text: `Berkas "${form.dataset.fileLabel}" akan dihapus permanen.`,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#c0392b',
                });
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    form.requestSubmit();
                }
            });
        });
    </script>
@endpush
