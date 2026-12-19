@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Invoice PPAT')

@push('styles')
    <link href="{{ asset('template_dashboard/vendor/datatables/dataTables.bootstrap4.min.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">Invoice</h1><p class="text-muted mb-0">Satu invoice mencakup seluruh proses dalam satu Pemesanan.</p></div>
        <button type="button" class="btn btn-primary mt-3 mt-md-0" id="add-invoice"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Buat Invoice</button>
    </div>
    <div class="table-responsive bg-white border rounded shadow-sm p-3">
        <table id="invoices-table" class="table table-hover table-bordered mb-0" style="width:100%">
            <thead class="thead-light"><tr><th>No.</th><th>Invoice</th><th>Kode Pemesanan</th><th>Pemohon</th><th>Proses</th><th>Jenis Data</th><th>Tanggal</th><th>Total</th><th>Dibayar</th><th>Sisa</th><th>Aksi</th></tr></thead>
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
                        <div class="form-group col-md-8"><label for="invoice-order">Pemesanan</label><select id="invoice-order" name="order_id" class="form-control" required><option value="">Pilih Pemesanan</option>@foreach($orders as $order)@php($orderInvoiced = $order->invoices_count > 0)<option value="{{ $order->id }}" data-invoiced="{{ $orderInvoiced ? 1 : 0 }}" @disabled($orderInvoiced)>{{ $order->order_code }} - {{ $order->client_name_snapshot }} - {{ $order->processes->pluck('name_snapshot')->filter()->implode(', ') }}</option>@endforeach</select><small class="text-muted">Seluruh jenis proses dalam Pemesanan digabung ke invoice ini.</small></div>
                        <div class="form-group col-md-8"><label for="invoice-sheet">Proses / Pemesanan</label><select id="invoice-sheet" name="work_sheet_id" class="form-control" required><option value="">Pilih Lembar Kerja</option>@foreach($workSheets as $sheet)<option value="{{ $sheet->id }}" data-invoiced="{{ $sheet->invoice ? 1 : 0 }}" data-parties="{{ base64_encode(json_encode($sheet->invoice_parties)) }}" @disabled($sheet->invoice)>{{ $sheet->order?->order_code }} · {{ $sheet->order?->client_name_snapshot }} · {{ $sheet->orderProcess?->process_type ?: 'Akta' }} · {{ $sheet->service_name_snapshot }}</option>@endforeach</select><small class="text-muted">Setiap proses pada Lembar Kerja hanya dapat memiliki satu invoice.</small></div>
                        <div class="form-group col-md-4"><label for="invoice-date">Tanggal Invoice</label><input id="invoice-date" type="date" name="invoice_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
                    </div>
                    <h3 class="h6 font-weight-bold border-bottom pb-2 mt-2">Data Objek dan NJOP</h3>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label for="land-area">Luas tanah (m2)</label><input id="land-area" name="land_area" type="number" min="0" class="form-control" value="0" required></div>
                        <div class="form-group col-md-6"><label for="land-rate">NJOP tanah / m² (Rp)</label><input id="land-rate" name="land_njop_rate" type="text" inputmode="numeric" autocomplete="off" class="form-control money-input" value="0"></div>
                        <div class="form-group col-md-6"><label for="building-area">Luas bangunan (m2)</label><input id="building-area" name="building_area" type="number" min="0" class="form-control" value="0" required></div>
                        <div class="form-group col-md-6"><label for="building-rate">NJOP bangunan / m² (Rp)</label><input id="building-rate" name="building_njop_rate" type="text" inputmode="numeric" autocomplete="off" class="form-control money-input" value="0"></div>
                    </div>
                    <div class="bg-light border rounded p-3 mb-3">
                        <div class="form-row align-items-end">
                            <div class="form-group col-lg-4 mb-lg-0"><label for="transaction-type" class="font-weight-bold">Jenis transaksi</label><select id="transaction-type" name="transaction_type" class="form-control" required><option value="jual_beli">Jual Beli</option><option value="waris">Waris</option><option value="lainnya">Lain-lain</option></select></div>
                            <fieldset class="form-group col-lg-8 mb-0"><legend class="col-form-label pt-0 font-weight-bold">Perhitungan ZNT</legend><div class="btn-group btn-group-toggle" data-toggle="buttons"><label class="btn btn-outline-primary active"><input type="radio" name="transaction_multiplier" value="1" checked> ZNT x 1</label><label class="btn btn-outline-primary"><input type="radio" name="transaction_multiplier" value="2"> Non-ZNT x 2</label></div></fieldset>
                        </div>
                        <input type="hidden" name="rounding_increment" value="">
                        <input type="hidden" name="transaction_value_override" value="">
                        <div class="row align-items-end mt-3">
                            <div class="col-lg-4 mb-3 mb-lg-0"><span class="small text-muted d-block mb-1">Nilai transaksi dasar</span><div class="h5 text-primary mb-0" id="transaction-value">Rp 0</div><small class="text-muted" id="transaction-rounding-note">Belum ada penyesuaian</small></div>
                            <div class="col-lg-8">
                                <div class="border rounded bg-white p-3">
                                    <div class="form-row align-items-end">
                                        <div class="form-group col-md-4 mb-md-0"><label class="small text-muted mb-1">Arah penyesuaian</label><div class="btn-group btn-group-toggle d-flex" data-toggle="buttons"><label class="btn btn-outline-primary active flex-fill"><input type="radio" name="rounding_direction" value="up" checked> Naikkan</label><label class="btn btn-outline-primary flex-fill"><input type="radio" name="rounding_direction" value="down"> Turunkan</label></div></div>
                                        <div class="form-group col-md-5 mb-md-0"><label class="small text-muted mb-1" for="transaction-adjustment-value">Jadikan nilai transaksi (Rp)</label><input id="transaction-adjustment-value" type="text" inputmode="numeric" autocomplete="off" class="form-control money-input" placeholder="Contoh: 40.000.000"></div>
                                        <div class="form-group col-md-3 mb-md-0"><button type="button" id="apply-transaction-adjustment" class="btn btn-outline-primary btn-block">Terapkan</button></div>
                                    </div>
                                    <small id="transaction-adjustment-status" class="text-muted d-block mt-2">Masukkan nilai akhir yang disepakati. Contoh: nilai dasar Rp25.000.000 dapat disesuaikan menjadi Rp40.000.000.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="tax-rule-notice" class="alert alert-info py-2 small mb-3 d-none">Perhitungan otomatis pajak saat ini tersedia untuk Jual Beli. Untuk jenis transaksi lain, pajak perlu ditambahkan manual sampai aturannya disiapkan.</div>
                    <div class="form-row mb-3" id="automatic-tax-preview">
                        <div class="col-md-6 mb-3 mb-md-0"><div class="card border-left-primary shadow-sm h-100"><div class="card-body py-3"><div class="small font-weight-bold text-primary text-uppercase mb-2">PPh ? Pajak Penjual</div><div class="small text-muted">Nilai transaksi ? 2,5%</div><div class="small">Dasar: <span id="pph-tax-base">Rp 0</span></div><div class="h5 font-weight-bold text-gray-800 mb-0" id="pph-tax-amount">Rp 0</div></div></div></div>
                        <div class="col-md-6"><div class="card border-left-success shadow-sm h-100"><div class="card-body py-3"><div class="small font-weight-bold text-success text-uppercase mb-2">BPHTB ? Pajak Pembeli</div><div class="small text-muted">5% ? max(Nilai transaksi ? NPOPTKP Indramayu Rp80.000.000, 0)</div><div class="small">Dasar kena pajak: <span id="bphtb-tax-base">Rp 0</span></div><div class="h5 font-weight-bold text-gray-800 mb-0" id="bphtb-tax-amount">Rp 0</div></div></div></div>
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
                processing: true, serverSide: true, ajax: @json(route('ppat.invoices.index')), order: [[6, 'desc']],
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false }, { data: 'invoice_number', name: 'invoice_number' },
                    { data: 'order_code', name: 'order.order_code' }, { data: 'client_name', name: 'order.client_name_snapshot' },
                    { data: 'service_name', name: 'orderProcess.name_snapshot' }, { data: 'process_type', name: 'orderProcess.process_type' }, { data: 'invoice_date', name: 'invoice_date', render: (value, type) => {
                        if (type !== 'display' || !value) return value;
                        const [year, month, day] = String(value).slice(0, 10).split('-');
                        return `${day}/${month}/${year}`;
                    } },
                    { data: 'total_amount', name: 'total_amount', render: money }, { data: 'paid_amount', orderable: false, searchable: false, render: money },
                    { data: 'remaining_amount', orderable: false, searchable: false, render: value => Number(value || 0) <= 0 ? 'Lunas' : money(value) }, { data: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ], pageLength: 10, language: { emptyTable: 'Belum ada invoice', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ invoice', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)', lengthMenu: 'Tampilkan _MENU_ data', loadingRecords: 'Memuat data...', processing: 'Memproses...', search: 'Cari:', zeroRecords: 'Invoice tidak ditemukan', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' } }
            });
            const form = document.getElementById('invoice-form'), modal = $('#invoice-modal'), tbody = document.querySelector('#items-table tbody');
            const orderSelect = document.getElementById('invoice-order'), legacySheetSelect = document.getElementById('invoice-sheet');
            legacySheetSelect.closest('.form-group').classList.add('d-none'); legacySheetSelect.disabled = true;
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
                const rawTransaction = baseTransaction();
                const roundingIncrement = Number(form.elements.rounding_increment.value || 0);
                const override = form.elements.transaction_value_override.value;
                const transaction = override !== '' ? Number(override) : (roundingIncrement > 0 && rawTransaction > 0 ? Math.ceil(rawTransaction / roundingIncrement) * roundingIncrement : rawTransaction);
                document.getElementById('transaction-value').textContent = money(transaction);
                document.getElementById('transaction-rounding-note').textContent = override !== ''
                    ? `Nilai disesuaikan ${transaction >= rawTransaction ? 'naik' : 'turun'} dari dasar ${money(rawTransaction)}`
                    : (roundingIncrement > 0 ? `Pembulatan lama ke atas kelipatan ${money(roundingIncrement)}` : 'Belum ada penyesuaian');
                const jualBeli = form.elements.transaction_type.value === 'jual_beli';
                const pph = jualBeli ? Math.round(transaction * 2.5 / 100) : 0;
                const bphtbBase = jualBeli ? Math.max(0, transaction - 80000000) : 0;
                const bphtb = jualBeli ? Math.round(bphtbBase * 5 / 100) : 0;
                document.getElementById('pph-tax-base').textContent = money(jualBeli ? transaction : 0);
                document.getElementById('pph-tax-amount').textContent = money(pph);
                document.getElementById('bphtb-tax-base').textContent = money(bphtbBase);
                document.getElementById('bphtb-tax-amount').textContent = money(bphtb);
                document.getElementById('tax-rule-notice').classList.toggle('d-none', jualBeli);
                document.getElementById('automatic-tax-preview').classList.toggle('opacity-50', !jualBeli);
                document.getElementById('invoice-total').textContent = money(total + pph + bphtb);
            }
            function baseTransaction() {
                const land = Number(form.elements.land_area.value || 0), building = Number(form.elements.building_area.value || 0);
                const multiplier = Number(form.elements.transaction_multiplier.value || 1);
                return (parseMoney(form.elements.land_njop_rate.value) * land + parseMoney(form.elements.building_njop_rate.value) * building) * multiplier;
            }
            function clearTransactionAdjustment(clearTarget = true) {
                form.elements.transaction_value_override.value = '';
                form.elements.rounding_increment.value = '';
                if (clearTarget) document.getElementById('transaction-adjustment-value').value = '';
                document.getElementById('transaction-adjustment-status').textContent = 'Masukkan nilai akhir yang disepakati. Contoh: nilai dasar Rp25.000.000 dapat disesuaikan menjadi Rp40.000.000.';
            }
            function reset() {
                form.reset(); tbody.replaceChildren(); addItem(); form.action = @json(route('ppat.invoices.store'));
                document.getElementById('invoice-method').value = 'POST'; document.getElementById('invoice-date').value = @json(now()->format('Y-m-d'));
                document.getElementById('invoice-errors').classList.add('d-none'); document.getElementById('payment-history').classList.add('d-none');
                form.elements.transaction_type.value = 'jual_beli';
                orderSelect.disabled = false;
                orderSelect.value = '';
                [...orderSelect.options].forEach(option => { if (option.dataset.invoiced === '1') { option.disabled = true; option.hidden = true; } });
                form.elements.land_area.value = 0; form.elements.building_area.value = 0;
                form.elements.transaction_multiplier.value = '1';
                form.elements.rounding_increment.value = '';
                form.elements.transaction_value_override.value = '';
                document.getElementById('transaction-adjustment-value').value = '';
                document.querySelector('input[name="rounding_direction"][value="up"]').checked = true;
                document.querySelector('input[name="rounding_direction"][value="up"]').closest('label').classList.add('active');
                document.querySelector('input[name="rounding_direction"][value="down"]').closest('label').classList.remove('active');
                document.getElementById('transaction-adjustment-status').textContent = 'Masukkan nilai akhir yang disepakati. Contoh: nilai dasar Rp25.000.000 dapat disesuaikan menjadi Rp40.000.000.';
                document.querySelectorAll('.money-input').forEach(input => { input.value = moneyText(input.value); });
            }
            $('#add-invoice').on('click', () => { reset(); $('#invoice-modal-title').text('Buat Invoice'); modal.modal('show'); });
            $('#add-item').on('click', () => addItem());
            document.getElementById('invoice-modal').addEventListener('input', event => {
                if (!event.target.matches('.money-input')) return;
                formatMoneyInput(event.target);
                if (event.target.matches('.item-price')) calculate();
            });
            tbody.addEventListener('click', e => { if (e.target.closest('.remove-item')) { e.target.closest('tr').remove(); calculate(); } });
            document.getElementById('invoice-modal').addEventListener('input', event => {
                if (['land_area', 'building_area', 'land_njop_rate', 'building_njop_rate'].includes(event.target.name)) {
                    clearTransactionAdjustment();
                    calculate();
                }
            });
            document.getElementById('invoice-modal').addEventListener('change', event => {
                if (event.target.name === 'transaction_multiplier') {
                    clearTransactionAdjustment();
                    calculate();
                } else if (event.target.name === 'transaction_type') calculate();
            });
            document.getElementById('invoice-modal').addEventListener('change', event => {
                if (event.target.name === 'rounding_direction') clearTransactionAdjustment(false);
            });
            document.getElementById('apply-transaction-adjustment').addEventListener('click', () => {
                const target = parseMoney(document.getElementById('transaction-adjustment-value').value);
                const direction = form.elements.rounding_direction.value;
                const base = baseTransaction();
                if (!target || (direction === 'up' && target <= base) || (direction === 'down' && target >= base)) {
                    Swal.fire({ icon: 'warning', title: 'Periksa nilai penyesuaian', text: direction === 'up' ? 'Nilai baru harus lebih besar dari nilai transaksi dasar.' : 'Nilai baru harus lebih kecil dari nilai transaksi dasar.' });
                    return;
                }
                form.elements.rounding_increment.value = '';
                form.elements.transaction_value_override.value = String(target);
                document.getElementById('transaction-adjustment-status').textContent = `Nilai transaksi disesuaikan ${direction === 'up' ? 'naik' : 'turun'} dari ${money(base)} menjadi ${money(target)} (selisih ${money(Math.abs(target - base))}).`;
                calculate();
            });
            $('#invoices-table').on('click', '.js-edit-invoice', function () {
                const row = table.row($(this).closest('tr')).data(); if (!row) return;
                reset(); form.action = base + '/' + row.id; document.getElementById('invoice-method').value = 'PATCH';
                $('#invoice-modal-title').text('Edit Invoice ' + row.invoice_number);
                const orderId = row.billing_order_id || row.order_id;
                const orderOption = [...orderSelect.options].find(option => option.value === String(orderId));
                if (orderOption) { orderOption.hidden = false; orderOption.disabled = false; }
                orderSelect.value = orderId || '';
                for (const key of ['invoice_date','land_njop_rate','building_njop_rate','land_area','building_area','transaction_multiplier','transaction_type']) {
                    if (form.elements[key]) form.elements[key].value = row[key] ?? '';
                }
                form.elements.transaction_type.value = row.transaction_type || 'jual_beli';
                form.elements.invoice_date.value = String(row.invoice_date || '').slice(0, 10);
                for (const key of ['land_njop_rate','building_njop_rate']) form.elements[key].value = moneyText(row[key] ?? 0);
                const roundingIncrement = row.rounding_increment || '';
                form.elements.rounding_increment.value = roundingIncrement;
                const transactionOverride = row.transaction_value_override || '';
                form.elements.transaction_value_override.value = transactionOverride;
                document.getElementById('transaction-adjustment-value').value = transactionOverride ? moneyText(transactionOverride) : '';
                const direction = Number(transactionOverride) > baseTransaction() ? 'up' : 'down';
                document.querySelectorAll('input[name="rounding_direction"]').forEach(input => {
                    input.checked = input.value === direction;
                    input.closest('label').classList.toggle('active', input.checked);
                });
                document.getElementById('transaction-adjustment-status').textContent = transactionOverride
                    ? `Nilai transaksi disesuaikan dari ${money(baseTransaction())} menjadi ${money(transactionOverride)}.`
                    : 'Masukkan nilai akhir yang disepakati. Contoh: nilai dasar Rp25.000.000 dapat disesuaikan menjadi Rp40.000.000.';
                orderSelect.disabled = true;
                tbody.replaceChildren();
                const editableItems = (row.items || []).filter(item => form.elements.transaction_type.value !== 'jual_beli' || !['PPh (Pajak Penjual)', 'BPHTB (Pajak Pembeli)'].includes(item.description));
                if (editableItems.length) editableItems.forEach(item => addItem(item)); else addItem();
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
                    const selectedOrderId = form.elements.order_id.value;
                    const payload = new FormData(form);
                    payload.set('order_id', selectedOrderId);
                    for (const [key] of [...payload.entries()]) if (key.startsWith('items[')) payload.delete(key);
                    const manualItems = [...tbody.rows].map(row => ({
                        description: row.querySelector('.item-description').value.trim(),
                        price: parseMoney(row.querySelector('.item-price').value),
                        rate: row.querySelector('.item-rate').value,
                        payer: row.querySelector('.item-payer').value,
                    })).filter(item => item.description);
                    const appendItem = (index, item) => {
                        payload.append(`items[${index}][description]`, item.description);
                        payload.append(`items[${index}][price]`, String(item.price));
                        payload.append(`items[${index}][rate]`, item.rate);
                        payload.append(`items[${index}][payer]`, item.payer);
                    };
                    manualItems.forEach((item, index) => appendItem(index, item));
                    if (form.elements.transaction_type.value === 'jual_beli') {
                        const transaction = parseMoney(document.getElementById('transaction-value').textContent);
                        const bphtbBase = Math.max(0, transaction - 80000000);
                        appendItem(manualItems.length, { description: 'PPh (Pajak Penjual)', price: transaction, rate: '2.5', payer: 'penjual' });
                        appendItem(manualItems.length + 1, { description: 'BPHTB (Pajak Pembeli)', price: bphtbBase, rate: '5', payer: 'pembeli' });
                    }
                    form.querySelectorAll('.money-input[name]').forEach(input => payload.set(input.name, String(parseMoney(input.value))));
                    const response = await fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: payload });
                    const result = await response.json(); if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' · ') || result.message || 'Invoice gagal disimpan.');
                    if (document.getElementById('invoice-method').value === 'POST') {
                        const option = [...orderSelect.options].find(item => item.value === selectedOrderId);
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
                const option = [...orderSelect.options].find(item => item.value === String(row.billing_order_id));
                if (option && row.billing_order_id) { option.dataset.invoiced = '0'; option.disabled = false; option.hidden = false; }
                table.ajax.reload(null, false);
            });
        });
    </script>
@endpush
