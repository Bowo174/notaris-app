@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Akun & Role')

@push('styles')
    <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
    <style>
        #admin-users-table { width: 100% !important; min-width: 760px; }
        #admin-users-table th, #admin-users-table td { vertical-align: middle; }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">Akun &amp; Role</h1><p class="mb-0 text-gray-600">Kelola akun Admin, Staff, Notaris, dan PPAT beserta hak aksesnya.</p></div>
        <button type="button" class="btn btn-primary mt-2 mt-sm-0" id="create-user-button"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Akun</button>
    </div>

    <section class="bg-white border rounded shadow-sm p-3">
        <div class="form-row align-items-center mb-3">
            <div class="col-auto"><label for="role-filter" class="mb-0">Tampilkan role</label></div>
            <div class="col-sm-4 col-md-3 mt-2 mt-sm-0">
                <select id="role-filter" class="form-control">
                    <option value="">Semua akun</option>
                    @foreach ($roles as $availableRole)
                        <option value="{{ $availableRole }}" @selected($selectedRole === $availableRole)>{{ $availableRole }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="table-responsive">
            <table id="admin-users-table" class="table table-hover table-bordered mb-0">
                <thead class="thead-light"><tr><th>No.</th><th>Nama</th><th>Email</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </section>

    <div class="modal fade" id="user-modal" tabindex="-1" role="dialog" aria-labelledby="user-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header"><h2 class="modal-title h5" id="user-modal-title">Tambah Akun</h2><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <form id="user-form">
                    @csrf
                    <input type="hidden" id="user-id" value="">
                    <div class="modal-body">
                        <div class="form-group"><label for="user-name">Nama</label><input id="user-name" name="name" class="form-control" maxlength="255" required></div>
                        <div class="form-group"><label for="user-email">Email</label><input id="user-email" name="email" type="email" class="form-control" maxlength="255" required></div>
                        <div class="form-group"><label for="user-role">Role</label><select id="user-role" name="role" class="form-control" required>@foreach ($roles as $availableRole)<option value="{{ $availableRole }}">{{ $availableRole }}</option>@endforeach</select><small class="form-text text-muted">Satu akun memakai satu role agar diarahkan ke dashboard yang sesuai.</small></div>
                        <fieldset class="form-group d-none" id="staff-workspace-access"><legend class="h6">Izin kerja Staff</legend><small class="form-text text-muted mb-2">Pilih data layanan yang boleh diproses Staff ini.</small><div class="custom-control custom-checkbox"><input class="custom-control-input" type="checkbox" id="access-ppat" name="workspace_access[]" value="PPAT"><label class="custom-control-label" for="access-ppat">Lembar Kerja PPAT</label></div><div class="custom-control custom-checkbox"><input class="custom-control-input" type="checkbox" id="access-notaris" name="workspace_access[]" value="Notaris"><label class="custom-control-label" for="access-notaris">Buku Akta Notaris</label></div></fieldset>
                        <div class="form-group mb-0"><label for="user-password">Password <span id="password-optional" class="text-muted"></span></label><input id="user-password" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password"><small id="password-help" class="form-text text-muted">Minimal 8 karakter.</small></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="save-user-button"><i class="fas fa-save mr-1" aria-hidden="true"></i>Simpan</button></div>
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
            const table = $('#admin-users-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: @json(route('admin.users.index')),
                    data: function (data) { data.role = $('#role-filter').val(); }
                },
                order: [[1, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'name', name: 'name' },
                    { data: 'email', name: 'email' },
                    { data: 'role_display', name: 'roles.name', orderable: false, searchable: false },
                    { data: 'created_display', name: 'created_at' },
                    { data: 'actions', orderable: false, searchable: false }
                ],
                pageLength: 10,
                lengthMenu: [[10, 25, 50], [10, 25, 50]],
                language: {
                    emptyTable: 'Belum ada akun', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ akun',
                    infoEmpty: 'Tidak ada akun untuk ditampilkan', infoFiltered: '(disaring dari _MAX_ akun)',
                    lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...',
                    search: 'Cari:', zeroRecords: 'Akun tidak ditemukan',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });

            $('#role-filter').on('change', function () { table.ajax.reload(); });
            function toggleWorkspaceAccess() {
                const isStaff = $('#user-role').val() === 'Staff';
                $('#staff-workspace-access').toggleClass('d-none', !isStaff);
                $('#access-ppat, #access-notaris').prop('required', false);
            }
            $('#user-role').on('change', toggleWorkspaceAccess);

            function openCreate() {
                $('#user-form')[0].reset();
                $('#user-id').val('');
                $('#user-modal-title').text('Tambah Akun');
                $('#user-password').prop('required', true).val('');
                $('#access-ppat, #access-notaris').prop('checked', false);
                toggleWorkspaceAccess();
                $('#password-optional').text('');
                $('#password-help').text('Minimal 8 karakter.');
                $('#user-modal').modal('show');
            }

            $('#create-user-button').on('click', openCreate);
            $('#admin-users-table').on('click', '.js-user-edit', function () {
                const id = $(this).data('user-id');
                $.get(@json(url('/admin/akun')) + '/' + id).done(function (user) {
                    $('#user-form')[0].reset();
                    $('#user-id').val(user.id);
                    $('#user-name').val(user.name);
                    $('#user-email').val(user.email);
                    $('#user-role').val(user.role || 'Staff');
                    $('#access-ppat').prop('checked', (user.workspace_access || []).includes('PPAT'));
                    $('#access-notaris').prop('checked', (user.workspace_access || []).includes('Notaris'));
                    toggleWorkspaceAccess();
                    $('#user-modal-title').text('Edit Akun');
                    $('#user-password').prop('required', false).val('');
                    $('#password-optional').text('(kosongkan jika tidak diganti)');
                    $('#password-help').text('Isi password baru jika ingin menggantinya. Minimal 8 karakter.');
                    $('#user-modal').modal('show');
                }).fail(function (xhr) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Data akun gagal dimuat.' });
                });
            });

            $('#user-form').on('submit', function (event) {
                event.preventDefault();
                const id = $('#user-id').val();
                const url = id ? @json(url('/admin/akun')) + '/' + id : @json(route('admin.users.store'));
                $('#save-user-button').prop('disabled', true);
                $.ajax({
                    url: url,
                    method: id ? 'PUT' : 'POST',
                    data: $(this).serialize(),
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
                }).done(function (response) {
                    $('#user-modal').modal('hide');
                    table.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message, timer: 1700, showConfirmButton: false });
                }).fail(function (xhr) {
                    const message = xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat()[0] : (xhr.responseJSON?.message || 'Akun gagal disimpan.');
                    Swal.fire({ icon: 'error', title: 'Periksa kembali data', text: message });
                }).always(function () { $('#save-user-button').prop('disabled', false); });
            });

            $('#admin-users-table').on('click', '.js-user-delete', function () {
                const id = $(this).data('user-id');
                const name = $(this).data('user-name');
                Swal.fire({
                    icon: 'warning', title: 'Hapus akun?', text: 'Akun ' + name + ' akan dihapus.',
                    showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal',
                    confirmButtonColor: '#c0392b'
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: @json(url('/admin/akun')) + '/' + id,
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
                    }).done(function (response) {
                        table.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Terhapus', text: response.message, timer: 1500, showConfirmButton: false });
                    }).fail(function (xhr) {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat()[0] : (xhr.responseJSON?.message || 'Akun gagal dihapus.') });
                    });
                });
            });
        });
    </script>
@endpush
