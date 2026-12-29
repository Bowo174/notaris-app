<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class NotarisInvoiceController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Invoice::query()->with(['order', 'payments'])
            ->whereHas('order.services', fn ($q) => $q->where('service_type', 'Notaris'))
            ->latest('invoices.id');

        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('order_code', fn (Invoice $invoice) => $invoice->order?->order_code ?? '-')
                ->addColumn('client_name', fn (Invoice $invoice) => $invoice->order?->client_name_snapshot ?? '-')
                ->addColumn('paid_amount', fn (Invoice $invoice) => $invoice->payments->sum('amount'))
                ->addColumn('remaining_amount', fn (Invoice $invoice) => max(0, $invoice->total_amount - $invoice->payments->sum('amount')))
                ->addColumn('payment_status', fn (Invoice $invoice) => $invoice->payments->sum('amount') >= $invoice->total_amount
                    ? '<span class="badge badge-success">Lunas</span>'
                    : '<span class="badge badge-warning">Belum lunas</span>')
                ->addColumn('actions', fn (Invoice $invoice) => '<a class="btn btn-sm btn-outline-primary mr-1" href="'.e(route('notaris.invoices.edit', $invoice)).'" title="Edit invoice" aria-label="Edit invoice"><i class="fas fa-pen" aria-hidden="true"></i></a><form method="POST" action="'.e(route('notaris.invoices.destroy', $invoice)).'" class="d-inline js-delete-notaris-invoice" data-invoice-number="'.e($invoice->invoice_number).'">'.'<input type="hidden" name="_token" value="'.e(csrf_token()).'"><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus invoice" aria-label="Hapus invoice"><i class="fas fa-trash" aria-hidden="true"></i></button></form>')
                ->rawColumns(['actions', 'payment_status'])
                ->toJson();
        }

        return view('notaris.invoices.index', ['accessibleServices' => $this->accessibleServices()]);
    }

    public function create(): View
    {
        $orders = $this->orders()->whereDoesntHave('invoices')->with('processes.service')->latest('id')->get();

        return view('notaris.invoices.form', ['invoice' => null, 'orders' => $orders, 'accessibleServices' => $this->accessibleServices()]);
    }

    public function edit(Invoice $invoice): View
    {
        abort_unless($this->isNotarisInvoice($invoice), 404);
        $orders = collect([$invoice->order()->with('processes.service')->first()]);
        $invoice->load(['items', 'payments']);

        return view('notaris.invoices.form', compact('invoice', 'orders') + ['accessibleServices' => $this->accessibleServices()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateInvoice($request);
        $order = $this->orders()->with('processes.service')->findOrFail($data['order_id']);
        if ($order->invoices()->exists()) {
            throw ValidationException::withMessages(['order_id' => 'Pemesanan ini sudah memiliki invoice.']);
        }
        DB::transaction(fn () => $this->saveInvoice(new Invoice, $data, $order));

        return redirect()->route('notaris.invoices.index')->with('success', 'Invoice Notaris berhasil dibuat.');
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($this->isNotarisInvoice($invoice), 404);
        $data = $this->validateInvoice($request, $invoice);
        $order = $this->orders()->with('processes.service')->findOrFail($invoice->order_id);
        $newTotal = collect($data['items'])->sum(fn ($item) => (int) $item['amount']);
        $paidAmount = $invoice->payments()->sum('amount');
        if ($paidAmount > $newTotal) {
            throw ValidationException::withMessages(['items' => 'Total tidak boleh kurang dari pembayaran yang telah dicatat.']);
        }
        if ($paidAmount >= $invoice->total_amount) {
            $savedAmounts = $invoice->items()->orderBy('position')->pluck('amount')->map(fn ($amount) => (int) $amount)->values()->all();
            $submittedAmounts = collect($data['items'])->values()->map(fn ($item) => (int) $item['amount'])->all();
            if ($savedAmounts !== $submittedAmounts) {
                throw ValidationException::withMessages(['items' => 'Jumlah invoice yang sudah lunas tidak dapat diubah.']);
            }
        }
        DB::transaction(fn () => $this->saveInvoice($invoice, $data, $order));

        return redirect()->route('notaris.invoices.index')->with('success', 'Invoice Notaris berhasil diperbarui.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        abort_unless($this->isNotarisInvoice($invoice), 404);
        $invoice->delete();

        return redirect()->route('notaris.invoices.index')->with('success', 'Invoice berhasil dihapus. Data pemesanan dan Buku Akta tetap tersimpan.');
    }

    public function addPayment(Request $request, Invoice $invoice): JsonResponse
    {
        abort_unless($this->isNotarisInvoice($invoice), 404);
        $data = $request->validate(['payment_date' => ['required', 'date'], 'amount' => ['required', 'integer', 'min:1', 'max:999999999999'], 'note' => ['nullable', 'string', 'max:255']]);
        if ($invoice->payments()->sum('amount') + $data['amount'] > $invoice->total_amount) {
            throw ValidationException::withMessages(['amount' => 'Pembayaran melebihi sisa tagihan.']);
        }
        $invoice->payments()->create($data + ['recorded_by' => $request->user()->id]);

        return response()->json(['message' => 'Pembayaran berhasil dicatat.']);
    }

    private function validateInvoice(Request $request, ?Invoice $invoice = null): array
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', Rule::exists('orders', 'id'), $invoice ? Rule::in([$invoice->order_id]) : Rule::unique('invoices', 'billing_order_id')],
            'invoice_date' => ['required', 'date'], 'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:50'], 'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.amount' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);
        if (collect($data['items'])->sum(fn ($item) => (int) $item['amount']) < 1) {
            throw ValidationException::withMessages(['items' => 'Total invoice harus lebih dari Rp 0.']);
        }

        return $data;
    }

    private function saveInvoice(Invoice $invoice, array $data, Order $order): void
    {
        $items = collect($data['items'])->values()->map(fn ($item, $i) => ['position' => $i, 'description' => $item['description'], 'price' => (int) $item['amount'], 'rate' => null, 'amount' => (int) $item['amount'], 'payer' => 'lainnya'])->all();
        $total = collect($items)->sum('amount');
        $invoice->fill([
            'order_id' => $order->id, 'billing_order_id' => $order->id,
            'invoice_number' => $invoice->invoice_number ?: 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'invoice_date' => $data['invoice_date'], 'total_amount' => $total,
            'service_fee' => $total, 'pph_base' => 0, 'pph_rate' => 0, 'pph_amount' => 0,
            'bphtb_base' => 0, 'bphtb_rate' => 0, 'bphtb_amount' => 0, 'other_costs' => 0,
            'transaction_name' => $order->processes->map(fn ($process) => trim(($process->service?->name ?: $process->name_snapshot).($process->action_snapshot ? ' - '.$process->action_snapshot : '')))->filter()->unique()->implode(', '),
            'notes' => $data['notes'] ?? null,
        ])->save();
        $invoice->items()->delete();
        $invoice->items()->createMany($items);
    }

    private function orders()
    {
        return Order::query()->whereHas('services', fn ($q) => $q->where('service_type', 'Notaris'));
    }

    private function isNotarisInvoice(Invoice $invoice): bool
    {
        return $invoice->order()->whereHas('services', fn ($q) => $q->where('service_type', 'Notaris'))->exists();
    }

    private function accessibleServices()
    {
        return Service::query()->where('service_type', 'Notaris')->orderBy('name')->get(['id', 'code', 'name', 'service_type']);
    }
}
