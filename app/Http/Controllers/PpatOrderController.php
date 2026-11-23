<?php

namespace App\Http\Controllers;

use App\Models\ClientProfile;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\Service;
use App\Models\WorkSheet;
use App\Services\PpatReceiptDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PpatOrderController extends Controller
{
    private const NON_AKTA_REQUEST_TYPES = [
        'Pengukuran',
        'Konversi / Pendaftaran Hak',
        'Pendaftaran Hak Milik Sarusun',
        'Pendaftaran Tanah Wakaf',
        'Pendaftaran Pemindahan Hak',
        'Pendaftaran Perubahan Hak',
        'Pemecahan / Penggabungan Hak',
        'Pendaftaran Hak Tanggungan',
        'Roya atas Hak Tanggungan',
        'Penerbitan Sertipikat Pengganti',
        'Surat Keterangan Pendaftaran Tanah',
        'Pengecekan Sertipikat',
        'Pencatatan',
        'Surat Keterangan Perubahan Penggunaan Tanah',
        'Pendaftaran Penataan Batas / Ganti Blanko',
    ];

    public function index(Request $request): View|JsonResponse
    {
        $query = Order::query()
            ->where(function ($query) {
                $query->whereHas('service', fn ($service) => $service->where('service_type', 'PPAT'))
                    ->orWhere(fn ($custom) => $custom->whereNull('service_id')->whereNotNull('other_service'));
            })
            ->with(['services:id,name,code', 'files:id,order_id,label,original_name'])
            ->withCount('files');

        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('status_control', fn (Order $order) => view('ppat.orders.status', compact('order'))->render())
                ->addColumn('service_ids', fn (Order $order) => $order->services->pluck('id')->all())
                ->addColumn('order_files', fn (Order $order) => $order->files->map->only(['id', 'label', 'original_name'])->values()->all())
                ->addColumn('internal_notes', fn (Order $order) => $order->internal_notes)
                ->addColumn('actions', fn (Order $order) => view('ppat.orders.actions', compact('order'))->render())
                ->editColumn('created_at', fn (Order $order) => $order->created_at->format('d/m/Y'))
                ->rawColumns(['status_control', 'actions'])
                ->toJson();
        }

        return view('ppat.orders.index', $this->context() + [
            'statuses' => Order::STATUSES,
            'services' => Service::query()->where('service_type', 'PPAT')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('ppat.orders.create', $this->context() + [
            'services' => Service::query()->where('service_type', 'PPAT')->orderBy('name')->get(['id', 'code', 'name']),
            'nonAktaRequestTypes' => self::NON_AKTA_REQUEST_TYPES,
            'selectedClient' => old('client_profile_id')
                ? ClientProfile::find(old('client_profile_id'))
                : null,
        ]);
    }

    public function searchClients(Request $request)
    {
        $term = trim($request->string('q')->toString());
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        return ClientProfile::query()
            ->where(fn ($query) => $query->where('name', 'like', "%{$term}%")
                ->orWhere('nik', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%"))
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name', 'nik', 'client_type', 'phone'])
            ->map(fn (ClientProfile $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'nik' => $client->nik,
                'type' => $client->client_type,
                'phone' => $client->phone,
            ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_mode' => ['required', Rule::in(['existing', 'new'])],
            'client_profile_id' => ['nullable', 'required_if:client_mode,existing', 'exists:client_profiles,id'],
            'client.name' => ['required_if:client_mode,new', 'nullable', 'string', 'max:255'],
            'client.nik' => ['nullable', 'digits:16'],
            'client.client_type' => ['required_if:client_mode,new', 'nullable', Rule::in(['perorangan', 'badan_usaha', 'lembaga_non_ahu', 'individu', 'kuasa'])],
            'client.represented_party_name' => ['nullable', 'required_if:client.client_type,kuasa', 'string', 'max:255'],
            'client.phone' => ['required_if:client_mode,new', 'nullable', 'string', 'max:24'],
            'client.email' => ['nullable', 'email', 'max:255'],
            'client.address' => ['required_if:client_mode,new', 'nullable', 'string', 'max:5000'],
            'has_other_process' => ['nullable', 'boolean'],
            'process_type' => ['nullable', 'required_if:has_other_process,1', 'prohibited_unless:has_other_process,1', Rule::in(['Akta', 'Non-Akta'])],
            'services' => ['nullable', 'required_without_all:other_service,process_request', 'prohibited_if:process_type,Non-Akta', 'array', 'min:1'],
            'services.*' => ['required', 'integer', 'distinct', Rule::exists('services', 'id')->where(fn ($query) => $query->where('service_type', 'PPAT'))],
            'other_service' => ['nullable', 'required_if:process_type,Akta', 'prohibited_if:process_type,Non-Akta', 'string', 'max:255'],
            'process_request' => ['required_if:process_type,Non-Akta', 'prohibited_if:process_type,Akta', Rule::in(self::NON_AKTA_REQUEST_TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'object_location' => ['nullable', 'string', 'max:5000'],
            'related_parties' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'files' => ['sometimes', 'array', 'max:20'],
            'files.*.label' => ['required_with:files.*.file', 'string', 'max:255'],
            'files.*.file' => ['required_with:files.*.label', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'services.required_without_all' => 'Pilih minimal satu jenis akta atau lengkapi proses lainnya.',
            'services.min' => 'Pilih minimal satu jenis akta.',
            'services.prohibited_if' => 'Pilihan jenis akta standar tidak dapat digabung dengan proses Non-Akta.',
            'process_request.required_if' => 'Pilih jenis permohonan Non-Akta.',
            'process_request.in' => 'Jenis permohonan Non-Akta tidak valid.',
            'other_service.required_if' => 'Isi jenis akta lainnya.',
            'services.*.exists' => 'Jenis akta yang dipilih tidak tersedia untuk PPAT.',
            'client.nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'files.*.file.mimes' => 'Berkas harus berformat PDF, DOC, atau DOCX.',
            'files.*.file.max' => 'Ukuran setiap berkas maksimal 10 MB.',
        ]);

        $processType = $validated['process_type'] ?? 'Akta';
        $services = $this->selectedServices($validated['services'] ?? []);
        $otherService = $processType === 'Non-Akta'
            ? $validated['process_request']
            : ($validated['other_service'] ?? null);
        $primaryService = $services->first();
        $serviceNameSnapshot = $this->serviceNameSnapshot($services, $otherService);

        $order = DB::transaction(function () use ($request, $validated, $services, $otherService, $processType, $primaryService, $serviceNameSnapshot) {
            $client = $validated['client_mode'] === 'existing'
                ? ClientProfile::findOrFail($validated['client_profile_id'])
                : ClientProfile::create($validated['client']);

            $order = Order::create([
                'client_profile_id' => $client->id,
                'service_id' => $primaryService?->id,
                'other_service' => $otherService,
                'process_type' => $processType,
                'created_by' => $request->user()->id,
                'service_code_snapshot' => $primaryService?->code,
                'service_name_snapshot' => $serviceNameSnapshot,
                'client_name_snapshot' => $client->name,
                'client_nik_snapshot' => $client->nik,
                'client_type_snapshot' => $client->client_type,
                'represented_party_snapshot' => $client->represented_party_name,
                'client_phone_snapshot' => $client->phone,
                'client_email_snapshot' => $client->email,
                'client_address_snapshot' => $client->address,
                'status' => 'Konsultasi',
                'title' => $validated['title'],
                'object_location' => $validated['object_location'] ?? null,
                'related_parties' => $validated['related_parties'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? null,
            ]);
            $order->update([
                'order_code' => sprintf('PHB-%s-%05d', $order->created_at->format('dmY'), $order->id),
            ]);

            $order->services()->sync($this->servicePivotData($services));

            $this->syncWorkSheets($order, $services, $otherService);

            $this->storeFiles($request, $order);

            return $order;
        });

        return redirect()->route('ppat.orders.show', $order)->with('success', 'Pemesanan berhasil disimpan.');
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $order->load(['client', 'service', 'services']);
        abort_unless($this->isPpatOrder($order), 404);

        $validated = $request->validate([
            'client.name' => ['required', 'string', 'max:255'],
            'client.nik' => ['nullable', 'digits:16'],
            'client.client_type' => ['required', Rule::in(['perorangan', 'badan_usaha', 'lembaga_non_ahu', 'individu', 'kuasa'])],
            'client.represented_party_name' => ['nullable', 'string', 'max:255'],
            'client.phone' => ['required', 'string', 'max:24'],
            'client.email' => ['nullable', 'email', 'max:255'],
            'client.address' => ['required', 'string', 'max:5000'],
            'title' => ['required', 'string', 'max:255'],
            'object_location' => ['nullable', 'string', 'max:5000'],
            'related_parties' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'files' => ['sometimes', 'array', 'max:20'],
            'files.*.label' => ['required_with:files.*.file', 'string', 'max:255'],
            'files.*.file' => ['required_with:files.*.label', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'client.nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'files.*.file.mimes' => 'Berkas harus berformat PDF, DOC, atau DOCX.',
            'files.*.file.max' => 'Ukuran setiap berkas maksimal 10 MB.',
        ]);

        DB::transaction(function () use ($request, $order, $validated) {
            $client = $order->client;
            $client->update($validated['client']);

            $order->update([
                'client_name_snapshot' => $client->name,
                'client_nik_snapshot' => $client->nik,
                'client_type_snapshot' => $client->client_type,
                'represented_party_snapshot' => $client->represented_party_name,
                'client_phone_snapshot' => $client->phone,
                'client_email_snapshot' => $client->email,
                'client_address_snapshot' => $client->address,
                'title' => $validated['title'],
                'object_location' => $validated['object_location'] ?? null,
                'related_parties' => $validated['related_parties'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? null,
            ]);
            $this->storeFiles($request, $order);
        });

        return response()->json(['message' => 'Pemesanan berhasil diperbarui.']);
    }

    public function downloadReceipt(Order $order, PpatReceiptDocument $receiptDocument)
    {
        $order->load(['client', 'services', 'files', 'service']);
        abort_unless($this->isPpatOrder($order), 404);

        $path = $receiptDocument->generate($order);
        $filename = 'Tanda-Terima-'.(Str::slug($order->client_name_snapshot) ?: 'pemohon').'-'.now()->format('Y-m-d').'.docx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    public function destroy(Order $order): JsonResponse
    {
        $order->load(['service', 'files', 'workSheets.files']);
        abort_unless($this->isPpatOrder($order), 404);

        $paths = $order->files->pluck('path')
            ->merge($order->workSheets->flatMap(fn ($sheet) => $sheet->files->pluck('path')))
            ->filter()
            ->unique()
            ->values();

        DB::transaction(fn () => $order->delete());
        Storage::disk('local')->delete($paths->all());

        return response()->json(['message' => 'Pemesanan dan lembar kerja terkait berhasil dihapus.']);
    }

    public function show(Order $order): View
    {
        $order->load(['client', 'service', 'creator:id,name', 'files']);
        abort_unless($this->isPpatOrder($order), 404);

        return view('ppat.orders.show', $this->context() + [
            'order' => $order,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $order->load('service');
        abort_unless($this->isPpatOrder($order), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        $order->update(['status' => $validated['status']]);

        return back()->with('success', 'Status pemesanan berhasil diperbarui.');
    }

    public function previewFile(OrderFile $orderFile)
    {
        $orderFile->load('order.service');
        abort_unless($orderFile->order && $this->isPpatOrder($orderFile->order), 404);
        abort_unless(Storage::disk('local')->exists($orderFile->path), 404);
        $isPdf = strtolower(pathinfo($orderFile->original_name, PATHINFO_EXTENSION)) === 'pdf';

        return Storage::disk('local')->response($orderFile->path, $orderFile->original_name, [
            'Content-Type' => $orderFile->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], $isPdf ? 'inline' : 'attachment');
    }

    private function context(): array
    {
        return [
            'role' => 'PPAT',
            'workspaceRoute' => 'ppat',
            'dashboardRoute' => 'ppat.dashboard',
            'accessibleServices' => Service::query()->where('service_type', 'PPAT')->orderBy('name')->get(['id', 'code', 'name', 'service_type']),
        ];
    }

    private function isPpatOrder(Order $order): bool
    {
        return $order->service?->service_type === 'PPAT'
            || ($order->service_id === null && filled($order->other_service));
    }

    private function selectedServices(array $serviceIds): Collection
    {
        $services = Service::query()
            ->where('service_type', 'PPAT')
            ->whereIn('id', $serviceIds)
            ->get()
            ->keyBy('id');

        return collect($serviceIds)->map(fn ($id) => $services->get($id))->filter()->values();
    }

    private function serviceNameSnapshot(Collection $services, ?string $otherService): string
    {
        $names = $services->pluck('name')->all();
        if (filled($otherService) && ! in_array($otherService, $names, true)) {
            $names[] = $otherService;
        }

        return implode(', ', $names);
    }

    private function servicePivotData(Collection $services): array
    {
        return $services->mapWithKeys(fn (Service $service) => [
            $service->id => [
                'service_code_snapshot' => $service->code,
                'service_name_snapshot' => $service->name,
            ],
        ])->all();
    }

    private function syncWorkSheets(Order $order, Collection $services, ?string $otherService): void
    {
        $desired = $services->mapWithKeys(fn (Service $service) => [
            'service:'.$service->id => ['service_id' => $service->id, 'name' => $service->name],
        ]);
        if (filled($otherService)) {
            $desired->put('custom', ['service_id' => null, 'name' => $otherService]);
        }

        $sheets = $order->workSheets()->get();
        $existing = $sheets->keyBy(fn (WorkSheet $sheet) => $sheet->service_id === null
            ? 'custom'
            : 'service:'.$sheet->service_id);

        foreach ($desired as $key => $data) {
            $worksheet = $existing->get($key);
            if ($worksheet) {
                if ($worksheet->service_name_snapshot !== $data['name']) {
                    $worksheet->update(['service_name_snapshot' => $data['name']]);
                }

                continue;
            }

            $order->workSheets()->create([
                'service_id' => $data['service_id'],
                'service_name_snapshot' => $data['name'],
                'completion_status' => 'Belum lengkap',
            ]);
        }

        // Keep worksheets as historical records even if their service is later removed from the order.
    }

    private function storeFiles(Request $request, Order $order): void
    {
        foreach ($request->input('files', []) as $index => $fileInput) {
            $file = $request->file("files.{$index}.file");
            if (! $file) {
                continue;
            }

            $path = $file->store("order-files/{$order->id}", 'local');
            $order->files()->create([
                'label' => $fileInput['label'],
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }
}
