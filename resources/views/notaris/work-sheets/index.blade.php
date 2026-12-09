@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])
@section('title', 'Buku Akta')
@section('content')
<div class="mb-4"><h1 class="h3 text-gray-800 mb-1">Lembar Kerja Notaris</h1><p class="text-gray-600 mb-0">Lengkapi nomor dan data akta beserta para penghadap.</p></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="table-responsive bg-white border rounded shadow-sm p-3"><table class="table table-bordered"><thead><tr><th>No.</th><th>Pemesanan</th><th>Pemohon</th><th>Proses</th><th>Tanggal Akta</th><th>No. Bulanan</th><th>Sifat Akta</th><th>Penghadap</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($processes as $i=>$process)@php($deed=$process->notarisDeed)<tr><td>{{ $processes->firstItem()+$i }}</td><td>{{ $process->order->order_code }}</td><td>{{ $process->order->client_name_snapshot }}</td><td>{{ $process->service?->name ?: $process->name_snapshot }}{{ $process->action_snapshot ? ' · '.$process->action_snapshot : '' }}</td><td>{{ $deed?->deed_date?->format('d/m/Y') ?? '-' }}</td><td>{{ $deed?->monthly_number ?? '-' }}</td><td>{{ $deed?->deed_nature ?? '-' }}</td><td>{{ $deed?->appearers->pluck('name')->implode(', ') ?: '-' }}</td><td><span class="badge badge-{{ $deed?->isComplete() ? 'success' : 'warning' }}">{{ $deed?->isComplete() ? 'Lengkap' : 'Belum lengkap' }}</span></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('notaris.work-sheets.edit',$process) }}" title="Lengkapi"><i class="fas fa-pen"></i></a>@if($deed)<form method="POST" action="{{ route('notaris.work-sheets.destroy',$deed) }}" class="d-inline js-delete-notaris-deed" data-deed-number="{{ $deed->monthly_number }}"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus dari Buku Akta" aria-label="Hapus dari Buku Akta"><i class="fas fa-trash"></i></button></form>@endif</td></tr>@empty<tr><td colspan="10" class="text-center">Belum ada proses akta dari pemesanan Notaris.</td></tr>@endforelse
</tbody></table>{{ $processes->links() }}</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.querySelectorAll('.js-delete-notaris-deed').forEach(form => form.addEventListener('submit', async event => {
    if (form.dataset.confirmed === 'true') return;
    event.preventDefault();
    const result = await Swal.fire({
        icon: 'warning',
        title: 'Hapus data Buku Akta?',
        text: `Nomor bulanan ${form.dataset.deedNumber} beserta data penghadapnya akan dihapus. Data pemesanan dan invoice tetap tersimpan.`,
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#c0392b',
    });
    if (result.isConfirmed) {
        form.dataset.confirmed = 'true';
        form.requestSubmit();
    }
}));
</script>
@endpush
