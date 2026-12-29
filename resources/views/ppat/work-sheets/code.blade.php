<div class="worksheet-code-cell">
    @if ($sheet->deed_date && $sheet->code)
        <img src="{{ route('ppat.work-sheets.qr', $sheet->code) }}" alt="QR {{ $sheet->code }}" width="64" height="64" loading="lazy">
        <span class="small text-nowrap">{{ $sheet->code }}</span>
    @else
        <span class="small text-muted">Belum tersedia</span>
    @endif
</div>
