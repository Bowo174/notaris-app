@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Layanan')

@push('styles')
    <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
    <style>
        #services-table { width: 100% !important; }
        #service-modal .modal-dialog { max-width: 560px; }
        .dataTables_wrapper .dataTables_processing { z-index: 2; }
    </style>
@endpush

@section('content')
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800">Layanan</h1>
            <p class="mb-0 text-gray-600">Kelola daftar layanan dan harga dasar.</p>
        </div>
        <button type="button" class="btn btn-primary mt-3 mt-sm-0" id="add-service">
            <i class="fas fa-plus fa-sm mr-1" aria-hidden="true"></i> Tambah Layanan
        </button>
    </div>

    <ul class="nav nav-tabs mb-3" role="tablist" aria-label="Pilih layanan berdasarkan role">
        <li class="nav-item"><a class="nav-link {{ $serviceType === 'PPAT' ? 'active' : '' }}" href="{{ route('admin.services.index', ['service_type' => 'PPAT']) }}" @if ($serviceType === 'PPAT') aria-current="page" @endif>PPAT</a></li>
        <li class="nav-item"><a class="nav-link {{ $serviceType === 'Notaris' ? 'active' : '' }}" href="{{ route('admin.services.index', ['service_type' => 'Notaris']) }}" @if ($serviceType === 'Notaris') aria-current="page" @endif>Notaris</a></li>
    </ul>

    <section class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0" id="services-table">
                    <thead class="thead-light">
                        <tr>
                            <th>Kode</th>
                            <th>Jenis Layanan</th>
                            <th>Nama Layanan</th>
                            <th>Harga Dasar (Rp)</th>
                            <th>Estimasi</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </section>

    <div class="modal fade" id="service-modal" tabindex="-1" role="dialog" aria-labelledby="service-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="service-form">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="service-modal-title">Tambah Layanan</h2>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="service-code">Kode</label>
                            <input class="form-control" id="service-code" name="code" maxlength="50" readonly aria-describedby="service-code-help">
                            <small id="service-code-help" class="form-text text-muted">Kode dibuat otomatis berdasarkan jenis layanan.</small>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="form-group">
                            <label for="service-type">Jenis Layanan</label>
                            <select class="form-control" id="service-type" name="service_type" required>
                                <option value="">Pilih jenis layanan</option>
                                <option value="Notaris">Notaris</option>
                                <option value="PPAT">PPAT</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="form-group">
                            <label for="service-name">Nama Layanan</label>
                            <input class="form-control" id="service-name" name="name" maxlength="255" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="form-group">
                            <label for="service-price">Harga Dasar (Rp)</label>
                            <input class="form-control" id="service-price" name="base_price" type="number" min="0" step="1" inputmode="numeric">
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="form-row mb-0">
                            <div class="form-group col-7 mb-0">
                                <label for="service-duration">Estimasi</label>
                                <input class="form-control" id="service-duration" name="estimated_duration" type="number" min="1" step="1" inputmode="numeric">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="form-group col-5 mb-0">
                                <label for="service-estimate-unit">Satuan</label>
                                <select class="form-control" id="service-estimate-unit" name="estimate_unit">
                                    <option value="">Pilih</option>
                                    <option value="hari">Hari</option>
                                    <option value="bulan">Bulan</option>
                                    <option value="tahun">Tahun</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="save-service">
                            <i class="fas fa-save mr-1" aria-hidden="true"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(function () {
            const endpoint = @json(route('admin.services.index', ['service_type' => $serviceType]));
            const nextCodeEndpoint = @json(route('admin.services.next-code'));
            const activeServiceType = @json($serviceType);
            const csrf = $('meta[name="csrf-token"]').attr('content');
            let editingId = null;
            let originalType = null;
            let originalCode = null;
            let codeRequest = 0;

            $.ajaxSetup({
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            });

            const table = $('#services-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: endpoint,
                order: [[2, 'asc']],
                columns: [
                    { data: 'code', name: 'code' },
                    { data: 'service_type', name: 'service_type' },
                    { data: 'name', name: 'name' },
                    {
                        data: 'base_price', name: 'base_price', className: 'text-right',
                        render: function (value, type) {
                            if (value === null || value === '') return type === 'display' ? '-' : '';
                            if (type !== 'display') return value;
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                        }
                    },
                    {
                        data: 'estimated_duration', name: 'estimated_duration', className: 'text-center',
                        render: function (value, type, row) {
                            if (value === null || value === '') return '-';
                            return `${value} ${row.estimate_unit || ''}`.trim();
                        }
                    },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ],
                pageLength: 10,
                lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: {
                    emptyTable: 'Belum ada data layanan',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ layanan',
                    infoEmpty: 'Tidak ada layanan untuk ditampilkan',
                    infoFiltered: '(disaring dari _MAX_ layanan)',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    loadingRecords: 'Memuat data...',
                    processing: 'Memproses...',
                    search: 'Cari:',
                    zeroRecords: 'Layanan tidak ditemukan',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });

            function resetForm() {
                editingId = null;
                originalType = null;
                originalCode = null;
                codeRequest++;
                $('#service-form')[0].reset();
                $('#service-form .is-invalid').removeClass('is-invalid');
                $('#save-service').prop('disabled', false);
                $('#service-modal-title').text('Tambah Layanan');
                $('#save-service').html('<i class="fas fa-save mr-1" aria-hidden="true"></i> Simpan');
            }

            function refreshCodePreview() {
                const serviceType = $('#service-type').val();
                const requestId = ++codeRequest;
                if (!serviceType) {
                    $('#service-code').val('');
                    $('#save-service').prop('disabled', false);
                    return;
                }
                if (editingId !== null && serviceType === originalType) {
                    $('#service-code').val(originalCode);
                    $('#save-service').prop('disabled', false);
                    return;
                }
                $('#service-code').val('').removeClass('is-invalid');
                $('#save-service').prop('disabled', true);
                $.get(nextCodeEndpoint, { service_type: serviceType }).done(function (response) {
                    if (requestId === codeRequest) $('#service-code').val(response.code);
                }).fail(function () {
                    if (requestId === codeRequest) {
                        $('#service-code').addClass('is-invalid').siblings('.invalid-feedback').text('Kode otomatis gagal dibuat. Coba pilih ulang jenis layanan.');
                    }
                }).always(function () {
                    if (requestId === codeRequest) $('#save-service').prop('disabled', false);
                });
            }

            $('#service-type').on('change', refreshCodePreview);
            $('#service-duration').on('input change', function () {
                $('#service-estimate-unit').prop('required', Boolean(this.value));
            });

            $('#add-service').on('click', function () {
                resetForm();
                $('#service-type').val(activeServiceType);
                refreshCodePreview();
                $('#service-modal').modal('show');
            });

            $('#service-modal').on('hidden.bs.modal', resetForm);

            $('#services-table').on('click', '.js-edit-service', function () {
                const id = $(this).data('id');
                const row = table.row($(this).closest('tr')).data();
                editingId = id;
                originalType = row.service_type;
                originalCode = row.code;
                $('#service-code').val(row.code);
                $('#service-type').val(row.service_type);
                $('#service-name').val(row.name);
                $('#service-price').val(row.base_price);
                $('#service-duration').val(row.estimated_duration);
                $('#service-estimate-unit').val(row.estimate_unit || '');
                $('#service-estimate-unit').prop('required', Boolean(row.estimated_duration));
                $('#service-modal-title').text('Ubah Layanan');
                $('#save-service').html('<i class="fas fa-save mr-1" aria-hidden="true"></i> Perbarui');
                $('#service-modal').modal('show');
            });

            $('#service-form').on('submit', function (event) {
                event.preventDefault();
                const isEditing = editingId !== null;
                const url = isEditing ? endpoint + '/' + editingId : endpoint;
                const method = isEditing ? 'PUT' : 'POST';
                const button = $('#save-service').prop('disabled', true);

                $('#service-form .is-invalid').removeClass('is-invalid');
                $.ajax({ url: url, method: method, data: $(this).serialize() })
                    .done(function (response) {
                        $('#service-modal').modal('hide');
                        table.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message, timer: 1800, showConfirmButton: false });
                    })
                    .fail(function (xhr) {
                        if (xhr.status === 422 && xhr.responseJSON.errors) {
                            Object.entries(xhr.responseJSON.errors).forEach(function ([field, messages]) {
                                const input = $('[name="' + field + '"]');
                                input.addClass('is-invalid').siblings('.invalid-feedback').text(messages[0]);
                            });
                            return;
                        }
                        Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Layanan gagal disimpan.' });
                    })
                    .always(function () { button.prop('disabled', false); });
            });

            $('#services-table').on('click', '.js-delete-service', function () {
                const id = $(this).data('id');
                const name = $(this).data('name');

                Swal.fire({
                    icon: 'warning',
                    title: 'Hapus layanan?',
                    text: 'Layanan "' + name + '" akan dihapus.',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#c0392b'
                }).then(function (result) {
                    if (!result.isConfirmed) return;

                    $.ajax({ url: endpoint + '/' + id, method: 'DELETE' })
                        .done(function (response) {
                            table.ajax.reload(null, false);
                            Swal.fire({ icon: 'success', title: 'Terhapus', text: response.message, timer: 1600, showConfirmButton: false });
                        })
                        .fail(function (xhr) {
                            Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Layanan gagal dihapus.' });
                        });
                });
            });
        });
    </script>
@endpush
