<?php

namespace App\Http\Controllers;

use App\Models\NotarisAppearer;
use App\Models\NotarisDeed;
use App\Models\OrderProcess;
use App\Models\Service;
use App\Services\NotarisDeedNumbering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class NotarisWorkSheetController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = OrderProcess::with(['order', 'service', 'notarisDeed.appearers'])
            ->where('process_type', 'Akta')->whereHas('service', fn ($q) => $q->where('service_type', 'Notaris'))
            ->whereHas('order.invoices')
            ->latest('order_processes.id');

        if ($request->ajax()) {
            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('order_code', fn (OrderProcess $process) => $process->order?->order_code ?? '-')
                ->addColumn('client_name', fn (OrderProcess $process) => $process->order?->client_name_snapshot ?? '-')
                ->addColumn('process_display', fn (OrderProcess $process) => trim(($process->service?->name ?: $process->name_snapshot).($process->action_snapshot ? ' · '.$process->action_snapshot : '')))
                ->addColumn('deed_date_display', fn (OrderProcess $process) => $process->notarisDeed?->deed_date?->format('d/m/Y') ?? '-')
                ->addColumn('monthly_number_display', fn (OrderProcess $process) => $process->notarisDeed?->monthly_number ?? '-')
                ->addColumn('deed_nature_display', fn (OrderProcess $process) => $process->notarisDeed?->deed_nature ?? '-')
                ->addColumn('appearers_display', fn (OrderProcess $process) => $process->notarisDeed?->appearers->pluck('name')->implode(', ') ?: '-')
                ->addColumn('completion_status', fn (OrderProcess $process) => '<span class="badge badge-'.($process->notarisDeed?->isComplete() ? 'success' : 'warning').'">'.($process->notarisDeed?->isComplete() ? 'Lengkap' : 'Belum lengkap').'</span>')
                ->addColumn('actions', function (OrderProcess $process) {
                    $actions = '<a class="btn btn-sm btn-outline-primary" href="'.e(route('notaris.work-sheets.edit', $process)).'" title="Lengkapi" aria-label="Lengkapi"><i class="fas fa-pen" aria-hidden="true"></i></a>';
                    if ($process->notarisDeed) {
                        $actions .= ' <form method="POST" action="'.e(route('notaris.work-sheets.destroy', $process->notarisDeed)).'" class="d-inline js-delete-notaris-deed" data-deed-number="'.e((string) $process->notarisDeed->monthly_number).'">'
                            .'<input type="hidden" name="_token" value="'.e(csrf_token()).'"><input type="hidden" name="_method" value="DELETE">'
                            .'<button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus dari Buku Akta" aria-label="Hapus dari Buku Akta"><i class="fas fa-trash" aria-hidden="true"></i></button></form>';
                    }
                    return $actions;
                })
                ->filterColumn('process_display', function ($query, $keyword) {
                    $query->where(fn ($processes) => $processes->where('name_snapshot', 'like', "%{$keyword}%")
                        ->orWhere('action_snapshot', 'like', "%{$keyword}%")
                        ->orWhereHas('service', fn ($service) => $service->where('name', 'like', "%{$keyword}%")));
                })
                ->filterColumn('appearers_display', fn ($query, $keyword) => $query->whereHas('notarisDeed.appearers', fn ($person) => $person->where('name', 'like', "%{$keyword}%")))
                ->rawColumns(['completion_status', 'actions'])
                ->toJson();
        }

        return view('notaris.work-sheets.index', ['accessibleServices' => $this->accessibleServices()]);
    }

    public function edit(OrderProcess $process): View
    {
        abort_unless($this->isNotarisAct($process), 404);
        $process->load(['order', 'service', 'notarisDeed.appearers']);
        return view('notaris.work-sheets.edit', ['process' => $process, 'natures' => config('notaris.deed_natures'), 'accessibleServices' => $this->accessibleServices()]);
    }

    public function update(Request $request, OrderProcess $process, NotarisDeedNumbering $numbering): RedirectResponse
    {
        abort_unless($this->isNotarisAct($process), 404);
        $data = $request->validate([
            'deed_date' => ['required', 'date'], 'deed_nature' => ['required', 'string', Rule::in(config('notaris.deed_natures'))],
            'description' => ['nullable', 'string', 'max:255'],
            'appearers' => ['required', 'array', 'min:1', 'max:6'],
            'appearers.*.name' => ['required', 'string', 'max:255'],
            'appearers.*.birth_place' => ['required', 'string', 'max:255'],
            'appearers.*.birth_date' => ['required', 'date'],
            'appearers.*.occupation' => ['required', 'string', 'max:255'],
            'appearers.*.address' => ['required', 'string', 'max:2000'],
            'appearers.*.nik' => ['required', 'digits:16', 'distinct'],
        ], [
            'appearers.*.nik.digits' => 'NIK setiap penghadap harus tepat 16 digit angka.',
            'appearers.*.nik.distinct' => 'NIK penghadap tidak boleh diulang dalam satu akta.',
            'appearers.*.required' => 'Data setiap penghadap wajib dilengkapi.',
        ]);

        DB::transaction(function () use ($data, $process, $numbering) {
            $appearerIds = collect($data['appearers'])->map(fn ($person) => NotarisAppearer::firstOrCreate($person)->id)->all();
            $deed = NotarisDeed::where('order_process_id', $process->id)->lockForUpdate()->first();
            $oldYear = $deed?->deed_date?->format('Y');
            if (! $deed) {
                $deed = new NotarisDeed(['order_id' => $process->order_id, 'order_process_id' => $process->id, 'monthly_number' => 0, 'annual_number' => 0]);
            }
            $deed->fill(['deed_date' => $data['deed_date'], 'deed_nature' => $data['deed_nature'], 'description' => $data['description'] ?? null])->save();
            $deed->appearers()->sync(collect($appearerIds)->values()->mapWithKeys(fn ($id, $index) => [$id => ['position' => $index + 1]])->all());
            foreach (array_unique(array_filter([$oldYear, $deed->deed_date->format('Y')])) as $year) $this->recalculateNumbers($year, $numbering);
        });
        return redirect()->route('notaris.work-sheets.index')->with('success', 'Data buku akta berhasil disimpan.');
    }

    public function destroy(NotarisDeed $deed, NotarisDeedNumbering $numbering): RedirectResponse
    {
        $deed->load('order.services');
        abort_unless($deed->order && $deed->order->services->contains('service_type', 'Notaris'), 404);
        $year = $deed->deed_date->format('Y');

        DB::transaction(function () use ($deed, $year, $numbering) {
            $deed->delete();
            $this->recalculateNumbers($year, $numbering);
        });

        return redirect()->route('notaris.work-sheets.index')->with('success', 'Data Buku Akta berhasil dihapus.');
    }

    private function isNotarisAct(OrderProcess $process): bool
    {
        return $process->process_type === 'Akta'
            && $process->service()->where('service_type', 'Notaris')->exists()
            && $process->order()->whereHas('invoices')->exists();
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
