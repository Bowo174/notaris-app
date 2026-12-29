<div class="d-flex justify-content-center align-items-center" style="gap:.35rem">
    <a href="{{ route('ppat.work-sheets.show', $sheet->id) }}?process_type={{ $sheet->orderProcess?->process_type ?: 'Akta' }}" class="btn btn-sm btn-outline-secondary" aria-label="Lihat lembar kerja {{ $sheet->service_name_snapshot }}" title="Lihat detail">
        <i class="fas fa-eye" aria-hidden="true"></i>
    </a>
    <a href="{{ route('ppat.work-sheets.edit', $sheet->id) }}?process_type={{ $sheet->orderProcess?->process_type ?: 'Akta' }}" class="btn btn-sm btn-outline-primary" aria-label="{{ $sheet->completion_status === 'Lengkap' ? 'Edit Lembar Kerja' : 'Lengkapi Lembar Kerja' }} {{ $sheet->service_name_snapshot }}" title="{{ $sheet->completion_status === 'Lengkap' ? 'Edit Lembar Kerja' : 'Lengkapi Lembar Kerja' }}">
        <i class="fas fa-pen mr-1" aria-hidden="true"></i>
    </a>
    <form method="POST" action="{{ route('ppat.work-sheets.destroy', $sheet) }}" class="d-inline js-delete-ppat-work-sheet" data-work-sheet-name="{{ $sheet->service_name_snapshot ?: 'lembar kerja' }}" data-work-sheet-order="{{ $sheet->order?->order_code }}">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus lembar kerja" aria-label="Hapus lembar kerja {{ $sheet->service_name_snapshot }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
    </form>
</div>
