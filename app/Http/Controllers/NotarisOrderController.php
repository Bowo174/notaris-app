<?php

namespace App\Http\Controllers;

use App\Models\ClientProfile;
use App\Models\Order;
use App\Models\OrderProcess;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NotarisOrderController extends Controller
{
    private const PT_ACTIONS = ['Pendirian', 'Perubahan', 'Pembubaran', 'Akuisisi / Merger / Penggabungan'];

    public function index(): View
    {
        $orders = $this->notarisOrders()
            ->with(['services:id,name,code', 'processes.service:id,name', 'files'])
            ->withCount('files')->latest()->paginate(15);

        return view('notaris.orders.index', [
            'orders' => $orders,
            'statuses' => Order::STATUSES,
            'accessibleServices' => $this->menuServices(),
        ]);
    }

    public function create(): View
    {
        return view('notaris.orders.create', [
            'services' => Service::query()->where('service_type', 'Notaris')->orderBy('name')->get(['id', 'code', 'name']),
            'ptActions' => self::PT_ACTIONS,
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
            if ($service?->name === 'PT' && ! in_array($process['action'] ?? '', self::PT_ACTIONS, true)) {
                throw ValidationException::withMessages(["processes.{$index}.action" => 'Pilih proses PT yang tersedia.']);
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
            'statuses' => Order::STATUSES,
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
            'processes' => ['required', 'array', 'min:1', 'max:20'],
            'processes.*.id' => ['nullable', 'integer', 'distinct'],
            'processes.*.service_id' => ['required', 'integer', Rule::exists('services', 'id')->where(fn ($query) => $query->where('service_type', 'Notaris'))],
            'processes.*.action' => ['nullable', 'string', 'max:255'],
            'files' => ['sometimes', 'array', 'max:20'],
            'files.*.label' => ['required_with:files.*.file', 'string', 'max:255'],
            'files.*.file' => ['required_with:files.*.label', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'client.nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'processes.required' => 'Pemesanan harus memiliki minimal satu proses.',
            'processes.*.service_id.exists' => 'Layanan yang dipilih tidak tersedia untuk Notaris.',
            'files.*.file.mimes' => 'Berkas harus berformat PDF, DOC, atau DOCX.',
            'files.*.file.max' => 'Ukuran setiap berkas maksimal 10 MB.',
        ]);

        $services = Service::query()->where('service_type', 'Notaris')
            ->whereIn('id', collect($validated['processes'])->pluck('service_id')->unique())->get()->keyBy('id');
        $existingProcesses = $order->processes()->get()->keyBy('id');
        $keptIds = [];
        foreach ($validated['processes'] as $index => $row) {
            $service = $services->get($row['service_id']);
            if ($service?->name === 'PT' && ! in_array($row['action'] ?? '', self::PT_ACTIONS, true)) {
                throw ValidationException::withMessages(["processes.{$index}.action" => 'Pilih proses PT yang tersedia.']);
            }
            if (! empty($row['id']) && ! $existingProcesses->has($row['id'])) {
                throw ValidationException::withMessages(["processes.{$index}.id" => 'Proses tidak termasuk dalam pemesanan ini.']);
            }
            if (! empty($row['id'])) $keptIds[] = (int) $row['id'];
        }

        $removed = $existingProcesses->except($keptIds);
        $hasDownstreamData = $order->invoices()->exists() || $existingProcesses->contains(fn (OrderProcess $process) => $process->notarisDeed()->exists());
        if ($hasDownstreamData) {
            $hasAddedProcess = collect($validated['processes'])->contains(fn ($row) => empty($row['id']));
            $hasChangedProcess = collect($validated['processes'])->contains(function ($row) use ($existingProcesses) {
                if (empty($row['id']) || ! $existingProcesses->has($row['id'])) return false;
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

        DB::transaction(function () use ($request, $validated, $order, $services, $existingProcesses, $keptIds, $removed) {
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
            ]);

            $selectedIds = collect($validated['processes'])->pluck('service_id')->unique();
            $order->services()->sync($services->only($selectedIds->all())->mapWithKeys(fn (Service $service) => [
                $service->id => ['service_code_snapshot' => $service->code, 'service_name_snapshot' => $service->name],
            ])->all());

            foreach ($removed as $process) $process->delete();
            foreach ($validated['processes'] as $row) {
                $service = $services->get($row['service_id']);
                $attributes = [
                    'process_type' => in_array($service->name, ['LEGALISASI', 'WARMERKING', 'APOSTILE'], true) ? 'Non-Akta' : 'Akta',
                    'service_id' => $service->id,
                    'name_snapshot' => $service->name,
                    'code_snapshot' => $service->code,
                    'action_snapshot' => trim($row['action'] ?? '') ?: null,
                ];
                if (! empty($row['id'])) $existingProcesses->get($row['id'])->update($attributes);
                else $order->processes()->create($attributes);
            }

            $this->storeFiles($request, $order);
        });

        return redirect()->route('notaris.orders.show', $order)->with('success', 'Pemesanan Notaris berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        abort_unless($this->isNotarisOrder($order), 404);
        $validated = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        $order->update($validated);

        return back()->with('success', 'Status pemesanan diperbarui.');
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

    public function previewFile(\App\Models\OrderFile $orderFile)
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

    public function updateFile(Request $request, \App\Models\OrderFile $orderFile): RedirectResponse
    {
        $orderFile->load('order.services');
        abort_unless($orderFile->order && $this->isNotarisOrder($orderFile->order), 404);
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'original_name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (strpbrk($value, '/\\:*?"<>|') !== false) $fail('Nama file tidak boleh berisi karakter pemisah path atau karakter khusus.');
            }],
        ]);
        if (strtolower(pathinfo($validated['original_name'], PATHINFO_EXTENSION)) !== strtolower(pathinfo($orderFile->original_name, PATHINFO_EXTENSION))) {
            throw ValidationException::withMessages(['original_name' => 'Ekstensi file harus tetap sama dengan file yang diunggah.']);
        }
        $orderFile->update(['label' => trim($validated['label']), 'original_name' => trim($validated['original_name'])]);

        return back()->with('success', 'Nama berkas berhasil diperbarui.');
    }

    public function destroyFile(\App\Models\OrderFile $orderFile): RedirectResponse
    {
        $orderFile->load('order.services');
        abort_unless($orderFile->order && $this->isNotarisOrder($orderFile->order), 404);
        $path = $orderFile->path;
        $orderFile->delete();
        Storage::disk('local')->delete($path);

        return back()->with('success', 'Berkas berhasil dihapus.');
    }

    private function storeFiles(Request $request, Order $order): void
    {
        foreach ($request->input('files', []) as $index => $fileData) {
            $file = $request->file("files.{$index}.file");
            if (! $file) continue;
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
}
