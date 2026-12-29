<?php

namespace App\Http\Controllers;

use App\Models\NotarisAppearer;
use App\Models\NotarisDeed;
use App\Models\NotarisDeedFile;
use App\Models\OrderProcess;
use App\Models\Service;
use App\Services\NotarisDeedNumbering;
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

class NotarisWorkSheetController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = OrderProcess::query()->select('order_processes.*')->with(['order', 'service', 'notarisDeed.appearers'])
            ->where('process_type', 'Akta')->whereHas('service', fn ($q) => $q->where('service_type', 'Notaris'))
            ->where('book_entry_enabled', true)
            ->latest('order_processes.id');

        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('order_code', fn (OrderProcess $process) => $process->order?->order_code ?? '-')
                ->addColumn('client_name', fn (OrderProcess $process) => $process->order?->client_name_snapshot ?? '-')
                ->addColumn('process_display', fn (OrderProcess $process) => trim(($process->service?->name ?: $process->name_snapshot).($process->action_snapshot ? ' · '.$process->action_snapshot : '')))
                ->addColumn('deed_date_display', fn (OrderProcess $process) => $process->notarisDeed?->deed_date?->format('d/m/Y') ?? '-')
                ->addColumn('qr_display', fn (OrderProcess $process) => $process->notarisDeed?->deed_date
                    ? '<a href="'.e(route('notaris.work-sheets.qr', $process)).'" download="NOTARIS-'.$process->id.'-QR.jpg" title="Unduh barcode"><img src="'.e(route('notaris.work-sheets.qr', $process)).'" alt="Barcode akta '.$process->id.'" width="64" height="64" loading="lazy"></a>'
                    : '-')
                ->addColumn('monthly_number_display', fn (OrderProcess $process) => $process->notarisDeed?->monthly_number ?? '-')
                ->addColumn('deed_nature_display', fn (OrderProcess $process) => $process->notarisDeed?->deed_nature ?? '-')
                ->addColumn('appearers_display', fn (OrderProcess $process) => $process->notarisDeed?->appearers->pluck('name')->implode(', ') ?: '-')
                ->addColumn('completion_status', fn (OrderProcess $process) => $this->fileStatusBadge($process->notarisDeed?->file_status))
                ->addColumn('actions', function (OrderProcess $process) {
                    $processId = (int) $process->id;
                    $actions = '<a class="btn btn-sm btn-outline-secondary mr-1" href="'.e(route('notaris.work-sheets.show', $process)).'" title="Lihat detail" aria-label="Lihat detail"><i class="fas fa-eye" aria-hidden="true"></i></a>';
                    $actions .= '<a class="btn btn-sm btn-outline-primary mr-1" href="'.e(url('/notaris/lembar-kerja/'.$processId.'/edit')).'" title="Lengkapi" aria-label="Lengkapi"><i class="fas fa-pen" aria-hidden="true"></i></a>';
                    $actions .= ' <form method="POST" action="'.e(url('/notaris/buku-akta/proses/'.$processId)).'" class="d-inline js-delete-notaris-deed" data-deed-number="'.e((string) ($process->notarisDeed?->monthly_number ?? '-')).'">'
                        .'<input type="hidden" name="_token" value="'.e(csrf_token()).'"><input type="hidden" name="_method" value="DELETE">'
                        .'<button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus dari Buku Akta" aria-label="Hapus dari Buku Akta"><i class="fas fa-trash" aria-hidden="true"></i></button></form>';

                    return $actions;
                })
                ->filterColumn('process_display', function ($query, $keyword) {
                    $query->where(fn ($processes) => $processes->where('name_snapshot', 'like', "%{$keyword}%")
                        ->orWhere('action_snapshot', 'like', "%{$keyword}%")
                        ->orWhereHas('service', fn ($service) => $service->where('name', 'like', "%{$keyword}%")));
                })
                ->filterColumn('appearers_display', fn ($query, $keyword) => $query->whereHas('notarisDeed.appearers', fn ($person) => $person->where('name', 'like', "%{$keyword}%")))
                ->rawColumns(['completion_status', 'qr_display', 'actions'])
                ->toJson();
        }

        return view('notaris.work-sheets.index', ['accessibleServices' => $this->accessibleServices()]);
    }

    public function edit(OrderProcess $process): View
    {
        abort_unless($this->isNotarisAct($process), 404);
        $process->load(['order', 'service', 'notarisDeed.appearers', 'notarisDeed.files']);

        return view('notaris.work-sheets.edit', ['process' => $process, 'natures' => config('notaris.deed_natures'), 'accessibleServices' => $this->accessibleServices()]);
    }

    public function show(OrderProcess $process): View
    {
        abort_unless($this->isNotarisAct($process), 404);
        $process->load(['order', 'service', 'notarisDeed.appearers', 'notarisDeed.files']);

        return view('notaris.work-sheets.show', ['process' => $process, 'accessibleServices' => $this->accessibleServices()]);
    }

    public function downloadQr(OrderProcess $process)
    {
        abort_unless($this->isNotarisAct($process), 404);
        $process->load('notarisDeed');
        abort_unless($process->notarisDeed?->deed_date, 404);

        $path = route('notaris.work-sheets.show', $process, false);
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
        abort_if($image === false, 500, 'Barcode gagal dibuat.');

        ob_start();
        imagejpeg($image, null, 100);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        return response($jpeg, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="NOTARIS-'.$process->id.'-QR.jpg"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, OrderProcess $process, NotarisDeedNumbering $numbering): RedirectResponse
    {
        abort_unless($this->isNotarisAct($process), 404);
        $data = $request->validate([
            'deed_date' => ['required', 'date'], 'deed_nature' => ['required', 'string', Rule::in(config('notaris.deed_natures'))],
            'file_status' => ['required', Rule::in(['Drafting', 'Sudah Ditandatangani', 'Cetak Salinan', 'Salinan Sudah Diterima'])],
            'description' => ['nullable', 'string', 'max:255'],
            'appearers' => ['required', 'array', 'min:1', 'max:6'],
            'appearers.*.name' => ['required', 'string', 'max:255'],
            'appearers.*.birth_place' => ['required', 'string', 'max:255'],
            'appearers.*.birth_date' => ['required', 'date'],
            'appearers.*.occupation' => ['required', 'string', 'max:255'],
            'appearers.*.address' => ['required', 'string', 'max:2000'],
            'appearers.*.nik' => ['required', 'digits:16', 'distinct'],
            'documents' => ['sometimes', 'array', 'max:20'],
            'documents.*.label' => ['required', 'string', 'max:255'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'appearers.*.nik.digits' => 'NIK setiap penghadap harus tepat 16 digit angka.',
            'appearers.*.nik.distinct' => 'NIK penghadap tidak boleh diulang dalam satu akta.',
            'appearers.*.required' => 'Data setiap penghadap wajib dilengkapi.',
            'documents.max' => 'Maksimal 20 berkas lainnya dalam satu kali penyimpanan.',
            'documents.*.file.mimes' => 'Berkas harus berformat PDF, DOC, atau DOCX.',
            'documents.*.file.max' => 'Ukuran setiap berkas maksimal 10 MB.',
        ]);

        DB::transaction(function () use ($data, $process, $numbering) {
            $appearerIds = collect($data['appearers'])->map(fn ($person) => NotarisAppearer::firstOrCreate($person)->id)->all();
            $deed = NotarisDeed::where('order_process_id', $process->id)->lockForUpdate()->first();
            $oldYear = $deed?->deed_date?->format('Y');
            if (! $deed) {
                $deed = new NotarisDeed(['order_id' => $process->order_id, 'order_process_id' => $process->id, 'monthly_number' => 0, 'annual_number' => 0]);
            }
            $deed->fill(['deed_date' => $data['deed_date'], 'deed_nature' => $data['deed_nature'], 'description' => $data['description'] ?? null, 'file_status' => $data['file_status']])->save();
            $deed->appearers()->sync(collect($appearerIds)->values()->mapWithKeys(fn ($id, $index) => [$id => ['position' => $index + 1]])->all());
            foreach (array_unique(array_filter([$oldYear, $deed->deed_date->format('Y')])) as $year) {
                $this->recalculateNumbers($year, $numbering);
            }
        });
        $deed = $process->notarisDeed()->firstOrFail();
        foreach ($data['documents'] ?? [] as $document) {
            $upload = $document['file'];
            $path = $upload->store("notaris-deed-files/{$deed->id}", 'local');
            $deed->files()->create([
                'label' => trim($document['label']),
                'original_name' => $upload->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $upload->getMimeType() ?: 'application/octet-stream',
                'size' => $upload->getSize(),
            ]);
        }

        return redirect()->route('notaris.work-sheets.index')->with('success', 'Data buku akta berhasil disimpan.');
    }

    public function previewFile(NotarisDeedFile $deedFile)
    {
        $deedFile->load('deed.orderProcess.service');
        abort_unless($deedFile->deed?->orderProcess && $this->isNotarisAct($deedFile->deed->orderProcess), 404);
        abort_unless(Storage::disk('local')->exists($deedFile->path), 404);
        $isPdf = strtolower(pathinfo($deedFile->original_name, PATHINFO_EXTENSION)) === 'pdf';

        return Storage::disk('local')->response($deedFile->path, $deedFile->original_name, [
            'Content-Type' => $deedFile->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], $isPdf ? 'inline' : 'attachment');
    }

    public function updateFile(Request $request, NotarisDeedFile $deedFile): JsonResponse
    {
        $deedFile->load('deed.orderProcess.service');
        abort_unless($deedFile->deed?->orderProcess && $this->isNotarisAct($deedFile->deed->orderProcess), 404);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'original_name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (strpbrk($value, '/\\:*?"<>|') !== false) {
                    $fail('Nama file tidak boleh berisi karakter pemisah path atau karakter khusus.');
                }
            }],
        ]);
        if (strtolower(pathinfo($data['original_name'], PATHINFO_EXTENSION)) !== strtolower(pathinfo($deedFile->original_name, PATHINFO_EXTENSION))) {
            throw ValidationException::withMessages(['original_name' => 'Ekstensi file harus tetap sama dengan file yang diunggah.']);
        }

        $deedFile->update(['label' => trim($data['label']), 'original_name' => trim($data['original_name'])]);

        return response()->json(['message' => 'Nama berkas berhasil diperbarui.', 'label' => $deedFile->label, 'original_name' => $deedFile->original_name]);
    }

    public function destroyFile(NotarisDeedFile $deedFile): JsonResponse
    {
        $deedFile->load('deed.orderProcess.service');
        abort_unless($deedFile->deed?->orderProcess && $this->isNotarisAct($deedFile->deed->orderProcess), 404);
        $path = $deedFile->path;
        $deedFile->delete();
        Storage::disk('local')->delete($path);

        return response()->json(['message' => 'Berkas Buku Akta berhasil dihapus.']);
    }

    public function removeFromBook(OrderProcess $process, NotarisDeedNumbering $numbering): RedirectResponse
    {
        abort_unless($this->isNotarisAct($process), 404);
        $deed = $process->notarisDeed()->first();
        $year = $deed?->deed_date?->format('Y');
        $paths = $deed?->files()->pluck('path')->all() ?? [];

        DB::transaction(function () use ($process, $deed, $year, $numbering) {
            $deed?->delete();
            $process->update(['book_entry_enabled' => false]);
            if ($year) {
                $this->recalculateNumbers($year, $numbering);
            }
        });
        Storage::disk('local')->delete($paths);

        return redirect()->route('notaris.work-sheets.index')->with('success', 'Entri berhasil dihapus dari Buku Akta. Pemesanan dan Invoice tetap tersimpan.');
    }

    private function isNotarisAct(OrderProcess $process): bool
    {
        return $process->process_type === 'Akta'
            && $process->service()->where('service_type', 'Notaris')->exists();
    }

    private function fileStatusBadge(?string $status): string
    {
        $status ??= 'Drafting';
        $class = $status === 'Salinan Sudah Diterima' ? 'success' : ($status === 'Drafting' ? 'warning' : 'info');

        return '<span class="badge badge-'.$class.'">'.e($status).'</span>';
    }

    private function accessibleServices()
    {
        return Service::query()->where('service_type', 'Notaris')->orderBy('name')->get(['id', 'code', 'name', 'service_type']);
    }

    private function recalculateNumbers(string $year, NotarisDeedNumbering $numbering): void
    {
        $deeds = NotarisDeed::whereYear('deed_date', $year)->orderBy('deed_date')->orderBy('id')->lockForUpdate()->get();
        foreach ($numbering->forYear($deeds->map(fn ($deed) => ['id' => $deed->id, 'deed_date' => $deed->deed_date])) as $id => $numbers) {
            NotarisDeed::whereKey($id)->update($numbers);
        }
    }
}
