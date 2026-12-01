<div class="d-flex justify-content-center align-items-center" style="gap:.35rem">
    <a href="{{ route('ppat.work-sheets.show', $sheet->id) }}?process_type={{ $sheet->orderProcess?->process_type ?: 'Akta' }}" class="btn btn-sm btn-outline-secondary" aria-label="Lihat lembar kerja {{ $sheet->service_name_snapshot }}" title="Lihat detail">
        <i class="fas fa-eye" aria-hidden="true"></i>
    </a>
    <a href="{{ route('ppat.work-sheets.edit', $sheet->id) }}?process_type={{ $sheet->orderProcess?->process_type ?: 'Akta' }}" class="btn btn-sm btn-outline-primary" aria-label="{{ $sheet->completion_status === 'Lengkap' ? 'Edit Lembar Kerja' : 'Lengkapi Lembar Kerja' }} {{ $sheet->service_name_snapshot }}" title="{{ $sheet->completion_status === 'Lengkap' ? 'Edit Lembar Kerja' : 'Lengkapi Lembar Kerja' }}">
        <i class="fas fa-pen mr-1" aria-hidden="true"></i>
    </a>
</div>
