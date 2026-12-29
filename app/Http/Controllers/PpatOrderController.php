<?php

namespace App\Http\Controllers;

use App\Models\ClientProfile;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\OrderProcess;
use App\Models\Service;
use App\Services\PpatReceiptDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PpatOrderController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Order::query()
            ->where(function ($query) {
                $query->whereHas('service', fn ($service) => $service->where('service_type', 'PPAT'))
                    ->orWhere(fn ($custom) => $custom->whereNull('service_id')->whereNotNull('other_service'));
            })
            ->with(['services:id,name,code', 'processes.service:id,service_type', 'workSheets:id,order_id,order_process_id,service_name_snapshot', 'workSheets.orderProcess:id,process_type', 'files:id,order_id,label,original_name'])
            ->withCount('invoices')
            ->withCount('files');

        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('status_control', fn (Order $order) => view('ppat.orders.status', compact('order'))->render())
                ->addColumn('service_ids', fn (Order $order) => $order->services->pluck('id')->all())
                ->addColumn('processes_display', fn (Order $order) => $this->processesDisplay($order))
                ->addColumn('processes_data', fn (Order $order) => $order->processes->map(fn (OrderProcess $process) => [
                    'process_type' => $process->process_type,
                    'name' => $process->name_snapshot,
                    'service_id' => $process->service_id,
                ])->values()->all())
                ->addColumn('order_files', fn (Order $order) => $order->files->map->only(['id', 'label', 'original_name'])->values()->all())
                ->addColumn('internal_notes', fn (Order $order) => $order->internal_notes)
                ->addColumn('work_sheet_control', fn (Order $order) => $this->workSheetControl($order))
                ->addColumn('actions', fn (Order $order) => view('ppat.orders.actions', compact('order'))->render())
                ->editColumn('created_at', fn (Order $order) => $order->created_at->format('d/m/Y'))
                ->rawColumns(['status_control', 'actions', 'processes_display', 'work_sheet_control'])
                ->toJson();
        }

        return view('ppat.orders.index', $this->context() + [
            'statuses' => Order::STATUSES,
            'services' => Service::query()->where('service_type', 'PPAT')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function enableWorkSheets(Order $order, string $processType): RedirectResponse
    {
        abort_unless($this->isPpatOrder($order), 404);
        abort_unless(in_array($processType, ['Akta', 'Non-Akta'], true), 404);

        if (! $order->invoices()->exists()) {
            throw ValidationException::withMessages(['order' => 'Buat Invoice terlebih dahulu sebelum menambahkan proses ke Lembar Kerja.']);
        }

        $processes = $order->processes()->with('service')
            ->where('process_type', $processType)
            ->when($processType === 'Akta', fn ($query) => $query->whereHas('service', fn ($service) => $service->where('service_type', 'PPAT')))
            ->when($processType === 'Non-Akta', fn ($query) => $query->whereNull('service_id'))
            ->get();
        abort_if($processes->isEmpty(), 404);

        DB::transaction(function () use ($order, $processes, $processType) {
            foreach ($processes as $process) {
                $process->update(['book_entry_enabled' => true]);
                if ($process->workSheet()->exists()) {
                    continue;
                }

                $isAjb = $processType === 'Akta' && $this->nameIsAjb($process->name_snapshot);
                $process->workSheet()->create([
                    'order_id' => $order->id,
                    'service_id' => $process->service_id,
                    'service_name_snapshot' => $process->name_snapshot,
                    'parties' => $isAjb ? array_values(array_filter([
                        filled($order->seller_name) ? ['people' => [['name' => $order->seller_name]]] : null,
                        filled($order->buyer_name) ? ['people' => [['name' => $order->buyer_name]]] : null,
                    ])) : null,
                    'completion_status' => 'Belum lengkap',
                ]);
            }
        });

        return back()->with('success', 'Proses '.$processType.' berhasil ditambahkan ke Lembar Kerja.');
    }

    public function create(): View
    {
        return view('ppat.orders.create', $this->context() + [
            'services' => Service::query()->where('service_type', 'PPAT')->orderBy('name')->get(['id', 'code', 'name']),
            'nonAktaRequestTypes' => OrderProcess::NON_AKTA_REQUEST_TYPES,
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
        $this->normalizeOptionalClientEmail($request);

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
            'seller_name' => ['nullable', 'string', 'max:255'],
            'buyer_name' => ['nullable', 'string', 'max:255'],
            'has_other_process' => ['nullable', 'boolean'],
            'services' => ['nullable', 'required_without:extra_processes', 'array', 'min:1'],
            'services.*' => ['required', 'integer', 'distinct', Rule::exists('services', 'id')->where(fn ($query) => $query->where('service_type', 'PPAT'))],
            'extra_processes' => ['nullable', 'required_if:has_other_process,1', 'array', 'min:1', 'max:20'],
            'extra_processes.*.process_type' => ['required', Rule::in(['Akta', 'Non-Akta'])],
            'extra_processes.*.value' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'object_location' => ['nullable', 'string', 'max:5000'],
            'related_parties' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'files' => ['sometimes', 'array', 'max:20'],
            'files.*.label' => ['required_with:files.*.file', 'string', 'max:255'],
            'files.*.file' => ['required_with:files.*.label', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'services.required_without' => 'Pilih minimal satu jenis akta atau tambahkan proses lainnya.',
            'services.min' => 'Pilih minimal satu jenis akta.',
            'extra_processes.*.process_type.required' => 'Pilih tipe untuk setiap proses tambahan.',
            'extra_processes.*.process_type.in' => 'Tipe proses tambahan tidak valid.',
            'extra_processes.*.value.required' => 'Lengkapi nama jenis akta atau jenis permohonan.',
            'services.*.exists' => 'Jenis akta yang dipilih tidak tersedia untuk PPAT.',
            'client.nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'files.*.file.mimes' => 'Berkas harus berformat PDF, DOC, atau DOCX.',
            'files.*.file.max' => 'Ukuran setiap berkas maksimal 10 MB.',
        ]);

        foreach ($validated['extra_processes'] ?? [] as $index => $process) {
            if ($process['process_type'] === 'Non-Akta' && ! in_array($process['value'], OrderProcess::NON_AKTA_REQUEST_TYPES, true)) {
                throw ValidationException::withMessages([
                    "extra_processes.{$index}.value" => 'Pilih jenis permohonan Non-Akta dari daftar.',
                ]);
            }
        }

        $services = $this->selectedServices($validated['services'] ?? []);
        $hasAjb = $this->servicesContainAjb($services);
        if ($hasAjb && (blank($validated['seller_name'] ?? null) || blank($validated['buyer_name'] ?? null))) {
            throw ValidationException::withMessages([
                'seller_name' => 'Nama penjual dan pembeli wajib diisi untuk pemesanan AJB.',
            ]);
        }
        $extraProcesses = $validated['extra_processes'] ?? [];
        $primaryService = $services->first();
        $extraNames = collect($extraProcesses)->pluck('value')->all();
        $serviceNameSnapshot = $this->serviceNameSnapshot($services, $extraNames);
        $legacyOtherService = $extraNames[0] ?? null;

        $order = DB::transaction(function () use ($request, $validated, $services, $extraProcesses, $legacyOtherService, $primaryService, $serviceNameSnapshot) {
            $client = $validated['client_mode'] === 'existing'
                ? ClientProfile::findOrFail($validated['client_profile_id'])
                : ClientProfile::create($validated['client']);

            $order = Order::create([
                'client_profile_id' => $client->id,
                'service_id' => $primaryService?->id,
                'other_service' => $legacyOtherService,
                'process_type' => 'Akta',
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
                'seller_name' => $this->servicesContainAjb($services) ? $validated['seller_name'] : null,
                'buyer_name' => $this->servicesContainAjb($services) ? $validated['buyer_name'] : null,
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

            foreach ($services as $service) {
                $this->createProcessAndWorkSheet($order, 'Akta', $service->id, $service->name, $service->code);
            }

            foreach ($extraProcesses as $process) {
                $this->createProcessAndWorkSheet($order, $process['process_type'], null, $process['value']);
            }

            $this->storeFiles($request, $order);

            return $order;
        });

        return redirect()->route('ppat.orders.show', $order)->with('success', 'Pemesanan berhasil disimpan.');
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $order->load(['client', 'service', 'services', 'processes']);
        abort_unless($this->isPpatOrder($order), 404);

        $this->normalizeOptionalClientEmail($request);

        $validated = $request->validate([
            'client.name' => ['required', 'string', 'max:255'],
            'client.nik' => ['nullable', 'digits:16'],
            'client.client_type' => ['required', Rule::in(['perorangan', 'badan_usaha', 'lembaga_non_ahu', 'individu', 'kuasa'])],
            'client.represented_party_name' => ['nullable', 'string', 'max:255'],
            'client.phone' => ['required', 'string', 'max:24'],
            'client.email' => ['nullable', 'email', 'max:255'],
            'client.address' => ['required', 'string', 'max:5000'],
            'seller_name' => ['nullable', 'string', 'max:255'],
            'buyer_name' => ['nullable', 'string', 'max:255'],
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

        $hasAjb = $order->processes->contains(fn (OrderProcess $process) => $this->nameIsAjb($process->name_snapshot));
        if ($hasAjb && (blank($validated['seller_name'] ?? null) || blank($validated['buyer_name'] ?? null))) {
            throw ValidationException::withMessages([
                'seller_name' => 'Nama penjual dan pembeli wajib diisi untuk pemesanan AJB.',
            ]);
        }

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
                'seller_name' => $order->processes->contains(fn (OrderProcess $process) => $this->nameIsAjb($process->name_snapshot)) ? ($validated['seller_name'] ?? null) : null,
                'buyer_name' => $order->processes->contains(fn (OrderProcess $process) => $this->nameIsAjb($process->name_snapshot)) ? ($validated['buyer_name'] ?? null) : null,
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
        $order->load(['client', 'service', 'processes', 'creator:id,name', 'files']);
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

    public function updateRequirementsStatus(Request $request, Order $order): JsonResponse
    {
        $order->load(['service', 'services']);
        abort_unless($this->isPpatOrder($order), 404);

        $validated = $request->validate([
            'requirements_status' => ['required', Rule::in(['Lengkap', 'Belum lengkap'])],
        ]);

        $order->update(['requirements_status' => $validated['requirements_status']]);

        return response()->json([
            'message' => 'Status berkas persyaratan berhasil diperbarui.',
            'requirements_status' => $order->requirements_status,
        ]);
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

    public function updateFile(Request $request, OrderFile $orderFile): JsonResponse
    {
        $orderFile->load('order.service');
        abort_unless($orderFile->order && $this->isPpatOrder($orderFile->order), 404);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'original_name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (strpbrk($value, '/\\:*?"<>|') !== false) {
                    $fail('Nama file tidak boleh berisi karakter pemisah path atau karakter khusus.');
                }
            }],
        ]);

        if (strtolower(pathinfo($validated['original_name'], PATHINFO_EXTENSION)) !== strtolower(pathinfo($orderFile->original_name, PATHINFO_EXTENSION))) {
            throw ValidationException::withMessages(['original_name' => 'Ekstensi file harus tetap sama dengan file yang diunggah.']);
        }

        $orderFile->update([
            'label' => trim($validated['label']),
            'original_name' => trim($validated['original_name']),
        ]);

        return response()->json(['message' => 'Nama berkas berhasil diperbarui.', 'label' => $orderFile->label, 'original_name' => $orderFile->original_name]);
    }

    public function destroyFile(OrderFile $orderFile): JsonResponse
    {
        $orderFile->load('order.service');
        abort_unless($orderFile->order && $this->isPpatOrder($orderFile->order), 404);

        $path = $orderFile->path;
        $orderFile->delete();
        Storage::disk('local')->delete($path);

        return response()->json(['message' => 'Berkas pemesanan berhasil dihapus.']);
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

    private function normalizeOptionalClientEmail(Request $request): void
    {
        $email = $request->input('client.email');
        if (is_string($email) && trim($email) === '-') {
            $client = (array) $request->input('client', []);
            $client['email'] = null;
            $request->merge(['client' => $client]);
        }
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

    private function serviceNameSnapshot(Collection $services, array $extraNames): string
    {
        $names = array_merge($services->pluck('name')->all(), $extraNames);

        return implode(', ', array_values(array_unique($names)));
    }

    private function processesDisplay(Order $order): string
    {
        if ($order->processes->isEmpty()) {
            return e($order->service_name_snapshot ?: $order->other_service ?: '-');
        }

        return $order->processes->map(fn (OrderProcess $process) => sprintf(
            '<span class="badge badge-light border mr-1">%s</span> %s',
            e($process->process_type),
            e($process->name_snapshot),
        ))->implode('<br>');
    }

    private function workSheetControl(Order $order): string
    {
        $processes = $order->processes->filter(function (OrderProcess $process) {
            if ($process->process_type === 'Akta') {
                return $process->service?->service_type === 'PPAT';
            }

            return $process->process_type === 'Non-Akta' && $process->service_id === null;
        });
        if ($processes->isEmpty()) {
            return '<span class="text-muted">-</span>';
        }
        if ((int) $order->invoices_count === 0) {
            return '<span class="badge badge-secondary">Menunggu Invoice</span>';
        }

        $buttons = [];
        foreach (['Akta', 'Non-Akta'] as $type) {
            $group = $processes->where('process_type', $type);
            if ($group->isEmpty()) {
                continue;
            }

            $sheets = $order->workSheets->whereIn('order_process_id', $group->pluck('id'));
            $ready = $group->every(fn (OrderProcess $process) => $process->book_entry_enabled)
                && $sheets->count() === $group->count();

            if (! $ready) {
                $buttons[] = '<form method="POST" action="'.e(route('ppat.orders.work-sheets.enable', ['order' => $order->id, 'processType' => $type])).'">'
                    .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                    .'<button type="submit" class="btn btn-sm btn-outline-primary ppat-work-sheet-button"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Buat '.$type.'</button></form>';

                continue;
            }

            $target = $sheets->count() === 1
                ? route('ppat.work-sheets.edit', ['workSheet' => $sheets->first()->id, 'process_type' => $type])
                : route('ppat.work-sheets.index', ['process_type' => $type, 'order_id' => $order->id]);
            $buttons[] = '<a href="'.e($target).'" class="btn btn-sm btn-primary ppat-work-sheet-button"><i class="fas fa-pen mr-1" aria-hidden="true"></i>Lengkapi '.$type.'</a>';
        }

        return '<div class="ppat-work-sheet-actions">'.implode('', $buttons).'</div>';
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

    private function createProcessAndWorkSheet(Order $order, string $type, ?int $serviceId, string $name, ?string $code = null): void
    {
        $process = $order->processes()->create([
            'process_type' => $type,
            'service_id' => $serviceId,
            'name_snapshot' => $name,
            'code_snapshot' => $code,
        ]);

        $isAjb = $type === 'Akta' && $this->nameIsAjb($name);
        $order->workSheets()->create([
            'order_process_id' => $process->id,
            'service_id' => $serviceId,
            'service_name_snapshot' => $name,
            'parties' => $isAjb ? array_values(array_filter([
                filled($order->seller_name) ? ['people' => [['name' => $order->seller_name]]] : null,
                filled($order->buyer_name) ? ['people' => [['name' => $order->buyer_name]]] : null,
            ])) : null,
            'completion_status' => 'Belum lengkap',
        ]);
    }

    private function servicesContainAjb(Collection $services): bool
    {
        return $services->contains(fn (Service $service) => $this->nameIsAjb($service->name) || $this->nameIsAjb($service->code));
    }

    private function nameIsAjb(?string $name): bool
    {
        return $name !== null && preg_match('/\bAJB\b|AKTA\s+JUAL\s+BELI/i', $name) === 1;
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
