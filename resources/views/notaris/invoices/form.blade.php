@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])

@section('title', $invoice ? 'Edit Invoice' : 'Buat Invoice')

@section('content')
    <div class="mb-4">
        <h1 class="h3 text-gray-800">{{ $invoice ? 'Edit Invoice '.$invoice->invoice_number : 'Buat Invoice' }}</h1>
        <p class="text-gray-600">Pilih pemesanan, lalu masukkan rincian biaya dan pembayaran secara manual.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @php($invoicePaid = $invoice && $invoice->payments->sum('amount') >= $invoice->total_amount)

    <form id="notaris-invoice-form" method="POST" action="{{ $invoice ? route('notaris.invoices.update', $invoice) : route('notaris.invoices.store') }}" class="bg-white border rounded shadow-sm p-4">
        @csrf
        @if ($invoice) @method('PATCH') @endif
        <div class="form-row">
            <div class="form-group col-md-8">
                <label>Pemesanan</label>
                <select class="form-control" name="order_id" required @disabled($invoice)>
                    @foreach ($orders as $order)
                        <option value="{{ $order->id }}" @selected(old('order_id', $invoice?->order_id) == $order->id)>{{ $order->order_code }} - {{ $order->client_name_snapshot }} - {{ $order->processes->map(fn ($process) => trim(($process->service?->name ?: $process->name_snapshot).($process->action_snapshot ? ' · '.$process->action_snapshot : '')))->unique()->implode(', ') }}</option>
                    @endforeach
                </select>
                @if ($invoice)<input type="hidden" name="order_id" value="{{ $invoice->order_id }}">@endif
            </div>
            <div class="form-group col-md-4">
                <label>Tanggal Invoice</label>
                <input type="date" class="form-control" name="invoice_date" value="{{ old('invoice_date', $invoice?->invoice_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
            <h2 class="h6 font-weight-bold mb-0">Rincian Biaya</h2>
            @if (! $invoicePaid)<button class="btn btn-sm btn-outline-primary" type="button" id="add-invoice-line"><i class="fas fa-plus"></i> Tambah Baris</button>@endif
        </div>
        <div id="invoice-lines">
            @foreach (old('items', $invoice?->items->map(fn ($item) => ['description' => $item->description, 'amount' => $item->amount])->all() ?? [['description' => '', 'amount' => 0]]) as $i => $item)
                <div class="form-row invoice-line">
                    <div class="form-group col-md-8">
                        <label>Perihal</label>
                        <input class="form-control" name="items[{{ $i }}][description]" value="{{ $item['description'] }}" required maxlength="255">
                    </div>
                    <div class="form-group col-md-3">
                        <label>Jumlah (Rp)</label>
                        @if ($invoicePaid)
                            <div class="form-control-plaintext font-weight-bold">Rp {{ number_format((int) $item['amount'], 0, ',', '.') }}</div>
                            <input type="hidden" name="items[{{ $i }}][amount]" value="{{ (int) $item['amount'] }}">
                        @else
                            <input class="form-control rupiah-input" type="text" inputmode="numeric" autocomplete="off" maxlength="15" name="items[{{ $i }}][amount]" value="{{ number_format((int) $item['amount'], 0, ',', '.') }}" placeholder="0" required>
                        @endif
                    </div>
                    <div class="form-group col-md-1 d-flex align-items-end">
                        @if (! $invoicePaid)<button class="btn btn-outline-danger remove-invoice-line" type="button" aria-label="Hapus baris"><i class="fas fa-trash"></i></button>@endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="form-group"><label>Catatan</label><textarea class="form-control" rows="2" name="notes">{{ old('notes', $invoice?->notes) }}</textarea></div>

        @if ($invoice)
            <div class="border-top pt-3 mt-4">
                <h2 class="h6 font-weight-bold">Riwayat Pembayaran</h2>
                @forelse ($invoice->payments as $payment)
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <span>{{ $payment->payment_date->format('d/m/Y') }}{{ $payment->note ? ' · '.$payment->note : '' }}</span>
                        <strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong>
                    </div>
                @empty
                    <p class="text-muted">Belum ada pembayaran.</p>
                @endforelse
                @php($paid = $invoice->payments->sum('amount'))
                <p class="text-right mt-2">Sisa: <strong>{{ $paid >= $invoice->total_amount ? 'Lunas' : 'Rp '.number_format($invoice->total_amount - $paid, 0, ',', '.') }}</strong></p>
                @if ($paid < $invoice->total_amount)
                    <h3 class="h6 mt-4">Catat Pembayaran</h3>
                    <div class="form-row">
                        <div class="form-group col-md-3"><label>Tanggal</label><input class="form-control" type="date" id="pay-date" value="{{ now()->format('Y-m-d') }}"></div>
                        <div class="form-group col-md-3"><label>Jumlah (Rp)</label><input class="form-control rupiah-input" type="text" inputmode="numeric" autocomplete="off" maxlength="15" id="pay-amount" placeholder="0"></div>
                        <div class="form-group col-md-4"><label>Catatan</label><input class="form-control" id="pay-note" maxlength="255"></div>
                        <div class="form-group col-md-2 d-flex align-items-end"><button type="button" class="btn btn-outline-success" id="save-payment">Catat</button></div>
                    </div>
                @endif
                @if ($invoicePaid)<div class="alert alert-success py-2 mb-0">Invoice sudah lunas. Jumlah biaya dikunci dan tidak dapat diubah.</div>@endif
            </div>
        @endif

        <div class="d-flex justify-content-end mt-4">
            <a class="btn btn-light mr-2" href="{{ route('notaris.invoices.index') }}">Kembali</a>
            <button class="btn btn-primary" type="submit">Simpan Invoice</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('notaris-invoice-form');
            const container = document.getElementById('invoice-lines');
            const digits = value => String(value ?? '').replace(/\D/g, '');
            const formatRupiah = input => {
                const value = digits(input.value);
                input.value = value ? new Intl.NumberFormat('id-ID').format(Number(value)) : '';
            };
            let nextIndex = container.querySelectorAll('.invoice-line').length;

            form.querySelectorAll('.rupiah-input').forEach(formatRupiah);
            form.addEventListener('input', event => {
                if (event.target.matches('.rupiah-input')) formatRupiah(event.target);
            });
            form.addEventListener('submit', () => {
                form.querySelectorAll('#invoice-lines .rupiah-input').forEach(input => input.value = digits(input.value));
            });

            document.getElementById('add-invoice-line')?.addEventListener('click', () => {
                const row = document.createElement('div');
                row.className = 'form-row invoice-line';
                row.innerHTML = `<div class="form-group col-md-8"><label>Perihal</label><input class="form-control" name="items[${nextIndex}][description]" required maxlength="255"></div><div class="form-group col-md-3"><label>Jumlah (Rp)</label><input class="form-control rupiah-input" type="text" inputmode="numeric" autocomplete="off" maxlength="15" name="items[${nextIndex}][amount]" placeholder="0" required></div><div class="form-group col-md-1 d-flex align-items-end"><button class="btn btn-outline-danger remove-invoice-line" type="button" aria-label="Hapus baris"><i class="fas fa-trash"></i></button></div>`;
                container.append(row);
                nextIndex++;
            });
            container.addEventListener('click', event => {
                if (event.target.closest('.remove-invoice-line') && container.querySelectorAll('.invoice-line').length > 1) event.target.closest('.invoice-line').remove();
            });

            @if ($invoice)
                document.getElementById('save-payment')?.addEventListener('click', async () => {
                    const amount = digits(document.getElementById('pay-amount').value);
                    if (!amount || Number(amount) < 1) { alert('Masukkan jumlah pembayaran lebih dari Rp 0.'); return; }
                    const response = await fetch(@json(route('notaris.invoices.payments.store', $invoice)), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                        body: JSON.stringify({ payment_date: document.getElementById('pay-date').value, amount, note: document.getElementById('pay-note').value })
                    });
                    const result = await response.json();
                    if (!response.ok) { alert(result.message || Object.values(result.errors || {}).flat().join('\n')); return; }
                    location.reload();
                });
            @endif
        })();
    </script>
@endpush
