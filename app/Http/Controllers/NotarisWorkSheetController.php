<?php

namespace App\Http\Controllers;

use App\Models\NotarisAppearer;
use App\Models\NotarisDeed;
use App\Models\OrderProcess;
use App\Models\Service;
use App\Services\NotarisDeedNumbering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotarisWorkSheetController extends Controller
{
    public function index(): View
    {
        $processes = OrderProcess::with(['order', 'service', 'notarisDeed.appearers'])
            ->where('process_type', 'Akta')->whereHas('service', fn ($q) => $q->where('service_type', 'Notaris'))
            ->whereHas('order.invoices')
            ->latest('id')->paginate(15);
        return view('notaris.work-sheets.index', compact('processes') + ['accessibleServices' => $this->accessibleServices()]);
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
