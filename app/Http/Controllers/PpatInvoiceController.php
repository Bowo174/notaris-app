<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoicePayment;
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
        $query = Invoice::query()->with(['order', 'workSheet.service', 'items', 'payments'])->whereNotNull('work_sheet_id')
            ->whereHas('workSheet', fn (Builder $sheet) => $sheet->whereHas('service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhere(fn (Builder $custom) => $custom->whereNull('service_id')->whereHas('order', fn (Builder $order) => $order->whereHas('service', fn (Builder $service) => $service->where('service_type', 'PPAT')))))
            ->latest('invoices.id');
        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('order_code', fn (Invoice $invoice) => $invoice->order?->order_code ?? '-')
                ->addColumn('client_name', fn (Invoice $invoice) => $invoice->order?->client_name_snapshot ?? '-')
                ->addColumn('service_name', fn (Invoice $invoice) => $invoice->workSheet?->service_name_snapshot ?? '-')
                ->addColumn('paid_amount', fn (Invoice $invoice) => $invoice->payments->sum('amount'))
                ->addColumn('remaining_amount', fn (Invoice $invoice) => max(0, $invoice->total_amount - $invoice->payments->sum('amount')))
                ->addColumn('actions', fn (Invoice $invoice) => view('ppat.invoices.actions', compact('invoice'))->render())
                ->rawColumns(['actions'])
                ->toJson();
        }

        $workSheets = WorkSheet::query()->with(['order', 'service', 'invoice'])
            ->where(fn (Builder $q) => $q->whereHas('service', fn (Builder $s) => $s->where('service_type', 'PPAT'))
                ->orWhere(fn (Builder $other) => $other->whereNull('service_id')->whereHas('order', fn (Builder $o) => $o->whereHas('service', fn (Builder $s) => $s->where('service_type', 'PPAT')))))
            ->latest('id')->get();
        $workSheets->each(fn (WorkSheet $sheet) => $sheet->setAttribute('invoice_parties', $this->invoiceParties($sheet)));

        return view('ppat.invoices.index', ['role' => 'PPAT', 'dashboardRoute' => 'ppat.dashboard', 'workSheets' => $workSheets]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $sheet = WorkSheet::with(['order', 'service'])->findOrFail($data['work_sheet_id']);
        abort_unless($this->isPpatSheet($sheet), 404);
        $this->assertInvoiceParties($sheet, $data);

        $invoice = DB::transaction(function () use ($data, $sheet) {
            $invoice = Invoice::create($this->invoiceFields($data, $sheet) + [
                'order_id' => $sheet->order_id,
                'invoice_number' => $this->newInvoiceNumber(),
            ]);
            $this->replaceItems($invoice, $data['items']);
            return $invoice;
        });

        return response()->json(['message' => 'Invoice per jenis akta berhasil dibuat.', 'id' => $invoice->id]);
    }

    public function update(Request $request, Invoice $invoice): JsonResponse
    {
        $data = $this->validated($request, $invoice);
        $sheet = WorkSheet::with(['order', 'service'])->findOrFail($invoice->work_sheet_id);
        abort_unless($this->isPpatSheet($sheet), 404);
        $this->assertInvoiceParties($sheet, $data);
        $newTotal = array_sum(array_column($this->calculateItems($data['items']), 'amount'));
        abort_if($invoice->payments()->sum('amount') > $newTotal, 422, 'Total invoice tidak boleh lebih kecil dari pembayaran yang sudah dicatat.');

        DB::transaction(function () use ($invoice, $data, $sheet) {
            $invoice->update($this->invoiceFields($data, $sheet));
            $this->replaceItems($invoice, $data['items']);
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
        $invoice->load(['order', 'workSheet.service', 'items', 'payments']);
        abort_unless($invoice->work_sheet_id && $invoice->workSheet && $this->isPpatSheet($invoice->workSheet), 404);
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
            'work_sheet_id' => ['required', 'integer', Rule::exists('work_sheets', 'id'), Rule::unique('invoices', 'work_sheet_id')->ignore($invoice?->id)],
            'invoice_date' => ['required', 'date'],
            'seller_name' => ['required', 'string', 'max:255'],
            'buyer_name' => ['required', 'string', 'max:255'],
            'land_njop_rate' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'building_njop_rate' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.payer' => ['required', Rule::in(['penjual', 'pembeli', 'lainnya'])],
        ]);
    }

    private function invoiceFields(array $data, WorkSheet $sheet): array
    {
        $land = $this->numericArea($sheet->land_area);
        $building = $this->numericArea($sheet->building_area);
        $landRate = (int) ($data['land_njop_rate'] ?? 0);
        $buildingRate = (int) ($data['building_njop_rate'] ?? 0);
        $items = $this->calculateItems($data['items']);

        return [
            'work_sheet_id' => $sheet->id,
            'invoice_date' => $data['invoice_date'],
            'seller_name' => $data['seller_name'],
            'buyer_name' => $data['buyer_name'],
            'transaction_name' => $sheet->service_name_snapshot,
            'certificate_number' => $sheet->certificate_details,
            'land_area' => $land,
            'building_area' => $building,
            'land_njop_rate' => $landRate,
            'building_njop_rate' => $buildingRate,
            'transaction_value' => $this->numericWorksheetValue($sheet->transaction_value),
            'service_fee' => collect($items)->where('rate', null)->sum('amount'),
            'pph_base' => 0, 'pph_rate' => 0, 'pph_amount' => 0,
            'bphtb_base' => 0, 'bphtb_rate' => 0, 'bphtb_amount' => 0,
            'other_costs' => 0,
            'total_amount' => collect($items)->sum('amount'),
            'notes' => $sheet->order?->internal_notes,
        ];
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

    private function replaceItems(Invoice $invoice, array $items): void
    {
        $invoice->items()->delete();
        $invoice->items()->createMany($this->calculateItems($items));
    }

    private function newInvoiceNumber(): string
    {
        do { $number = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)); }
        while (Invoice::where('invoice_number', $number)->exists());
        return $number;
    }

    private function isPpatSheet(WorkSheet $sheet): bool
    {
        return $sheet->service?->service_type === 'PPAT'
            || ($sheet->service_id === null && ($sheet->order?->service?->service_type === 'PPAT' || filled($sheet->order?->other_service)));
    }

    private function invoiceParties(WorkSheet $sheet): array
    {
        $groups = $sheet->parties ?: [$sheet->party_one, $sheet->party_two];
        $result = [];
        foreach (array_values($groups) as $groupIndex => $group) {
            $people = $group['people'] ?? [$group];
            foreach ($people as $person) {
                $name = trim((string) ($person['name'] ?? ''));
                if ($name !== '') $result[] = ['name' => $name, 'group' => $groupIndex + 1];
            }
        }
        return $result;
    }

    private function assertInvoiceParties(WorkSheet $sheet, array $data): void
    {
        $names = collect($this->invoiceParties($sheet))->pluck('name');
        if (! $names->contains($data['seller_name']) || ! $names->contains($data['buyer_name'])) {
            throw ValidationException::withMessages(['seller_name' => 'Pilih penjual dan pembeli dari data Para Pihak di Lembar Kerja.']);
        }
    }

    private function numericWorksheetValue(mixed $value): int
    {
        return (int) preg_replace('/\D+/', '', (string) $value);
    }

    private function numericArea(mixed $value): int
    {
        return preg_match('/\d+/', (string) $value, $matches) ? (int) $matches[0] : 0;
    }
}
