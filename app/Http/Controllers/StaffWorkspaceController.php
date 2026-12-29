<?php

namespace App\Http\Controllers;

use App\Models\NotarisDeedFile;
use App\Models\OrderProcess;
use App\Models\WorkSheet;
use App\Models\WorkSheetFile;
use App\Services\NotarisDeedNumbering;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class StaffWorkspaceController extends Controller
{
    public function tasks(Request $request): View|JsonResponse
    {
        return $this->listing($request, true);
    }

    public function workSheets(Request $request): View|JsonResponse
    {
        return $this->listing($request, false);
    }

    private function listing(Request $request, bool $tasksOnly): View|JsonResponse
    {
        $records = $this->records($request, $tasksOnly);
        if ($request->ajax()) {
            return DataTables::collection($records)
                ->addIndexColumn()
                ->addColumn('action', function (object $record) {
                    if ($record->is_complete) {
                        return '<span class="badge badge-success">Lengkap</span>';
                    }

                    $url = route('staff.work-sheets.edit', [strtolower($record->workspace), $record->source_id]);

                    return '<a class="btn btn-sm btn-outline-primary" href="'.e($url).'"><i class="fas fa-pen mr-1" aria-hidden="true"></i>Validasi &amp; Lengkapi</a>';
                })
                ->rawColumns(['action'])
                ->toJson();
        }

        return view('staff.work-sheets.index', [
            'role' => 'Staff',
            'dashboardRoute' => 'staff.dashboard',
            'tasksOnly' => $tasksOnly,
            'records' => $records,
        ]);
    }

    public function edit(string $workspace, int $source): View
    {
        $workspace = $this->authorizeWorkspace($workspace);

        if ($workspace === 'PPAT') {
            $sheet = WorkSheet::query()->with(['order.service', 'order.services', 'order.invoices', 'service', 'files', 'orderProcess'])
                ->findOrFail($source);
            abort_unless($this->isPpatSheet($sheet) && $sheet->completion_status !== 'Lengkap', 404);
            $view = app(PpatWorkSheetController::class)->edit($sheet);
        } else {
            $process = OrderProcess::query()->with(['order', 'service', 'notarisDeed.appearers', 'notarisDeed.files'])
                ->findOrFail($source);
            abort_unless($this->isNotarisProcess($process) && ! $this->notarisComplete($process), 404);
            $view = app(NotarisWorkSheetController::class)->edit($process);
        }

        return $view->with([
            'role' => 'Staff',
            'workspaceRoute' => 'staff',
            'dashboardRoute' => 'staff.dashboard',
            'staffMode' => true,
            'staffWorkspace' => strtolower($workspace),
            'staffSourceId' => $source,
        ]);
    }

    public function update(Request $request, string $workspace, int $source): RedirectResponse
    {
        $workspace = $this->authorizeWorkspace($workspace);
        $request->validate([
            'staff_validation_confirmed' => ['accepted'],
        ], [
            'staff_validation_confirmed.accepted' => 'Centang konfirmasi setelah memeriksa data sebelum mengirim ke data resmi.',
        ]);

        if ($workspace === 'PPAT') {
            $sheet = WorkSheet::query()->with(['order.service', 'order.services', 'order.invoices', 'service', 'orderProcess'])->findOrFail($source);
            abort_unless($this->isPpatSheet($sheet) && $sheet->completion_status !== 'Lengkap', 404);
            app(PpatWorkSheetController::class)->update($request, $sheet);
        } else {
            $process = OrderProcess::query()->with(['order', 'service', 'notarisDeed.appearers', 'notarisDeed.files'])->findOrFail($source);
            abort_unless($this->isNotarisProcess($process) && ! $this->notarisComplete($process), 404);
            app(NotarisWorkSheetController::class)->update($request, $process, app(NotarisDeedNumbering::class));
        }

        return redirect()->route('staff.tasks.index')->with('success', 'Data berhasil dikirim ke lembar kerja resmi.');
    }

    public function previewFile(string $workspace, int $file)
    {
        $workspace = $this->authorizeWorkspace($workspace);

        if ($workspace === 'PPAT') {
            $workSheetFile = WorkSheetFile::query()->with(['workSheet.service', 'workSheet.orderProcess.service', 'workSheet.order.service'])->findOrFail($file);
            abort_unless($workSheetFile->workSheet && $this->isPpatSheet($workSheetFile->workSheet), 404);

            return app(PpatWorkSheetController::class)->previewFile($workSheetFile);
        }

        $deedFile = NotarisDeedFile::query()->with('deed.orderProcess.service')->findOrFail($file);
        abort_unless($deedFile->deed?->orderProcess && $this->isNotarisProcess($deedFile->deed->orderProcess), 404);

        return app(NotarisWorkSheetController::class)->previewFile($deedFile);
    }

    private function records(Request $request, bool $tasksOnly): Collection
    {
        $user = $request->user();
        $allowed = collect(['PPAT', 'Notaris'])->filter(fn (string $workspace) => $user->getAllPermissions()->contains('name', $this->permissionName($workspace)));
        $records = collect();

        if ($allowed->contains('PPAT')) {
            $sheets = WorkSheet::query()->with(['order.service', 'order.services', 'orderProcess.service', 'service'])
                ->where(function ($query) {
                    $query->whereHas('service', fn ($service) => $service->where('service_type', 'PPAT'))
                        ->orWhereHas('orderProcess.service', fn ($service) => $service->where('service_type', 'PPAT'))
                        ->orWhereHas('order.service', fn ($service) => $service->where('service_type', 'PPAT'))
                        ->orWhereHas('order.services', fn ($service) => $service->where('service_type', 'PPAT'));
                })->get();

            foreach ($sheets as $sheet) {
                $complete = $sheet->completion_status === 'Lengkap';
                $records->push((object) [
                    'workspace' => 'PPAT', 'source_id' => $sheet->id, 'order_code' => $sheet->order?->order_code ?? '-',
                    'applicant' => $sheet->order?->client_name_snapshot ?? '-',
                    'service_name' => $sheet->service_name_snapshot ?: $sheet->service?->name ?: $sheet->order?->other_service ?: '-',
                    'action_name' => $sheet->orderProcess?->process_type ?: 'Akta',
                    'deed_date' => $sheet->deed_date?->format('d/m/Y') ?? '-',
                    'status' => $sheet->completion_status ?: 'Belum lengkap', 'is_complete' => $complete,
                    'updated_at' => $sheet->updated_at?->format('Y-m-d H:i:s') ?? '',
                ]);
            }
        }

        if ($allowed->contains('Notaris')) {
            $processes = OrderProcess::query()->with(['order', 'service', 'notarisDeed.appearers'])
                ->where('process_type', 'Akta')->where('book_entry_enabled', true)
                ->whereHas('service', fn ($service) => $service->where('service_type', 'Notaris'))
                ->get();

            foreach ($processes as $process) {
                $complete = $this->notarisComplete($process);
                $records->push((object) [
                    'workspace' => 'Notaris', 'source_id' => $process->id, 'order_code' => $process->order?->order_code ?? '-',
                    'applicant' => $process->order?->client_name_snapshot ?? '-',
                    'service_name' => $process->service?->name ?: $process->name_snapshot ?: '-',
                    'action_name' => $process->action_snapshot ?: 'Akta',
                    'deed_date' => $process->notarisDeed?->deed_date?->format('d/m/Y') ?? '-',
                    'status' => $complete ? 'Lengkap' : 'Perlu dilengkapi', 'is_complete' => $complete,
                    'updated_at' => $process->updated_at?->format('Y-m-d H:i:s') ?? '',
                ]);
            }
        }

        if ($tasksOnly) {
            $records = $records->where('is_complete', false);
        }

        return $records->sortByDesc('updated_at')->values();
    }

    private function authorizeWorkspace(string $workspace): string
    {
        $workspace = strtolower($workspace) === 'ppat' ? 'PPAT' : (strtolower($workspace) === 'notaris' ? 'Notaris' : abort(404));
        abort_unless(auth()->user()->getAllPermissions()->contains('name', $this->permissionName($workspace)), 403);

        return $workspace;
    }

    private function permissionName(string $workspace): string
    {
        return 'staff.'.strtolower($workspace).'.work-sheets';
    }

    private function isPpatSheet(WorkSheet $sheet): bool
    {
        return $sheet->service?->service_type === 'PPAT'
            || $sheet->orderProcess?->service?->service_type === 'PPAT'
            || $sheet->order?->service?->service_type === 'PPAT'
            || $sheet->order?->services?->contains('service_type', 'PPAT');
    }

    private function isNotarisProcess(OrderProcess $process): bool
    {
        return $process->process_type === 'Akta' && $process->book_entry_enabled && $process->service?->service_type === 'Notaris';
    }

    private function notarisComplete(OrderProcess $process): bool
    {
        $deed = $process->notarisDeed;

        return $deed !== null && filled($deed->deed_date) && filled($deed->deed_nature) && $deed->isComplete();
    }
}
