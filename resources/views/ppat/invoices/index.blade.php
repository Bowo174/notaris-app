@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Invoice PPAT')

@push('styles')
    <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">Invoice</h1><p class="text-muted mb-0">Satu invoice untuk setiap jenis akta pada Lembar Kerja.</p></div>
        <button type="button" class="btn btn-primary mt-3 mt-md-0" id="add-invoice"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Buat Invoice</button>
    </div>
    <div class="table-responsive bg-white border rounded shadow-sm p-3">
        <table id="invoices-table" class="table table-hover table-bordered mb-0" style="width:100%">
            <thead class="thead-light"><tr><th>No.</th><th>Invoice</th><th>Kode Pemesanan</th><th>Pemohon</th><th>Jenis Akta</th><th>Tanggal</th><th>Total</th><th>Dibayar</th><th>Sisa</th><th>Aksi</th></tr></thead>
        </table>
    </div>

    <div class="modal fade" id="invoice-modal" tabindex="-1" role="dialog" aria-labelledby="invoice-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <form class="modal-content" id="invoice-form" method="post">
                @csrf<input type="hidden" name="_method" id="invoice-method" value="POST">
                <div class="modal-header"><h2 class="modal-title h5" id="invoice-modal-title">Buat Invoice</h2><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="invoice-errors" role="alert"></div>
                    <h3 class="h6 font-weight-bold border-bottom pb-2">Data Invoice</h3>
                    <div class="form-row">
                        <div class="form-group col-md-8"><label for="invoice-sheet">Jenis Akta / Pemesanan</label><select id="invoice-sheet" name="work_sheet_id" class="form-control" required><option value="">Pilih Lembar Kerja</option>@foreach($workSheets as $sheet)<option value="{{ $sheet->id }}" data-invoiced="{{ $sheet->invoice ? 1 : 0 }}" data-parties="{{ base64_encode(json_encode($sheet->invoice_parties)) }}" @disabled($sheet->invoice)>{{ $sheet->order?->order_code }} · {{ $sheet->order?->client_name_snapshot }} · {{ $sheet->service_name_snapshot }}</option>@endforeach</select><small class="text-muted">Setiap baris Lembar Kerja hanya dapat memiliki satu invoice.</small></div>
                        <div class="form-group col-md-4"><label for="invoice-date">Tanggal Invoice</label><input id="invoice-date" type="date" name="invoice_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
                        <div class="form-group col-md-6"><label for="seller-name">Nama Penjual</label><select id="seller-name" name="seller_name" class="form-control" required disabled><option value="">Pilih pihak dari Lembar Kerja</option></select></div>
                        <div class="form-group col-md-6"><label for="buyer-name">Nama Pembeli</label><select id="buyer-name" name="buyer_name" class="form-control" required disabled><option value="">Pilih pihak dari Lembar Kerja</option></select></div>
                    </div>
                    <h3 class="h6 font-weight-bold border-bottom pb-2 mt-2">NJOP</h3>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label for="land-rate">NJOP tanah / m² (Rp)</label><input id="land-rate" name="land_njop_rate" type="text" inputmode="numeric" autocomplete="off" class="form-control money-input" value="0"></div>
                        <div class="form-group col-md-6"><label for="building-rate">NJOP bangunan / m² (Rp)</label><input id="building-rate" name="building_njop_rate" type="text" inputmode="numeric" autocomplete="off" class="form-control money-input" value="0"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mt-2 mb-3"><h3 class="h6 font-weight-bold mb-0">Rincian Biaya</h3><button type="button" id="add-item" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Baris</button></div>
                    <div class="table-responsive"><table class="table table-sm table-bordered" id="items-table"><thead class="thead-light"><tr><th>Perihal</th><th>Harga / Dasar (Rp)</th><th>Tarif (%)</th><th>Jumlah (Rp)</th><th>Dibayar oleh</th><th></th></tr></thead><tbody></tbody></table></div>
                    <div class="border-top pt-3 text-right"><span class="text-muted mr-2">Total Invoice</span><strong class="h5 mb-0" id="invoice-total">Rp 0</strong></div>
                    <div id="payment-history" class="mt-4 d-none">
                        <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-2">
                            <h3 class="h6 font-weight-bold mb-0">Riwayat Pembayaran</h3>
                        </div>
                        <div id="payment-list" class="small"></div>
                        <div class="small mt-2 text-right">Sisa tagihan: <strong id="payment-remaining"></strong></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="save-invoice"><i class="fas fa-save mr-1" aria-hidden="true"></i>Simpan Invoice</button></div>
            </form>
        </div>
    </div>
    <template id="invoice-item-template"><tr>
        <td><input class="form-control form-control-sm item-description" maxlength="255" required></td>
        <td><input class="form-control form-control-sm item-price money-input" type="text" inputmode="numeric" autocomplete="off" value="0" required></td>
        <td><input class="form-control form-control-sm item-rate" type="number" min="0" max="100" step="0.0001" placeholder="-" ></td>
        <td class="align-middle text-right item-amount">Rp 0</td>
        <td><select class="form-control form-control-sm item-payer"><option value="penjual">Penjual</option><option value="pembeli">Pembeli</option><option value="lainnya">Lainnya</option></select></td>
        <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger remove-item" title="Hapus baris" aria-label="Hapus baris"><i class="fas fa-trash" aria-hidden="true"></i></button></td>
    </tr></template>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('template_dashboard/vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>
    <script>
        $(function () {
            const base = @json(url('/ppat/invoice'));
            const table = $('#invoices-table').DataTable({
                processing: true, serverSide: true, ajax: @json(route('ppat.invoices.index')), order: [[5, 'desc']],
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false }, { data: 'invoice_number', name: 'invoice_number' },
                    { data: 'order_code', name: 'order.order_code' }, { data: 'client_name', name: 'order.client_name_snapshot' },
                    { data: 'service_name', name: 'workSheet.service_name_snapshot' }, { data: 'invoice_date', name: 'invoice_date', render: (value, type) => {
                        if (type !== 'display' || !value) return value;
                        const [year, month, day] = String(value).slice(0, 10).split('-');
                        return `${day}/${month}/${year}`;
                    } },
                    { data: 'total_amount', name: 'total_amount', render: money }, { data: 'paid_amount', orderable: false, searchable: false, render: money },
                    { data: 'remaining_amount', orderable: false, searchable: false, render: value => Number(value || 0) <= 0 ? 'Lunas' : money(value) }, { data: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ], pageLength: 10, language: { emptyTable: 'Belum ada invoice', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ invoice', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Invoice tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' } }
            });
            const form = document.getElementById('invoice-form'), modal = $('#invoice-modal'), tbody = document.querySelector('#items-table tbody');
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            function money(v) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(v || 0)); }
            function parseMoney(value) { return Number(String(value || '').replace(/\D/g, '') || 0); }
            function moneyText(value) { return new Intl.NumberFormat('id-ID').format(parseMoney(value)); }
            function formatMoneyInput(input) {
                const original = input.value, cursor = input.selectionStart ?? original.length;
                const digitsBefore = original.slice(0, cursor).replace(/\D/g, '').length;
                const digits = original.replace(/\D/g, '').slice(0, 12);
                input.value = digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
                let position = 0, seen = 0;
                while (position < input.value.length && seen < digitsBefore) { if (/\d/.test(input.value[position])) seen++; position++; }
                input.setSelectionRange(position, position);
            }
            function addItem(data = {}) {
                const row = document.getElementById('invoice-item-template').content.firstElementChild.cloneNode(true);
                row.querySelector('.item-description').value = data.description || '';
                row.querySelector('.item-price').value = moneyText(data.price ?? 0);
                row.querySelector('.item-rate').value = data.rate ?? '';
                row.querySelector('.item-payer').value = data.payer || 'lainnya';
                tbody.appendChild(row); calculate();
            }
            function calculate() {
                let total = 0;
                [...tbody.rows].forEach((row, i) => {
                    const price = parseMoney(row.querySelector('.item-price').value), rate = row.querySelector('.item-rate').value;
                    const amount = rate === '' ? price : Math.round(price * Number(rate) / 100);
                    row.querySelector('.item-amount').textContent = money(amount); total += amount;
                    row.querySelector('.item-description').name = `items[${i}][description]`;
                    row.querySelector('.item-price').name = `items[${i}][price]`;
                    row.querySelector('.item-rate').name = `items[${i}][rate]`;
                    row.querySelector('.item-payer').name = `items[${i}][payer]`;
                });
                document.getElementById('invoice-total').textContent = money(total);
            }
            function reset() {
                form.reset(); tbody.replaceChildren(); addItem(); form.action = @json(route('ppat.invoices.store'));
                document.getElementById('invoice-method').value = 'POST'; document.getElementById('invoice-date').value = @json(now()->format('Y-m-d'));
                document.getElementById('invoice-errors').classList.add('d-none'); document.getElementById('payment-history').classList.add('d-none');
                document.getElementById('invoice-sheet').disabled = false;
                document.querySelectorAll('#invoice-sheet option[data-invoiced="1"]').forEach(option => { option.disabled = true; option.hidden = true; });
                document.querySelectorAll('.money-input').forEach(input => { input.value = moneyText(input.value); });
                for (const id of ['seller-name', 'buyer-name']) { const select = document.getElementById(id); select.replaceChildren(new Option('Pilih pihak dari Lembar Kerja', '')); select.disabled = true; }
            }
            $('#add-invoice').on('click', () => { reset(); $('#invoice-modal-title').text('Buat Invoice'); modal.modal('show'); });
            $('#add-item').on('click', () => addItem());
            document.getElementById('invoice-modal').addEventListener('input', event => {
                if (!event.target.matches('.money-input')) return;
                formatMoneyInput(event.target);
                if (event.target.matches('.item-price')) calculate();
            });
            tbody.addEventListener('click', e => { if (e.target.closest('.remove-item')) { e.target.closest('tr').remove(); calculate(); } });
            document.getElementById('invoice-sheet').addEventListener('change', function () {
                const option = this.selectedOptions[0];
                if (!option?.value) return;
                if (option.dataset.invoiced === '1' && document.getElementById('invoice-method').value !== 'PATCH') return;
                const parties = JSON.parse(atob(option.dataset.parties || 'W10='));
                for (const id of ['seller-name', 'buyer-name']) {
                    const select = document.getElementById(id); select.replaceChildren(new Option('Pilih pihak', ''));
                    parties.forEach(party => select.add(new Option(`Pihak ${party.group} · ${party.name}`, party.name)));
                    select.disabled = parties.length === 0;
                }
                const seller = parties.find(party => party.group === 1), buyer = parties.find(party => party.group === 2);
                if (seller) document.getElementById('seller-name').value = seller.name;
                if (buyer) document.getElementById('buyer-name').value = buyer.name;
            });
            $('#invoices-table').on('click', '.js-edit-invoice', function () {
                const row = table.row($(this).closest('tr')).data(); if (!row) return;
                reset(); form.action = base + '/' + row.id; document.getElementById('invoice-method').value = 'PATCH';
                $('#invoice-modal-title').text('Edit Invoice ' + row.invoice_number);
                const sheetSelect = document.getElementById('invoice-sheet');
                const sheetOption = [...sheetSelect.options].find(option => option.value === String(row.work_sheet_id));
                if (sheetOption) { sheetOption.hidden = false; sheetOption.disabled = false; }
                sheetSelect.value = row.work_sheet_id; sheetSelect.dispatchEvent(new Event('change'));
                for (const key of ['invoice_date','land_njop_rate','building_njop_rate']) {
                    if (form.elements[key]) form.elements[key].value = row[key] ?? '';
                }
                form.elements.invoice_date.value = String(row.invoice_date || '').slice(0, 10);
                for (const key of ['land_njop_rate','building_njop_rate']) form.elements[key].value = moneyText(row[key] ?? 0);
                document.getElementById('seller-name').value = row.seller_name;
                document.getElementById('buyer-name').value = row.buyer_name;
                document.getElementById('invoice-sheet').disabled = true;
                for (const id of ['seller-name', 'buyer-name']) document.getElementById(id).disabled = false;
                tbody.replaceChildren(); (row.items || []).forEach(item => addItem(item));
                const paid = Number(row.payments_sum_amount || (row.payments || []).reduce((n, p) => n + Number(p.amount), 0));
                document.getElementById('payment-list').textContent = (row.payments || []).map(p => `${p.payment_date} · ${money(p.amount)}${p.note ? ' · ' + p.note : ''}`).join(' | ') || 'Belum ada pembayaran.';
                const remaining = Math.max(0, Number(row.total_amount) - paid);
                document.getElementById('payment-remaining').textContent = remaining === 0 ? 'Lunas' : money(remaining);
                const paymentList = document.getElementById('payment-list');
                paymentList.replaceChildren();
                const payments = row.payments || [];
                if (payments.length) {
                    payments.forEach((payment, index) => {
                        const line = document.createElement('div');
                        line.className = 'd-flex flex-wrap justify-content-between align-items-start border-bottom py-2';
                        const details = document.createElement('span');
                        const date = new Date(payment.payment_date);
                        details.textContent = `${index + 1}. ${Number.isNaN(date.getTime()) ? payment.payment_date : new Intl.DateTimeFormat('id-ID').format(date)}${payment.note ? ' · ' + payment.note : ''}`;
                        const amount = document.createElement('strong');
                        amount.className = 'ml-auto pl-3 text-nowrap';
                        amount.textContent = money(payment.amount);
                        line.append(details, amount);
                        paymentList.appendChild(line);
                    });
                } else {
                    paymentList.textContent = 'Belum ada pembayaran.';
                }
                document.getElementById('payment-history').classList.remove('d-none'); calculate(); modal.modal('show');
            });
            form.addEventListener('submit', async e => {
                e.preventDefault(); calculate(); const button = document.getElementById('save-invoice'), errors = document.getElementById('invoice-errors');
                button.disabled = true; errors.classList.add('d-none');
                try {
                    const selectedSheetId = form.elements.work_sheet_id.value;
                    const payload = new FormData(form);
                    payload.set('work_sheet_id', form.elements.work_sheet_id.value);
                    form.querySelectorAll('.money-input[name]').forEach(input => payload.set(input.name, String(parseMoney(input.value))));
                    const response = await fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: payload });
                    const result = await response.json(); if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' · ') || result.message || 'Invoice gagal disimpan.');
                    if (document.getElementById('invoice-method').value === 'POST') {
                        const option = [...document.getElementById('invoice-sheet').options].find(item => item.value === selectedSheetId);
                        if (option) { option.dataset.invoiced = '1'; option.disabled = true; option.hidden = true; }
                    }
                    modal.modal('hide'); table.ajax.reload(null, false); Swal.fire({ icon: 'success', title: 'Berhasil', text: result.message, timer: 1600, showConfirmButton: false });
                } catch (error) { errors.textContent = error.message; errors.classList.remove('d-none'); }
                finally { button.disabled = false; }
            });
            $('#invoices-table').on('click', '.js-payment-invoice', async function () {
                const row = table.row($(this).closest('tr')).data(); if (!row) return;
                const { value } = await Swal.fire({
                    title: 'Catat pembayaran',
                    html: '<input id="pay-date" type="date" class="swal2-input" value="' + new Date().toISOString().slice(0,10) + '"><input id="pay-amount" type="text" inputmode="numeric" autocomplete="off" class="swal2-input" placeholder="Jumlah pembayaran (Rp)"><input id="pay-note" class="swal2-input" placeholder="Catatan (opsional)">',
                    focusConfirm: false, showCancelButton: true, confirmButtonText: 'Simpan', cancelButtonText: 'Batal',
                    didOpen: () => {
                        const amountInput = document.getElementById('pay-amount');
                        amountInput.addEventListener('input', () => formatMoneyInput(amountInput));
                    },
                    preConfirm: () => {
                        const amount = parseMoney(document.getElementById('pay-amount').value);
                        if (amount < 1) {
                            Swal.showValidationMessage('Masukkan jumlah pembayaran lebih dari Rp 0.');
                            return false;
                        }
                        return { payment_date: document.getElementById('pay-date').value, amount, note: document.getElementById('pay-note').value };
                    }
                });
                if (!value) return;
                const response = await fetch(base + '/' + row.id + '/payments', { method: 'POST', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(value) });
                const result = await response.json(); if (!response.ok) { Swal.fire({ icon: 'error', title: 'Gagal', text: result.message || Object.values(result.errors || {}).flat().join(' · ') }); return; }
                table.ajax.reload(null, false); Swal.fire({ icon: 'success', title: 'Tersimpan', text: result.message, timer: 1500, showConfirmButton: false });
            });
            $('#invoices-table').on('click', '.js-download-invoice', async function () {
                const row = table.row($(this).closest('tr')).data(); if (!row) return;
                const button = this; button.disabled = true;
                try {
                    const response = await fetch(base + '/' + row.id + '/unduh', { headers: { 'Accept': 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' } });
                    if (!response.ok) { const data = await response.json().catch(() => ({})); throw new Error(data.message || 'Dokumen gagal dibuat.'); }
                    const blob = await response.blob(), url = URL.createObjectURL(blob), link = document.createElement('a');
                    const disposition = response.headers.get('Content-Disposition') || '', encoded = disposition.match(/filename\*=UTF-8''([^;]+)/i), basic = disposition.match(/filename="?([^";]+)"?/i);
                    link.href = url; link.download = encoded ? decodeURIComponent(encoded[1]) : (basic?.[1] || 'Rincian-Biaya.docx');
                    document.body.appendChild(link); link.click(); link.remove(); setTimeout(() => URL.revokeObjectURL(url), 1000);
                } catch (error) { Swal.fire({ icon: 'error', title: 'Gagal mengunduh', text: error.message }); }
                finally { button.disabled = false; }
            });
            $('#invoices-table').on('click', '.js-delete-invoice', async function () {
                const row = table.row($(this).closest('tr')).data(); if (!row) return;
                const result = await Swal.fire({ icon: 'warning', title: 'Hapus invoice?', text: 'Invoice dan rincian biayanya akan dihapus.', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' });
                if (!result.isConfirmed) return;
                const response = await fetch(base + '/' + row.id, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } });
                if (!response.ok) { Swal.fire({ icon: 'error', title: 'Gagal menghapus invoice' }); return; }
                const option = [...document.getElementById('invoice-sheet').options].find(item => item.value === String(row.work_sheet_id));
                if (option) { option.dataset.invoiced = '0'; option.disabled = false; option.hidden = false; }
                table.ajax.reload(null, false);
            });
        });
    </script>
@endpush
