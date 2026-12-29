<?php

namespace App\Http\Controllers;

use App\Models\ClientProfile;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\OrderProcess;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class NotarisOrderController extends Controller
{
    private const PT_ACTIONS = ['Pendirian', 'Perubahan', 'Pembubaran', 'Akuisisi / Merger / Penggabungan'];

    private const PROCESS_ACTION_SERVICES = ['PT', 'CV', 'KOPERASI', 'PERKUMPULAN', 'YAYASAN', 'USAHA DAGANG'];

    public function index(Request $request): View|JsonResponse
    {
        $query = $this->notarisOrders()
            ->with('processes.service:id,name,service_type')
            ->withCount('invoices')
            ->latest('orders.id');

        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('client_display', fn (Order $order) => e($order->client_name_snapshot).'<div class="small text-muted">NPWP: '.e($order->client_npwp_snapshot ?: '-').'</div>')
                ->addColumn('processes_display', fn (Order $order) => $order->processes->map(fn (OrderProcess $process) => trim(($process->service?->name ?: $process->name_snapshot).($process->action_snapshot ? ' · '.$process->action_snapshot : '')))->implode(', '))
                ->addColumn('status_control', function (Order $order) {
                    $options = collect(Order::STATUSES)->map(fn ($status) => '<option value="'.e($status).'"'.($order->status === $status ? ' selected' : '').'>'.e($status).'</option>')->implode('');

                    return '<form method="POST" action="'.e(route('notaris.orders.status.update', $order)).'" class="d-flex align-items-center js-notaris-status-form" style="min-width:170px">'
                        .'<input type="hidden" name="_token" value="'.e(csrf_token()).'"><input type="hidden" name="_method" value="PATCH">'
                        .'<select name="status" class="form-control form-control-sm mr-1">'.$options.'</select>'
                        .'<button class="btn btn-sm btn-outline-primary" type="submit" title="Simpan status" aria-label="Simpan status"><i class="fas fa-save" aria-hidden="true"></i></button></form>';
                })
                ->addColumn('book_akta_control', function (Order $order) {
                    $aktaProcesses = $order->processes->filter(fn (OrderProcess $process) => $process->process_type === 'Akta'
                        && $process->service?->service_type === 'Notaris');
                    if ($aktaProcesses->isEmpty()) {
                        return '<span class="text-muted">-</span>';
                    }
                    if ($order->invoices_count === 0) {
                        return '<span class="badge badge-secondary">Menunggu Invoice</span>';
                    }
                    if ($aktaProcesses->every(fn (OrderProcess $process) => $process->book_entry_enabled)) {
                        return '<span class="badge badge-success">Sudah di Buku Akta</span>';
                    }

                    return '<form method="POST" action="'.e(route('notaris.orders.book-akta.store', $order)).'" class="d-inline js-add-order-to-book" data-order-code="'.e($order->order_code).'">'
                        .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                        .'<button class="btn btn-sm btn-outline-primary" type="submit"><i class="fas fa-book-medical mr-1" aria-hidden="true"></i>Tambah ke Buku Akta</button></form>';
                })
                ->addColumn('actions', fn (Order $order) => '<a class="btn btn-sm btn-outline-primary" href="'.e(route('notaris.orders.show', $order)).'" title="Lihat" aria-label="Lihat pemesanan"><i class="fas fa-eye" aria-hidden="true"></i></a> '
                    .'<a class="btn btn-sm btn-outline-primary" href="'.e(route('notaris.orders.edit', $order)).'" title="Edit" aria-label="Edit pemesanan"><i class="fas fa-pen" aria-hidden="true"></i></a> '
                    .'<form method="POST" action="'.e(route('notaris.orders.destroy', $order)).'" class="d-inline js-delete-notaris-order" data-order-code="'.e($order->order_code).'">'
                    .'<input type="hidden" name="_token" value="'.e(csrf_token()).'"><input type="hidden" name="_method" value="DELETE">'
                    .'<button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus" aria-label="Hapus pemesanan"><i class="fas fa-trash" aria-hidden="true"></i></button></form>')
                ->editColumn('created_at', fn (Order $order) => $order->created_at?->format('d/m/Y'))
                ->filterColumn('processes_display', function ($query, $keyword) {
                    $query->whereHas('processes', fn ($processes) => $processes->where(function ($process) use ($keyword) {
                        $process->where('name_snapshot', 'like', "%{$keyword}%")
                            ->orWhere('action_snapshot', 'like', "%{$keyword}%")
                            ->orWhereHas('service', fn ($service) => $service->where('name', 'like', "%{$keyword}%"));
                    }));
                })
                ->rawColumns(['client_display', 'status_control', 'book_akta_control', 'actions'])
                ->toJson();
        }

        return view('notaris.orders.index', [
            'accessibleServices' => $this->menuServices(),
        ]);
    }

    public function create(): View
    {
        return view('notaris.orders.create', [
            'services' => Service::query()->where('service_type', 'Notaris')->orderBy('name')->get(['id', 'code', 'name']),
            'ptActions' => self::PT_ACTIONS,
            'processActionServices' => self::PROCESS_ACTION_SERVICES,
            'accessibleServices' => $this->menuServices(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client.name' => ['required', 'string', 'max:255'],
            'client.nik' => ['nullable', 'digits:16'],
            'client.npwp' => ['nullable', 'string', 'max:32', 'regex:/^[0-9.\\-\\s]+$/'],
            'client.client_type' => ['required', Rule::in(['perorangan', 'badan_usaha', 'lembaga_non_ahu'])],
            'client.phone' => ['required', 'string', 'max:24'],
            'client.email' => ['nullable', 'email', 'max:255'],
            'client.address' => ['required', 'string', 'max:5000'],
            'title' => ['required', 'string', 'max:255'],
            'related_parties' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'processes' => ['required', 'array', 'min:1', 'max:20'],
            'processes.*.service_id' => ['required', 'integer', Rule::exists('services', 'id')->where(fn ($query) => $query->where('service_type', 'Notaris'))],
            'processes.*.action' => ['nullable', 'string', 'max:255'],
            'files' => ['sometimes', 'array', 'max:20'],
            'files.*.label' => ['required_with:files.*.file', 'string', 'max:255'],
            'files.*.file' => ['required_with:files.*.label', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'client.nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'processes.required' => 'Tambahkan minimal satu layanan/proses.',
            'processes.*.service_id.exists' => 'Layanan yang dipilih tidak tersedia untuk Notaris.',
            'files.*.file.mimes' => 'Berkas harus berformat PDF, DOC, atau DOCX.',
            'files.*.file.max' => 'Ukuran setiap berkas maksimal 10 MB.',
        ]);

        $services = Service::query()->where('service_type', 'Notaris')
            ->whereIn('id', collect($validated['processes'])->pluck('service_id')->unique())->get()->keyBy('id');
        foreach ($validated['processes'] as $index => $process) {
            $service = $services->get($process['service_id']);
            if ($service && $this->requiresProcessAction($service) && ! in_array($process['action'] ?? '', self::PT_ACTIONS, true)) {
                throw ValidationException::withMessages(["processes.{$index}.action" => 'Pilih proses yang tersedia untuk layanan/badan ini.']);
            }
        }

        $order = DB::transaction(function () use ($request, $validated, $services) {
            $client = ClientProfile::create($validated['client']);
            $first = $services->get($validated['processes'][0]['service_id']);
            $order = Order::create([
                'client_profile_id' => $client->id,
                'service_id' => $first->id,
                'created_by' => $request->user()->id,
                'client_name_snapshot' => $client->name,
                'client_nik_snapshot' => $client->nik,
                'client_npwp_snapshot' => $client->npwp,
                'client_type_snapshot' => $client->client_type,
                'client_phone_snapshot' => $client->phone,
                'client_email_snapshot' => $client->email,
                'client_address_snapshot' => $client->address,
                'service_code_snapshot' => $first->code,
                'service_name_snapshot' => $first->name,
                'process_type' => 'Akta',
                'title' => $validated['title'],
                'related_parties' => $validated['related_parties'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? null,
                'status' => 'Konsultasi',
            ]);
            $order->update(['order_code' => sprintf('NOT-%s-%05d', $order->created_at->format('dmY'), $order->id)]);

            $selectedIds = collect($validated['processes'])->pluck('service_id')->unique();
            $order->services()->sync($services->only($selectedIds->all())->mapWithKeys(fn (Service $service) => [
                $service->id => ['service_code_snapshot' => $service->code, 'service_name_snapshot' => $service->name],
            ])->all());

            foreach ($validated['processes'] as $row) {
                $service = $services->get($row['service_id']);
                $action = trim($row['action'] ?? '');
                $order->processes()->create([
                    'process_type' => in_array($service->name, ['LEGALISASI', 'WARMERKING', 'APOSTILE'], true) ? 'Non-Akta' : 'Akta',
                    'service_id' => $service->id,
                    'name_snapshot' => $service->name,
                    'code_snapshot' => $service->code,
                    'action_snapshot' => $action ?: null,
                ]);
            }

            $this->storeFiles($request, $order);

            return $order;
        });

        return redirect()->route('notaris.orders.show', $order)->with('success', 'Pemesanan Notaris berhasil disimpan.');
    }

    public function show(Order $order): View
    {
        abort_unless($this->isNotarisOrder($order), 404);
        $order->load(['services:id,name,code', 'processes.service:id,name,code', 'files']);

        return view('notaris.orders.show', [
            'order' => $order,
            'accessibleServices' => $this->menuServices(),
        ]);
    }

    public function edit(Order $order): View
    {
        abort_unless($this->isNotarisOrder($order), 404);
        $order->load(['services:id,name,code', 'processes.service:id,name,code', 'files']);

        return view('notaris.orders.edit', [
            'order' => $order,
            'services' => $this->menuServices(),
            'ptActions' => self::PT_ACTIONS,
            'processActionServices' => self::PROCESS_ACTION_SERVICES,
            'accessibleServices' => $this->menuServices(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        abort_unless($this->isNotarisOrder($order), 404);
        $validated = $request->validate([
            'client.name' => ['required', 'string', 'max:255'],
            'client.nik' => ['nullable', 'digits:16'],
            'client.npwp' => ['nullable', 'string', 'max:32', 'regex:/^[0-9.\\-\\s]+$/'],
            'client.client_type' => ['required', Rule::in(['perorangan', 'badan_usaha', 'lembaga_non_ahu'])],
            'client.phone' => ['required', 'string', 'max:24'],
            'client.email' => ['nullable', 'email', 'max:255'],
            'client.address' => ['required', 'string', 'max:5000'],
            'title' => ['required', 'string', 'max:255'],
            'related_parties' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(Order::STATUSES)],
            'processes' => ['required', 'array', 'min:1', 'max:20'],
            'processes.*.id' => ['nullable', 'integer', 'distinct'],
            'processes.*.service_id' => ['required', 'integer', Rule::exists('services', 'id')->where(fn ($query) => $query->where('service_type', 'Notaris'))],
            'processes.*.action' => ['nullable', 'string', 'max:255'],
            'files' => ['sometimes', 'array', 'max:20'],
            'files.*.label' => ['required_with:files.*.file', 'string', 'max:255'],
            'files.*.file' => ['required_with:files.*.label', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'existing_files' => ['sometimes', 'array'],
            'existing_files.*.label' => ['required', 'string', 'max:255'],
            'existing_files.*.original_name' => ['required', 'string', 'max:255'],
            'existing_files.*.replacement' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'client.nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'processes.required' => 'Pemesanan harus memiliki minimal satu proses.',
            'processes.*.service_id.exists' => 'Layanan yang dipilih tidak tersedia untuk Notaris.',
            'files.*.file.mimes' => 'Berkas harus berformat PDF, DOC, atau DOCX.',
            'files.*.file.max' => 'Ukuran setiap berkas maksimal 10 MB.',
            'existing_files.*.replacement.mimes' => 'Berkas pengganti harus berformat PDF, DOC, atau DOCX.',
            'existing_files.*.replacement.max' => 'Ukuran setiap berkas maksimal 10 MB.',
        ]);

        $services = Service::query()->where('service_type', 'Notaris')
            ->whereIn('id', collect($validated['processes'])->pluck('service_id')->unique())->get()->keyBy('id');
        $existingProcesses = $order->processes()->get()->keyBy('id');
        $existingFiles = $order->files()->get()->keyBy('id');
        foreach ($validated['existing_files'] ?? [] as $fileId => $fileData) {
            if (! $existingFiles->has((int) $fileId)) {
                throw ValidationException::withMessages(["existing_files.{$fileId}" => 'Berkas tidak termasuk dalam pemesanan ini.']);
            }
            $file = $existingFiles->get((int) $fileId);
            $replacement = $request->file("existing_files.{$fileId}.replacement");
            $expectedExtension = strtolower(pathinfo($replacement?->getClientOriginalName() ?: $file->original_name, PATHINFO_EXTENSION));
            if ($replacement && strtolower(pathinfo($fileData['original_name'], PATHINFO_EXTENSION)) !== $expectedExtension) {
                $replacementName = basename(str_replace('\\', '/', $replacement->getClientOriginalName()));
                $validated['existing_files'][$fileId]['original_name'] = str_replace(['<', '>', ':', '"', '|', '?', '*'], '-', $replacementName);
                $fileData['original_name'] = $validated['existing_files'][$fileId]['original_name'];
            }
            if (strpbrk($fileData['original_name'], '/\\:*?"<>|') !== false) {
                throw ValidationException::withMessages(["existing_files.{$fileId}.original_name" => 'Nama file tidak boleh berisi karakter pemisah path atau karakter khusus.']);
            }
            if (strtolower(pathinfo($fileData['original_name'], PATHINFO_EXTENSION)) !== $expectedExtension) {
                throw ValidationException::withMessages(["existing_files.{$fileId}.original_name" => 'Ekstensi nama file harus sesuai dengan file yang digunakan.']);
            }
        }
        $keptIds = [];
        foreach ($validated['processes'] as $index => $row) {
            $service = $services->get($row['service_id']);
            if ($service && $this->requiresProcessAction($service) && ! in_array($row['action'] ?? '', self::PT_ACTIONS, true)) {
                throw ValidationException::withMessages(["processes.{$index}.action" => 'Pilih proses yang tersedia untuk layanan/badan ini.']);
            }
            if (! empty($row['id']) && ! $existingProcesses->has($row['id'])) {
                throw ValidationException::withMessages(["processes.{$index}.id" => 'Proses tidak termasuk dalam pemesanan ini.']);
            }
            if (! empty($row['id'])) {
                $keptIds[] = (int) $row['id'];
            }
        }

        $removed = $existingProcesses->except($keptIds);
        $hasDownstreamData = $order->invoices()->exists() || $existingProcesses->contains(fn (OrderProcess $process) => $process->notarisDeed()->exists());
        if ($hasDownstreamData) {
            $hasAddedProcess = collect($validated['processes'])->contains(fn ($row) => empty($row['id']));
            $hasChangedProcess = collect($validated['processes'])->contains(function ($row) use ($existingProcesses) {
                if (empty($row['id']) || ! $existingProcesses->has($row['id'])) {
                    return false;
                }
                $existing = $existingProcesses->get($row['id']);

                return (int) $existing->service_id !== (int) $row['service_id']
                    || (string) ($existing->action_snapshot ?? '') !== trim($row['action'] ?? '');
            });
            if ($removed->isNotEmpty() || $hasAddedProcess || $hasChangedProcess) {
                throw ValidationException::withMessages([
                    'processes' => 'Daftar proses tidak dapat diubah setelah invoice atau data akta dibuat. Buat pemesanan baru untuk proses tambahan/perubahan.',
                ]);
            }
        }
        foreach ($removed as $process) {
            if ($process->workSheet()->exists() || $process->invoice()->exists() || $process->notarisDeed()->exists()) {
                throw ValidationException::withMessages(['processes' => 'Proses yang sudah memiliki lembar kerja atau invoice tidak dapat dihapus.']);
            }
        }

        $pathsToDelete = [];
        DB::transaction(function () use ($request, $validated, $order, $services, $existingProcesses, $removed, $existingFiles, &$pathsToDelete) {
            $client = $order->client;
            $client->update($validated['client']);
            $first = $services->get($validated['processes'][0]['service_id']);

            $order->update([
                'client_name_snapshot' => $client->name,
                'client_nik_snapshot' => $client->nik,
                'client_npwp_snapshot' => $client->npwp,
                'client_type_snapshot' => $client->client_type,
                'client_phone_snapshot' => $client->phone,
                'client_email_snapshot' => $client->email,
                'client_address_snapshot' => $client->address,
                'service_id' => $first->id,
                'service_code_snapshot' => $first->code,
                'service_name_snapshot' => $first->name,
                'title' => $validated['title'],
                'related_parties' => $validated['related_parties'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? null,
                'status' => $validated['status'],
            ]);

            $selectedIds = collect($validated['processes'])->pluck('service_id')->unique();
            $order->services()->sync($services->only($selectedIds->all())->mapWithKeys(fn (Service $service) => [
                $service->id => ['service_code_snapshot' => $service->code, 'service_name_snapshot' => $service->name],
            ])->all());

            foreach ($removed as $process) {
                $process->delete();
            }
            foreach ($validated['processes'] as $row) {
                $service = $services->get($row['service_id']);
                $attributes = [
                    'process_type' => in_array($service->name, ['LEGALISASI', 'WARMERKING', 'APOSTILE'], true) ? 'Non-Akta' : 'Akta',
                    'service_id' => $service->id,
                    'name_snapshot' => $service->name,
                    'code_snapshot' => $service->code,
                    'action_snapshot' => trim($row['action'] ?? '') ?: null,
                ];
                if (! empty($row['id'])) {
                    $existingProcesses->get($row['id'])->update($attributes);
                } else {
                    $order->processes()->create($attributes);
                }
            }

            foreach ($validated['existing_files'] ?? [] as $fileId => $fileData) {
                $file = $existingFiles->get((int) $fileId);
                $replacement = $request->file("existing_files.{$fileId}.replacement");
                $attributes = ['label' => trim($fileData['label']), 'original_name' => trim($fileData['original_name'])];
                if ($replacement) {
                    $pathsToDelete[] = $file->path;
                    $attributes += [
                        'path' => $replacement->store("orders/{$order->id}", 'local'),
                        'mime_type' => $replacement->getMimeType() ?: 'application/octet-stream',
                        'size' => $replacement->getSize(),
                    ];
                }
                $file->update($attributes);
            }

            $this->storeFiles($request, $order);
        });
        Storage::disk('local')->delete($pathsToDelete);

        return redirect()->route('notaris.orders.show', $order)->with('success', 'Pemesanan Notaris berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        abort_unless($this->isNotarisOrder($order), 404);
        $validated = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        $order->update($validated);

        return back()->with('success', 'Status pemesanan diperbarui.');
    }

    public function addToBook(Order $order): RedirectResponse
    {
        abort_unless($this->isNotarisOrder($order), 404);
        if (! $order->invoices()->exists()) {
            throw ValidationException::withMessages(['order' => 'Buat Invoice terlebih dahulu sebelum menambahkan proses ke Buku Akta.']);
        }

        $updated = $order->processes()
            ->where('process_type', 'Akta')
            ->whereHas('service', fn ($query) => $query->where('service_type', 'Notaris'))
            ->update(['book_entry_enabled' => true]);

        if ($updated === 0) {
            throw ValidationException::withMessages(['order' => 'Pemesanan ini tidak memiliki proses Akta Notaris yang dapat ditambahkan.']);
        }

        return back()->with('success', 'Proses Akta berhasil ditambahkan ke Buku Akta.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        abort_unless($this->isNotarisOrder($order), 404);

        if ($order->workSheets()->exists() || $order->invoices()->exists()) {
            throw ValidationException::withMessages([
                'order' => 'Pemesanan tidak dapat dihapus karena sudah memiliki Lembar Kerja atau Invoice terkait.',
            ]);
        }

        $clientProfileId = $order->client_profile_id;
        $filePaths = $order->files()->pluck('path');

        DB::transaction(fn () => $order->delete());
        Storage::disk('local')->delete($filePaths->all());

        if (! ClientProfile::query()->whereHas('orders')->whereKey($clientProfileId)->exists()) {
            ClientProfile::query()->whereKey($clientProfileId)->delete();
        }

        return redirect()->route('notaris.orders.index')->with('success', 'Pemesanan Notaris berhasil dihapus.');
    }

    public function previewFile(OrderFile $orderFile)
    {
        $orderFile->load('order.services');
        abort_unless($orderFile->order && $this->isNotarisOrder($orderFile->order), 404);
        abort_unless(Storage::disk('local')->exists($orderFile->path), 404);
        $inline = strtolower(pathinfo($orderFile->original_name, PATHINFO_EXTENSION)) === 'pdf';

        return Storage::disk('local')->response($orderFile->path, $orderFile->original_name, [
            'Content-Type' => $orderFile->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], $inline ? 'inline' : 'attachment');
    }

    public function destroyFile(OrderFile $orderFile)
    {
        $orderFile->load('order.services');
        abort_unless($orderFile->order && $this->isNotarisOrder($orderFile->order), 404);

        $path = $orderFile->path;
        $orderFile->delete();
        Storage::disk('local')->delete($path);

        return response()->json(['message' => 'Berkas berhasil dihapus.']);
    }

    private function storeFiles(Request $request, Order $order): void
    {
        foreach ($request->input('files', []) as $index => $fileData) {
            $file = $request->file("files.{$index}.file");
            if (! $file) {
                continue;
            }
            $path = $file->store("orders/{$order->id}", 'local');
            $order->files()->create([
                'label' => $fileData['label'],
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }

    private function notarisOrders()
    {
        return Order::query()->whereHas('services', fn ($query) => $query->where('service_type', 'Notaris'));
    }

    private function menuServices()
    {
        return Service::query()->where('service_type', 'Notaris')->orderBy('name')->get(['id', 'code', 'name', 'service_type']);
    }

    private function isNotarisOrder(Order $order): bool
    {
        return $this->notarisOrders()->whereKey($order->id)->exists();
    }

    private function requiresProcessAction(Service $service): bool
    {
        return in_array(strtoupper(trim($service->name)), self::PROCESS_ACTION_SERVICES, true);
    }
}
