<div class="btn-group" role="group" aria-label="Aksi akun">
    <button type="button" class="btn btn-sm btn-outline-primary js-user-edit" data-user-id="{{ $user->id }}" title="Ubah akun dan role" aria-label="Ubah akun {{ $user->name }}"><i class="fas fa-pen" aria-hidden="true"></i></button>
    @if (! $user->is(auth()->user()))
        <button type="button" class="btn btn-sm btn-outline-danger js-user-delete" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}" title="Hapus akun" aria-label="Hapus akun {{ $user->name }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
    @endif
</div>
