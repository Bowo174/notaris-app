<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\WorkSheet;
use App\Services\PpatInvoiceDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PpatInvoiceController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Invoice::query()->with(['order.processes', 'orderProcess', 'workSheet.service', 'workSheet.orderProcess', 'items', 'payments'])
            ->where(fn (Builder $invoice) => $invoice->whereHas('orderProcess.service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhereHas('orderProcess.order.service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhereHas('orderProcess.order.services', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhereHas('order.service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhereHas('order.services', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhereHas('order.processes.service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhereHas('order', fn (Builder $order) => $order->whereNull('service_id')->whereNotNull('other_service'))
                ->orWhereHas('workSheet', fn (Builder $sheet) => $sheet->whereHas('service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                    ->orWhere(fn (Builder $custom) => $custom->whereNull('service_id')->whereHas('order', fn (Builder $order) => $order
                        ->whereHas('service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                        ->orWhereHas('services', fn (Builder $service) => $service->where('service_type', 'PPAT'))))))
            ->latest('invoices.id');
        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('order_code', fn (Invoice $invoice) => $invoice->order?->order_code ?? '-')
                ->addColumn('client_name', fn (Invoice $invoice) => $invoice->order?->client_name_snapshot ?? '-')
                ->addColumn('order_process_id', fn (Invoice $invoice) => $invoice->order_process_id ?: $invoice->workSheet?->order_process_id)
                ->addColumn('billing_order_id', fn (Invoice $invoice) => $invoice->billing_order_id)
                ->addColumn('service_name', fn (Invoice $invoice) => $invoice->transaction_name ?: $invoice->orderProcess?->name_snapshot ?: $invoice->workSheet?->service_name_snapshot ?: '-')
                ->addColumn('process_type', fn (Invoice $invoice) => $invoice->orderProcess?->process_type ?? $invoice->workSheet?->orderProcess?->process_type ?? $this->orderProcessTypes($invoice->order))
                ->addColumn('paid_amount', fn (Invoice $invoice) => $invoice->payments->sum('amount'))
                ->addColumn('remaining_amount', fn (Invoice $invoice) => max(0, $invoice->total_amount - $invoice->payments->sum('amount')))
                ->addColumn('actions', fn (Invoice $invoice) => view('ppat.invoices.actions', compact('invoice'))->render())
                ->rawColumns(['actions'])
                ->toJson();
        }

        $orders = Order::query()->with(['processes', 'service', 'services'])->withCount('invoices')
            ->whereHas('processes')
            ->where(fn (Builder $order) => $order->whereHas('services', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhereHas('service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhere(fn (Builder $custom) => $custom->whereNull('service_id')->whereNotNull('other_service')))
            ->latest('id')->get();

        return view('ppat.invoices.index', ['role' => 'PPAT', 'dashboardRoute' => 'ppat.dashboard', 'orders' => $orders, 'workSheets' => collect()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $order = Order::with('processes')->findOrFail($data['order_id']);
        abort_unless($this->isPpatOrder($order), 404);
        if (Invoice::where('order_id', $order->id)->exists()) {
            throw ValidationException::withMessages(['order_id' => 'Pemesanan ini sudah memiliki invoice.']);
        }
        $invoiceFields = $this->invoiceFields($data, $order);
        $items = $this->invoiceLineItems($data['items'], $invoiceFields['transaction_type'], $invoiceFields['transaction_value']);

        $invoice = DB::transaction(function () use ($data, $order, $invoiceFields, $items) {
            $invoice = Invoice::create($invoiceFields + [
                'order_id' => $order->id,
                'billing_order_id' => $order->id,
                'invoice_number' => $this->newInvoiceNumber(),
            ]);
            $this->replaceItems($invoice, $items);

            return $invoice;
        });

        return response()->json(['message' => 'Invoice untuk Pemesanan berhasil dibuat.', 'id' => $invoice->id]);
    }

    public function update(Request $request, Invoice $invoice): JsonResponse
    {
        $data = $this->validated($request, $invoice);
        $order = Order::with('processes')->findOrFail($data['order_id']);
        abort_unless($this->isPpatOrder($order), 404);
        $invoiceFields = $this->invoiceFields($data, $order);
        $items = $this->invoiceLineItems($data['items'], $invoiceFields['transaction_type'], $invoiceFields['transaction_value']);
        $newTotal = $invoiceFields['total_amount'];
        abort_if($invoice->payments()->sum('amount') > $newTotal, 422, 'Total invoice tidak boleh lebih kecil dari pembayaran yang sudah dicatat.');

        DB::transaction(function () use ($invoice, $data, $order, $invoiceFields, $items) {
            $invoice->update(array_merge($invoiceFields, [
                'order_id' => $order->id,
                'billing_order_id' => $invoice->billing_order_id,
                'work_sheet_id' => $invoice->work_sheet_id,
                'order_process_id' => $invoice->order_process_id,
            ]));
            $this->replaceItems($invoice, $items);
        });

        return response()->json(['message' => 'Invoice berhasil diperbarui.']);
    }

    public function addPayment(Request $request, Invoice $invoice): JsonResponse
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $invoice->load('payments');
        abort_if($invoice->payments->sum('amount') + $data['amount'] > $invoice->total_amount, 422, 'Jumlah pembayaran melebihi sisa tagihan.');
        $invoice->payments()->create($data + ['recorded_by' => $request->user()->id]);

        return response()->json(['message' => 'Pembayaran berhasil dicatat.']);
    }

    public function download(Invoice $invoice, PpatInvoiceDocument $document)
    {
        $invoice->load(['order', 'orderProcess', 'workSheet.service', 'items', 'payments']);
        abort_unless($invoice->billing_order_id || $invoice->orderProcess || ($invoice->work_sheet_id && $invoice->workSheet && $this->isPpatSheet($invoice->workSheet)), 404);

        return response()->download($document->generate($invoice), $document->filename($invoice))->deleteFileAfterSend(true);
    }

    public function destroy(Invoice $invoice): JsonResponse
    {
        $invoice->delete();

        return response()->json(['message' => 'Invoice berhasil dihapus.']);
    }

    private function validated(Request $request, ?Invoice $invoice = null): array
    {
        return $request->validate([
            'order_id' => ['required', 'integer', Rule::exists('orders', 'id'), $invoice ? Rule::in([$invoice->order_id]) : Rule::unique('invoices', 'billing_order_id')],
            'invoice_date' => ['required', 'date'],
            'land_njop_rate' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'building_njop_rate' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'land_area' => ['required', 'integer', 'min:0', 'max:999999999'],
            'building_area' => ['required', 'integer', 'min:0', 'max:999999999'],
            'transaction_multiplier' => ['required', Rule::in([1, 2, '1', '2'])],
            'rounding_increment' => ['nullable', 'integer', Rule::in([100000, 500000, 1000000, 5000000, 10000000])],
            'transaction_value_override' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'transaction_type' => ['required', Rule::in(['jual_beli', 'waris', 'lainnya'])],
            'items' => ['required', 'array', 'min:1', 'max:52'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.payer' => ['required', Rule::in(['penjual', 'pembeli', 'lainnya'])],
        ]);
    }

    private function invoiceFields(array $data, Order $order): array
    {
        $land = (int) $data['land_area'];
        $building = (int) $data['building_area'];
        $landRate = (int) ($data['land_njop_rate'] ?? 0);
        $buildingRate = (int) ($data['building_njop_rate'] ?? 0);
        $multiplier = (int) $data['transaction_multiplier'];
        $calculatedValue = $this->calculateTransactionValue($landRate, $land, $buildingRate, $building, $multiplier);
        $transactionValue = isset($data['transaction_value_override'])
            ? (int) $data['transaction_value_override']
            : $this->invoiceTransactionValue($calculatedValue, isset($data['rounding_increment']) ? (int) $data['rounding_increment'] : null);
        $items = $this->calculateItems($this->invoiceLineItems($data['items'], $data['transaction_type'], $transactionValue));
        $taxes = $this->calculateTaxes($data['transaction_type'], $transactionValue);

        return [
            'work_sheet_id' => null,
            'invoice_date' => $data['invoice_date'],
            'seller_name' => $order->seller_name,
            'buyer_name' => $order->buyer_name,
            'transaction_name' => $order->processes->pluck('name_snapshot')->filter()->unique()->implode(', '),
            'certificate_number' => $order?->object_location,
            'land_area' => $land,
            'building_area' => $building,
            'land_njop_rate' => $landRate,
            'building_njop_rate' => $buildingRate,
            'rounding_increment' => isset($data['transaction_value_override']) ? null : ($data['rounding_increment'] ?? null),
            'transaction_value' => $transactionValue,
            'transaction_value_override' => $data['transaction_value_override'] ?? null,
            'transaction_multiplier' => $multiplier,
            'transaction_type' => $data['transaction_type'],
            'service_fee' => collect($items)->where('rate', null)->sum('amount'),
            'pph_base' => $taxes['pph_base'], 'pph_rate' => $taxes['pph_rate'], 'pph_amount' => $taxes['pph_amount'],
            'bphtb_base' => $taxes['bphtb_base'], 'bphtb_rate' => $taxes['bphtb_rate'], 'bphtb_amount' => $taxes['bphtb_amount'],
            'other_costs' => 0,
            'total_amount' => collect($items)->sum('amount'),
            'notes' => $order?->internal_notes,
        ];
    }

    private function calculateTransactionValue(int $landRate, int $landArea, int $buildingRate, int $buildingArea, int $multiplier): int
    {
        return ($landRate * $landArea + $buildingRate * $buildingArea) * $multiplier;
    }

    private function invoiceTransactionValue(int $value, ?int $increment): int
    {
        if (! $increment || $value <= 0) {
            return $value;
        }

        return (int) (ceil($value / $increment) * $increment);
    }

    private function calculateItems(array $items): array
    {
        return collect($items)->map(function (array $item, int $position) {
            $price = (int) $item['price'];
            $rate = isset($item['rate']) && $item['rate'] !== '' ? (float) $item['rate'] : null;

            return ['position' => $position, 'description' => $item['description'], 'price' => $price, 'rate' => $rate,
                'amount' => $rate === null ? $price : (int) round($price * $rate / 100), 'payer' => $item['payer']];
        })->all();
    }

    private function invoiceLineItems(array $items, string $transactionType, int $transactionValue): array
    {
        if ($transactionType !== 'jual_beli') {
            return $items;
        }

        $items = collect($items)->reject(fn (array $item) => in_array($item['description'] ?? '', [
            'PPh (Pajak Penjual)', 'BPHTB (Pajak Pembeli)',
        ], true))->values()->all();
        $taxes = $this->calculateTaxes($transactionType, $transactionValue);

        $items[] = ['description' => 'PPh (Pajak Penjual)', 'price' => $taxes['pph_base'], 'rate' => $taxes['pph_rate'], 'payer' => 'penjual'];
        $items[] = ['description' => 'BPHTB (Pajak Pembeli)', 'price' => $taxes['bphtb_base'], 'rate' => $taxes['bphtb_rate'], 'payer' => 'pembeli'];

        return $items;
    }

    private function calculateTaxes(string $transactionType, int $transactionValue): array
    {
        if ($transactionType !== 'jual_beli') {
            return ['pph_base' => 0, 'pph_rate' => 0, 'pph_amount' => 0, 'bphtb_base' => 0, 'bphtb_rate' => 0, 'bphtb_amount' => 0];
        }

        $pphBase = $transactionValue;
        $bphtbBase = max(0, $transactionValue - 80_000_000);

        return [
            'pph_base' => $pphBase,
            'pph_rate' => 2.5,
            'pph_amount' => (int) round($pphBase * 2.5 / 100),
            'bphtb_base' => $bphtbBase,
            'bphtb_rate' => 5,
            'bphtb_amount' => (int) round($bphtbBase * 5 / 100),
        ];
    }

    private function replaceItems(Invoice $invoice, array $items): void
    {
        $invoice->items()->delete();
        $invoice->items()->createMany($this->calculateItems($items));
    }

    private function newInvoiceNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Invoice::where('invoice_number', $number)->exists());

        return $number;
    }

    private function isPpatSheet(WorkSheet $sheet): bool
    {
        return $sheet->service?->service_type === 'PPAT'
            || ($sheet->service_id === null && ($sheet->order?->service?->service_type === 'PPAT' || filled($sheet->order?->other_service)));
    }

    private function isPpatOrder(Order $order): bool
    {
        return $order->services->contains(fn ($service) => $service->service_type === 'PPAT')
            || $order->service?->service_type === 'PPAT'
            || ($order->service_id === null && filled($order->other_service));
    }

    private function orderProcessTypes(?Order $order): string
    {
        return $order?->processes->pluck('process_type')->filter()->unique()->implode(', ') ?: '-';
    }

}
