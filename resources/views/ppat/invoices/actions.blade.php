<div class="d-flex justify-content-center" style="gap:.35rem">
    <button type="button" class="btn btn-sm btn-outline-success js-download-invoice" data-id="{{ $invoice->id }}" title="Unduh rincian biaya Word" aria-label="Unduh invoice {{ $invoice->invoice_number }}"><i class="fas fa-file-word" aria-hidden="true"></i></button>
    @if ($invoice->payments->sum('amount') < $invoice->total_amount)
        <button type="button" class="btn btn-sm btn-outline-info js-payment-invoice" data-id="{{ $invoice->id }}" title="Catat pembayaran" aria-label="Catat pembayaran {{ $invoice->invoice_number }}"><i class="fas fa-money-bill-wave" aria-hidden="true"></i></button>
    @endif
    <button type="button" class="btn btn-sm btn-outline-primary js-edit-invoice" data-id="{{ $invoice->id }}" title="Edit invoice" aria-label="Edit invoice {{ $invoice->invoice_number }}"><i class="fas fa-pen" aria-hidden="true"></i></button>
    <button type="button" class="btn btn-sm btn-outline-danger js-delete-invoice" data-id="{{ $invoice->id }}" title="Hapus invoice" aria-label="Hapus invoice {{ $invoice->invoice_number }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
</div>
