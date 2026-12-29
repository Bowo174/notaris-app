<?php

namespace App\Http\Controllers;

use App\Models\OrderProcess;
use App\Models\Service;
use App\Models\WorkSheet;
use App\Models\WorkSheetFile;
use App\Services\PpatMonthlyReportDocument;
use App\Services\WorkSheetCodeGenerator;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PpatWorkSheetController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $processType = $request->query('process_type', 'Akta');
        abort_unless(in_array($processType, ['Akta', 'Non-Akta'], true), 404);

        $query = WorkSheet::query()
            ->with(['order.service', 'order.client', 'order.invoices', 'service', 'orderProcess'])
            ->orderByDesc('work_sheets.id')
            ->where(function ($sheets) {
                $sheets->whereHas('service', fn ($service) => $service->where('service_type', 'PPAT'))
                    ->orWhere(function ($custom) {
                        $custom->whereNull('work_sheets.service_id')->whereHas('order', function ($orders) {
                            $orders->whereHas('service', fn ($service) => $service->where('service_type', 'PPAT'))
                                ->orWhere(fn ($other) => $other->whereNull('service_id')->whereNotNull('other_service'));
                        });
                    });
            });
        $query->whereHas('orderProcess', fn ($process) => $process->where('process_type', $processType)->where('book_entry_enabled', true));
        $orderId = $request->integer('order_id') ?: null;
        if ($orderId) {
            $query->where('work_sheets.order_id', $orderId);
        }

        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->editColumn('deed_date', fn (WorkSheet $sheet) => $sheet->deed_date?->format('d/m/Y') ?? '-')
                ->addColumn('service_name', fn (WorkSheet $sheet) => $sheet->service_name_snapshot ?: $sheet->service?->name ?: $sheet->order?->other_service ?: '-')
                ->addColumn('process_type', fn (WorkSheet $sheet) => $sheet->orderProcess?->process_type ?: 'Akta')
                ->addColumn('order_code', fn (WorkSheet $sheet) => $sheet->order?->order_code ?? '-')
                ->addColumn('order_title', fn (WorkSheet $sheet) => $sheet->order?->title ?? '-')
                ->addColumn('client_name', fn (WorkSheet $sheet) => $sheet->order?->client_name_snapshot ?? '-')
                ->addColumn('party_one_name', fn (WorkSheet $sheet) => $this->partyNames($sheet->parties[0] ?? $sheet->party_one))
                ->addColumn('party_two_name', fn (WorkSheet $sheet) => $this->partyNames($sheet->parties[1] ?? $sheet->party_two))
                ->addColumn('party_names', fn (WorkSheet $sheet) => $this->allPartyNames($sheet))
                ->addColumn('certificate_display', fn (WorkSheet $sheet) => $sheet->certificate_details ?: '-')
                ->addColumn('invoice_data', fn (WorkSheet $sheet) => $this->invoiceDataFor($sheet))
                ->addColumn('completion_status', fn (WorkSheet $sheet) => $this->fileStatusBadge($sheet->file_status))
                ->addColumn('pph_display', fn (WorkSheet $sheet) => $this->taxDisplay($sheet->pph_amount, $sheet->pph_date))
                ->addColumn('bphtb_display', fn (WorkSheet $sheet) => $this->taxDisplay($sheet->bphtb_amount, $sheet->bphtb_date))
                ->addColumn('code_label', fn (WorkSheet $sheet) => $sheet->deed_date ? $sheet->code : null)
                ->editColumn('code', fn (WorkSheet $sheet) => view('ppat.work-sheets.code', compact('sheet'))->render())
                ->addColumn('actions', fn (WorkSheet $sheet) => view('ppat.work-sheets.action', compact('sheet'))->render())
                ->rawColumns(['code', 'actions', 'completion_status'])
                ->toJson();
        }

        return view('ppat.work-sheets.index', [
            'role' => 'PPAT',
            'dashboardRoute' => 'ppat.dashboard',
            'processType' => $processType,
            'orderId' => $orderId,
        ]);
    }

    public function monthlyReports(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'process_type' => ['nullable', Rule::in(['Semua', 'Akta', 'Non-Akta'])],
            'status' => ['nullable', Rule::in(['Semua', 'Lengkap', 'Belum lengkap'])],
        ]);
        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);
        $processType = $filters['process_type'] ?? 'Semua';
        $status = $filters['status'] ?? 'Lengkap';
        $reportDate = DB::raw('COALESCE(work_sheets.deed_date, work_sheets.updated_at)');
        $query = $this->ppatReportQuery()->select('work_sheets.*')
            ->selectRaw('COALESCE(work_sheets.deed_date, work_sheets.updated_at) as report_date_sort')
            ->with('orderProcess')
            ->whereYear($reportDate, $year)
            ->whereMonth($reportDate, $month);

        if ($processType !== 'Semua') {
            $query->whereHas('orderProcess', fn ($process) => $process->where('process_type', $processType));
        }
        if ($status !== 'Semua') {
            $query->where('completion_status', $status);
        }

        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('service_name', fn (WorkSheet $sheet) => $sheet->service_name_snapshot ?: $sheet->service?->name ?: $sheet->order?->other_service ?: '-')
                ->addColumn('process_type', fn (WorkSheet $sheet) => $sheet->orderProcess?->process_type ?: 'Akta')
                ->addColumn('report_date', fn (WorkSheet $sheet) => ($sheet->deed_date ?: $sheet->updated_at)?->format('d/m/Y') ?? '-')
                ->addColumn('order_code', fn (WorkSheet $sheet) => $sheet->order?->order_code ?? '-')
                ->addColumn('client_name', fn (WorkSheet $sheet) => $sheet->order?->client_name_snapshot ?? '-')
                ->addColumn('party_one_name', fn (WorkSheet $sheet) => $this->partyNames($sheet->parties[0] ?? $sheet->party_one))
                ->addColumn('party_two_name', fn (WorkSheet $sheet) => $this->partyNames($sheet->parties[1] ?? $sheet->party_two))
                ->addColumn('party_names', fn (WorkSheet $sheet) => $this->allPartyNames($sheet))
                ->editColumn('completion_status', fn (WorkSheet $sheet) => $sheet->completion_status ?: 'Belum lengkap')
                ->addColumn('actions', fn (WorkSheet $sheet) => '<a class="btn btn-sm btn-outline-primary" href="'.e(route('ppat.work-sheets.show', $sheet)).'" title="Detail"><i class="fas fa-eye" aria-hidden="true"></i></a>')
                ->rawColumns(['actions'])
                ->toJson();
        }

        return view('ppat.reports.monthly', [
            'role' => 'PPAT',
            'dashboardRoute' => 'ppat.dashboard',
            'month' => $month,
            'year' => $year,
            'processType' => $processType,
            'status' => $status,
            'months' => ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
        ]);
    }

    public function downloadMonthlyReport(Request $request, PpatMonthlyReportDocument $reportDocument)
    {
        $filters = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
        ]);

        if (! class_exists(\ZipArchive::class)) {
            return back()->with('report_error', 'Fitur unduh Word membutuhkan ekstensi PHP ZIP. Aktifkan ekstensi tersebut lalu mulai ulang server web.');
        }

        $sheet = $this->ppatReportQuery()->whereDoesntHave('orderProcess', fn ($process) => $process->where('process_type', 'Non-Akta'))
            ->where('completion_status', 'Lengkap')
            ->whereYear('deed_date', $filters['year'])->whereMonth('deed_date', $filters['month'])
            ->orderBy('deed_number')->first();

        if (! $sheet) {
            return back()->with('report_error', 'Tidak ada lembar kerja berstatus Lengkap pada bulan tersebut.');
        }

        $path = $reportDocument->generate($sheet);

        return response()->download($path, sprintf('Ringkasan-PPAT-%04d-%02d.docx', $filters['year'], $filters['month']), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    public function show(WorkSheet $workSheet): View
    {
        $workSheet->load(['order.service', 'order.client', 'order.creator', 'order.invoices', 'service', 'files', 'orderProcess']);
        abort_unless($this->isPpatSheet($workSheet), 404);
        $invoiceData = $this->invoiceDataFor($workSheet);
        $isDeed = ($workSheet->orderProcess?->process_type ?: 'Akta') === 'Akta';
        $partyGroups = $workSheet->parties ?: array_values(array_filter([
            ['people' => isset($workSheet->party_one['people']) ? $workSheet->party_one['people'] : ($workSheet->party_one ? [$workSheet->party_one] : [])],
            ['people' => isset($workSheet->party_two['people']) ? $workSheet->party_two['people'] : ($workSheet->party_two ? [$workSheet->party_two] : [])],
        ], fn ($group) => $isDeed || count($group['people']) > 0));
        if (! $isDeed) {
            $partyGroups = [['people' => collect($partyGroups)->flatMap(fn ($group) => $group['people'] ?? [])->values()->all()]];
        }

        return view('ppat.work-sheets.show', [
            'role' => 'PPAT',
            'dashboardRoute' => 'ppat.dashboard',
            'sheet' => $workSheet,
            'invoiceData' => $invoiceData,
            'isDeed' => $isDeed,
            'partyGroups' => $partyGroups,
        ]);
    }

    public function edit(WorkSheet $workSheet): View
    {
        $workSheet->load(['order.service', 'order.client', 'order.invoices', 'service', 'files', 'orderProcess']);
        abort_unless($this->isPpatSheet($workSheet), 404);
        $invoiceData = $this->invoiceDataFor($workSheet);
        $usedServiceIds = $workSheet->order->services()->pluck('services.id')
            ->reject(fn ($id) => (int) $id === (int) $workSheet->service_id)
            ->all();

        return view('ppat.work-sheets.edit', [
            'role' => 'PPAT',
            'dashboardRoute' => 'ppat.dashboard',
            'sheet' => $workSheet,
            'invoiceData' => $invoiceData,
            'services' => Service::query()->where('service_type', 'PPAT')
                ->whereNotIn('id', $usedServiceIds)->orderBy('name')->get(['id', 'code', 'name']),
            'processType' => $workSheet->orderProcess?->process_type ?: 'Akta',
            'nonAktaRequestTypes' => OrderProcess::NON_AKTA_REQUEST_TYPES,
        ]);
    }

    public function downloadQr(WorkSheet $workSheet)
    {
        $workSheet->load(['order.service', 'service']);
        abort_unless($this->isPpatSheet($workSheet), 404);
        abort_unless($workSheet->deed_date && filled($workSheet->code), 404);

        $path = route('ppat.work-sheets.show', ['workSheet' => $workSheet->code], false);
        $url = rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
        $qrCode = new QrCode(
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 480,
            margin: 16,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        $png = (new PngWriter)->write($qrCode)->getString();
        $image = imagecreatefromstring($png);
        abort_if($image === false, 500, 'QR code gagal dibuat.');

        ob_start();
        imagejpeg($image, null, 100);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        return response($jpeg, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="'.$workSheet->code.'-QR.jpg"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function update(Request $request, WorkSheet $workSheet): RedirectResponse|JsonResponse
    {
        $workSheet->load(['order.service', 'order.services', 'order.invoices', 'service', 'orderProcess']);
        abort_unless($this->isPpatSheet($workSheet), 404);
        $processType = $workSheet->orderProcess?->process_type ?: 'Akta';
        $isDeed = $processType === 'Akta';
        $partyGroups = $isDeed ? ['min:2', 'max:20'] : ['min:1', 'max:1'];
        $peopleLimit = $isDeed ? 'max:4' : 'max:50';
        $requiresComplete = $request->input('file_status') !== 'Drafting';

        $validated = $request->validate([
            'process_type' => ['nullable', Rule::in([$processType])],
            'process_request' => [Rule::requiredIf(! $isDeed), 'nullable', Rule::in(OrderProcess::NON_AKTA_REQUEST_TYPES)],
            'service_id' => [Rule::requiredIf($isDeed), 'nullable', 'string', function ($attribute, $value, $fail) use ($workSheet, $isDeed) {
                if (! $isDeed) {
                    return;
                }
                if ($value === 'custom') {
                    return;
                }

                if (! ctype_digit($value) || ! Service::query()->whereKey($value)->where('service_type', 'PPAT')->exists()) {
                    $fail('Pilih jenis akta PPAT yang valid.');

                    return;
                }

                $alreadyOnOrder = $workSheet->service_id !== (int) $value
                    && ($workSheet->order->services()->where('services.id', $value)->exists()
                        || $workSheet->order->workSheets()->where('service_id', $value)->where('id', '<>', $workSheet->id)->exists());
                if ($alreadyOnOrder) {
                    $fail('Jenis akta tersebut sudah tercatat pada pemesanan ini.');
                }
            }],
            'custom_service_name' => [Rule::requiredIf($isDeed && $request->input('service_id') === 'custom'), 'nullable', 'string', 'max:255'],
            'file_status' => ['required', Rule::in(['Drafting', 'Sudah Ditandatangani', 'Cetak Salinan', 'Salinan dan sertifikat sudah diterima'])],
            'deed_date' => [Rule::requiredIf($isDeed && $requiresComplete), 'nullable', 'date'],
            'deed_number' => [Rule::requiredIf($isDeed && $requiresComplete), 'nullable', 'string', 'max:100'],
            'parties' => [Rule::requiredIf($requiresComplete), 'array', ...$partyGroups],
            'parties.*.people' => [Rule::requiredIf($requiresComplete), 'array', 'min:1', $peopleLimit],
            'parties.*.people.*.type' => ['nullable', Rule::in(['perorangan', 'badan_usaha', 'lembaga_non_ahu'])],
            'parties.*.people.*.name' => [Rule::requiredIf($requiresComplete), 'nullable', 'string', 'max:255'],
            'parties.*.people.*.birth_place' => ['nullable', 'string', 'max:255'],
            'parties.*.people.*.birth_date' => ['nullable', 'date'],
            'parties.*.people.*.establishment_document' => ['nullable', 'string', 'max:255'],
            'parties.*.people.*.establishment_date' => ['nullable', 'date'],
            'parties.*.people.*.business_license' => ['nullable', 'string', 'max:15'],
            'parties.*.people.*.identity' => ['nullable', 'regex:/^[0-9]{1,16}$/'],
            'parties.*.people.*.address' => ['nullable', 'string', 'max:2000'],
            'certificate_details' => [Rule::requiredIf($requiresComplete), 'nullable', 'string', 'max:5000'],
            'land_location' => [Rule::requiredIf($requiresComplete), 'nullable', 'string', 'max:5000'],
            'land_area' => ['nullable', 'regex:/^\d+(?:\.\d+)?$/', 'max:100'],
            'building_area' => ['nullable', 'regex:/^\d+(?:\.\d+)?$/', 'max:100'],
            'transaction_value' => ['nullable', 'integer', 'min:0'],
            'pbb_amount' => ['nullable', 'regex:/^[0-9]{2}\.[0-9]{2}\.[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{4}\.[0-9]$/'],
            'bphtb_amount' => ['nullable', 'integer', 'min:0'],
            'bphtb_date' => ['nullable', 'date'],
            'pph_amount' => ['nullable', 'integer', 'min:0'],
            'pph_date' => ['nullable', 'date'],
            'documents' => ['sometimes', 'array', 'max:20'],
            'documents.*.label' => ['required_with:documents.*.file', 'string', 'max:255'],
            'documents.*.file' => ['required_with:documents.*.label', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'person_documents.*.*.label' => ['required_with:person_documents.*.*.file', 'string', 'max:255'],
            'person_documents.*.*.file' => ['required_with:person_documents.*.*.label', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'parties.*.people.*.identity.regex' => 'NIK harus berupa angka dan tidak boleh lebih dari 16 digit.',
            'parties.*.people.*.business_license.max' => 'NIB / perizinan lainnya maksimal 15 karakter.',
            'pbb_amount.regex' => 'Nomor PBB harus menggunakan format 00.00.000.000.000-0000.0.',
            'land_area.regex' => 'Luas tanah harus berupa angka, gunakan titik untuk angka desimal.',
            'building_area.regex' => 'Luas bangunan harus berupa angka, gunakan titik untuk angka desimal.',
            'deed_date.required' => 'Tanggal akta wajib diisi sebelum status dinyatakan lengkap.',
            'deed_number.required' => 'Nomor akta wajib diisi sebelum status dinyatakan lengkap.',
            'parties.required_if' => 'Lengkapi data Para Pihak sebelum status dinyatakan lengkap.',
            'parties.*.people.max' => $isDeed ? 'Setiap pihak hanya dapat memiliki maksimal 4 orang.' : 'Daftar orang maksimal 50 orang.',
            'certificate_details.required_if' => 'Lengkapi data sertipikat sebelum status dinyatakan lengkap.',
            'land_location.required_if' => 'Lengkapi letak tanah dan bangunan sebelum status dinyatakan lengkap.',
            'documents.max' => 'Maksimal 20 berkas lainnya per penyimpanan lembar kerja.',
            'documents.*.file.mimes' => 'Berkas harus berformat PDF, DOC, atau DOCX.',
            'documents.*.file.max' => 'Ukuran setiap berkas maksimal 10 MB.',
        ]);

        $nextService = ! $isDeed || $validated['service_id'] === 'custom'
            ? null
            : Service::query()->whereKey($validated['service_id'])->firstOrFail();
        $nextServiceId = $isDeed ? $nextService?->id : null;
        $nextServiceName = $isDeed
            ? ($nextService?->name ?? $validated['custom_service_name'])
            : $validated['process_request'];
        $invoiceData = $this->invoiceDataFor($workSheet);
        $previousDate = $workSheet->deed_date?->format('Y-m-d');
        DB::transaction(function () use ($workSheet, $validated, $nextService, $nextServiceId, $nextServiceName, $isDeed, $invoiceData) {
            $order = $workSheet->order;
            $previousServiceId = $workSheet->service_id;

            if ($isDeed && $previousServiceId !== $nextServiceId) {
                if ($previousServiceId !== null) {
                    $order->services()->detach($previousServiceId);
                }
                if ($nextService) {
                    $order->services()->syncWithoutDetaching([$nextService->id => [
                        'service_code_snapshot' => $nextService->code,
                        'service_name_snapshot' => $nextService->name,
                    ]]);
                }
            }

            if ($workSheet->orderProcess) {
                $workSheet->orderProcess->update([
                    'process_type' => $isDeed ? 'Akta' : 'Non-Akta',
                    'service_id' => $nextServiceId,
                    'name_snapshot' => $nextServiceName,
                    'code_snapshot' => $nextService?->code,
                ]);
            }

            if ($isDeed) {
                $services = $order->services()->orderBy('order_services.id')->get();
                $primaryService = $services->firstWhere('id', $order->service_id) ?? $services->first();
                $processNames = $order->processes()->pluck('name_snapshot')->all();
                $order->other_service = $order->processes()->whereNull('service_id')->value('name_snapshot');
                $serviceNames = $processNames ?: $services->pluck('name')->all();

                $order->service_id = $primaryService?->id;
                $order->service_code_snapshot = $primaryService?->code;
                $order->service_name_snapshot = implode(', ', array_unique($serviceNames));
                $order->save();
            }

            $workSheet->update([
                'service_id' => $nextServiceId,
                'service_name_snapshot' => $nextServiceName,
                'deed_date' => $isDeed ? ($validated['deed_date'] ?? null) : null,
                'deed_number' => $isDeed ? ($validated['deed_number'] ?? null) : null,
                'file_status' => $validated['file_status'],
                'completion_status' => $validated['file_status'] === 'Drafting' ? 'Belum lengkap' : 'Lengkap',
                'parties' => $this->cleanAllParties($validated['parties'] ?? [], $workSheet),
                'party_one' => null,
                'party_two' => null,
                'certificate_details' => $validated['certificate_details'] ?? null,
                'land_location' => $validated['land_location'] ?? null,
                'land_area' => $invoiceData['has_invoice'] ? $invoiceData['land_area'] : ($validated['land_area'] ?? null),
                'building_area' => $invoiceData['has_invoice'] ? $invoiceData['building_area'] : ($validated['building_area'] ?? null),
                'transaction_value' => $invoiceData['has_invoice'] ? $invoiceData['transaction_value'] : ($validated['transaction_value'] ?? null),
                'pbb_amount' => $validated['pbb_amount'] ?? null,
                'bphtb_amount' => $invoiceData['has_invoice'] ? $invoiceData['bphtb_amount'] : ($validated['bphtb_amount'] ?? null),
                'bphtb_date' => $validated['bphtb_date'] ?? null,
                'pph_amount' => $invoiceData['has_invoice'] ? $invoiceData['pph_amount'] : ($validated['pph_amount'] ?? null),
                'pph_date' => $validated['pph_date'] ?? null,
            ]);
        });

        if ($isDeed && $workSheet->deed_date && (blank($workSheet->code) || $previousDate !== $workSheet->deed_date->format('Y-m-d'))) {
            $generator = app(WorkSheetCodeGenerator::class);
            do {
                $code = $generator->generate($workSheet->deed_date);
            } while (WorkSheet::where('code', $code)->exists());
            $workSheet->update(['previous_code' => $workSheet->code, 'code' => $code]);
        } elseif ((! $isDeed || blank($workSheet->deed_date)) && filled($workSheet->code)) {
            $workSheet->update(['previous_code' => $workSheet->code, 'code' => null]);
        }

        foreach ($request->file('documents', []) as $index => $document) {
            $file = $document['file'] ?? null;
            if (! $file) {
                continue;
            }
            $path = $file->store("work-sheet-files/{$workSheet->id}", 'local');
            $workSheet->files()->create([
                'category' => 'other',
                'label' => $validated['documents'][$index]['label'],
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }

        foreach ($request->file('person_documents', []) as $partyIndex => $people) {
            foreach ($people as $personIndex => $document) {
                $file = $document['file'] ?? null;
                if (! $file) {
                    continue;
                }
                $path = $file->store("work-sheet-files/{$workSheet->id}", 'local');
                $workSheet->files()->create([
                    'category' => "party_{$partyIndex}_person_{$personIndex}",
                    'label' => $validated['person_documents'][$partyIndex][$personIndex]['label'],
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => $file->getSize(),
                ]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Lembar kerja berhasil disimpan.']);
        }

        return back()->with('success', 'Lembar kerja berhasil diperbarui.');
    }

    public function destroy(WorkSheet $workSheet): RedirectResponse
    {
        $workSheet->load(['order.service', 'service', 'files', 'orderProcess']);
        abort_unless($this->isPpatSheet($workSheet), 404);

        $processType = $workSheet->orderProcess?->process_type ?: 'Akta';
        $paths = $workSheet->files->pluck('path')->all();
        DB::transaction(function () use ($workSheet) {
            $workSheet->delete();
            $workSheet->orderProcess?->update(['book_entry_enabled' => false]);
        });
        Storage::disk('local')->delete($paths);

        return redirect()->route('ppat.work-sheets.index', ['process_type' => $processType])
            ->with('success', 'Data lembar kerja berhasil dihapus. Data pemesanan tetap tersimpan.');
    }

    public function storePersonDocuments(Request $request, WorkSheet $workSheet): JsonResponse
    {
        $workSheet->load('order.service');
        abort_unless($this->isPpatSheet($workSheet), 404);

        $validated = $request->validate([
            'party_index' => ['required', 'integer', 'min:0', 'max:19'],
            'person_index' => ['required', 'integer', 'min:0', 'max:3'],
            'documents' => ['required', 'array', 'min:1', 'max:20'],
            'documents.*.label' => ['required', 'string', 'max:255'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'documents.max' => 'Maksimal 20 berkas pihak dalam satu kali penyimpanan.',
            'documents.*.file.mimes' => 'Berkas harus berformat PDF, DOC, atau DOCX.',
            'documents.*.file.max' => 'Ukuran setiap berkas maksimal 10 MB.',
        ]);

        $created = [];
        foreach ($request->file('documents', []) as $index => $upload) {
            $path = $upload['file']->store("work-sheet-files/{$workSheet->id}", 'local');
            $file = $workSheet->files()->create([
                'category' => "party_{$validated['party_index']}_person_{$validated['person_index']}",
                'label' => $validated['documents'][$index]['label'],
                'original_name' => $upload['file']->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $upload['file']->getMimeType() ?: 'application/octet-stream',
                'size' => $upload['file']->getSize(),
            ]);
            $created[] = [
                'id' => $file->id,
                'label' => $file->label,
                'original_name' => $file->original_name,
                'url' => route('ppat.work-sheets.files.preview', $file),
            ];
        }

        return response()->json(['message' => 'Dokumen pihak berhasil disimpan.', 'files' => $created]);
    }

    public function downloadSummary(WorkSheet $workSheet, PpatMonthlyReportDocument $reportDocument)
    {
        $workSheet->load(['order.service', 'service']);
        abort_unless($this->isPpatSheet($workSheet), 404);
        abort_unless($workSheet->completion_status === 'Lengkap' && filled($workSheet->code), 404);

        $path = $reportDocument->generate($workSheet);

        return response()->download($path, $reportDocument->filename($workSheet), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    public function previewFile(WorkSheetFile $workSheetFile)
    {
        $workSheetFile->load('workSheet.order.service');
        abort_unless($workSheetFile->workSheet && $this->isPpatSheet($workSheetFile->workSheet), 404);
        abort_unless(Storage::disk('local')->exists($workSheetFile->path), 404);
        $isPdf = strtolower(pathinfo($workSheetFile->original_name, PATHINFO_EXTENSION)) === 'pdf';

        return Storage::disk('local')->response($workSheetFile->path, $workSheetFile->original_name, [
            'Content-Type' => $workSheetFile->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], $isPdf ? 'inline' : 'attachment');
    }

    public function updateFile(Request $request, WorkSheetFile $workSheetFile): JsonResponse
    {
        $workSheetFile->load('workSheet.order.service');
        abort_unless($workSheetFile->workSheet && $this->isPpatSheet($workSheetFile->workSheet), 404);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'original_name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (strpbrk($value, '/\\:*?"<>|') !== false) {
                    $fail('Nama file tidak boleh berisi karakter pemisah path atau karakter khusus.');
                }
            }],
        ]);

        if (strtolower(pathinfo($validated['original_name'], PATHINFO_EXTENSION)) !== strtolower(pathinfo($workSheetFile->original_name, PATHINFO_EXTENSION))) {
            throw ValidationException::withMessages(['original_name' => 'Ekstensi file harus tetap sama dengan file yang diunggah.']);
        }

        $workSheetFile->update([
            'label' => trim($validated['label']),
            'original_name' => trim($validated['original_name']),
        ]);

        return response()->json(['message' => 'Nama berkas berhasil diperbarui.', 'label' => $workSheetFile->label, 'original_name' => $workSheetFile->original_name]);
    }

    public function destroyFile(WorkSheetFile $workSheetFile): JsonResponse
    {
        $workSheetFile->load('workSheet.order.service');
        abort_unless($workSheetFile->workSheet && $this->isPpatSheet($workSheetFile->workSheet), 404);

        $path = $workSheetFile->path;
        $workSheetFile->delete();
        Storage::disk('local')->delete($path);

        return response()->json(['message' => 'Berkas lembar kerja berhasil dihapus.']);
    }

    private function cleanPartyGroup(array $party, ?array $existing = null): ?array
    {
        $inputPeople = $party['people'] ?? [];
        if (! $inputPeople && $existing) {
            $inputPeople = isset($existing['people']) ? $existing['people'] : [$existing];
        }
        $people = collect($inputPeople)->map(function ($person, $index) use ($existing) {
            $oldPeople = isset($existing['people']) ? $existing['people'] : ($existing ? [$existing] : []);
            $person['documents'] = $oldPeople[$index]['documents'] ?? ($person['documents'] ?? []);
            $person = array_filter($person, fn ($value) => filled($value));

            return $person ?: null;
        })->filter()->values()->all();

        return $people ? ['people' => $people] : null;
    }

    private function cleanAllParties(array $parties, WorkSheet $sheet): ?array
    {
        if (! $parties && $sheet->parties) {
            return $sheet->parties;
        }
        $existing = $sheet->parties ?: array_values(array_filter([
            $sheet->party_one ? (isset($sheet->party_one['people']) ? $sheet->party_one : ['people' => [$sheet->party_one]]) : null,
            $sheet->party_two ? (isset($sheet->party_two['people']) ? $sheet->party_two : ['people' => [$sheet->party_two]]) : null,
        ]));
        $result = [];
        foreach (array_values($parties) as $index => $party) {
            $clean = $this->cleanPartyGroup($party, $existing[$index] ?? null);
            if ($clean) {
                $result[] = $clean;
            }
        }

        return $result ?: null;
    }

    private function partyNames(?array $party): string
    {
        $people = isset($party['people']) ? $party['people'] : ($party ? [$party] : []);

        return collect($people)->pluck('name')->filter()->implode(', ') ?: '-';
    }

    private function allPartyNames(WorkSheet $sheet): string
    {
        $groups = $sheet->parties ?: array_values(array_filter([
            $sheet->party_one ? (isset($sheet->party_one['people']) ? $sheet->party_one : ['people' => [$sheet->party_one]]) : null,
            $sheet->party_two ? (isset($sheet->party_two['people']) ? $sheet->party_two : ['people' => [$sheet->party_two]]) : null,
        ]));

        return collect($groups)
            ->flatMap(fn (array $group) => collect($group['people'] ?? [$group])->pluck('name'))
            ->filter()
            ->implode(', ') ?: '-';
    }

    private function ppatReportQuery()
    {
        return WorkSheet::query()->with(['order.service', 'order.client', 'service', 'orderProcess'])
            ->where(function ($sheets) {
                $sheets->whereHas('service', fn ($service) => $service->where('service_type', 'PPAT'))
                    ->orWhere(function ($custom) {
                        $custom->whereNull('work_sheets.service_id')->whereHas('order', function ($orders) {
                            $orders->whereHas('service', fn ($service) => $service->where('service_type', 'PPAT'))
                                ->orWhere(fn ($other) => $other->whereNull('service_id')->whereNotNull('other_service'));
                        });
                    });
            });
    }

    private function taxDisplay($amount, $date): string
    {
        if ($amount === null && ! $date) {
            return '-';
        }
        $parts = [];
        if ($amount !== null) {
            $parts[] = 'Rp '.number_format((int) $amount, 0, ',', '.');
        }
        if ($date) {
            $parts[] = $date->format('d/m/Y');
        }

        return implode(' · ', $parts);
    }

    private function fileStatusBadge(?string $status): string
    {
        $status ??= 'Drafting';
        $class = $status === 'Salinan dan sertifikat sudah diterima' ? 'success' : ($status === 'Drafting' ? 'warning' : 'info');

        return '<span class="badge badge-'.$class.'">'.e($status).'</span>';
    }

    private function invoiceDataFor(WorkSheet $workSheet): array
    {
        $order = $workSheet->order;
        $invoice = $order?->invoices?->first(fn ($invoice) => (int) $invoice->billing_order_id === (int) $order->id)
            ?? $order?->invoices?->first();

        return [
            'has_invoice' => $invoice !== null,
            'land_area' => $invoice?->land_area,
            'building_area' => $invoice?->building_area,
            'land_njop_rate' => $invoice?->land_njop_rate,
            'building_njop_rate' => $invoice?->building_njop_rate,
            'transaction_value' => $invoice?->transaction_value,
            'pph_amount' => $invoice?->pph_amount,
            'bphtb_amount' => $invoice?->bphtb_amount,
        ];
    }

    private function isPpatSheet(WorkSheet $workSheet): bool
    {
        if ($workSheet->service_id !== null) {
            return $workSheet->service?->service_type === 'PPAT';
        }

        return $workSheet->order?->service?->service_type === 'PPAT'
            || ($workSheet->order?->service_id === null && filled($workSheet->order?->other_service));
    }
}
