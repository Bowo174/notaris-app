<?php

namespace App\Http\Controllers;

use App\Models\NotarisDeed;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\NotarisMonthlyReportDocument;
use PhpOffice\PhpWord\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class NotarisReportController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $month = $request->validate(['month' => ['nullable', 'date_format:Y-m']])['month'] ?? now()->format('Y-m');
        if ($request->ajax()) {
            return DataTables::eloquent($this->query($month))
                ->addIndexColumn()
                ->addColumn('party_names', fn (NotarisDeed $deed) => collect([$deed->appearers->pluck('name')->filter()->implode(', '), $deed->order?->related_parties])->filter()->implode(', '))
                ->editColumn('deed_date', fn (NotarisDeed $deed) => $deed->deed_date?->format('Y-m-d') ?? null)
                ->filterColumn('party_names', function ($query, $keyword) {
                    $query->where(function ($partyQuery) use ($keyword) {
                        $partyQuery->whereHas('appearers', fn ($people) => $people->where('name', 'like', "%{$keyword}%"))
                            ->orWhereHas('order', fn ($order) => $order->where('related_parties', 'like', "%{$keyword}%"));
                    });
                })
                ->toJson();
        }

        return view('notaris.reports.monthly', compact('month') + [
            'accessibleServices' => Service::query()->where('service_type', 'Notaris')->orderBy('name')->get(['id', 'code', 'name', 'service_type']),
        ]);
    }

    public function download(Request $request, NotarisMonthlyReportDocument $document)
    {
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']])['month'];
        $deeds = $this->query($month)->get();
        $word = $document->build($deeds, $month);
        $filename = 'Buku-Akta-Notaris-'.$month.'.docx';
        return response()->streamDownload(function () use ($word) {
            IOFactory::createWriter($word, 'Word2007')->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
    }

    private function query(string $month)
    {
        return NotarisDeed::with(['order', 'appearers'])
            ->whereYear('deed_date', substr($month, 0, 4))->whereMonth('deed_date', substr($month, 5, 2))
            ->whereHas('appearers')
            ->whereDoesntHave('appearers', fn ($q) => $q->whereNull('name')->orWhere('name', '')
                ->orWhereNull('birth_place')->orWhere('birth_place', '')
                ->orWhereNull('birth_date')->orWhereNull('occupation')->orWhere('occupation', '')
                ->orWhereNull('address')->orWhere('address', '')
                ->orWhereNull('nik')->orWhereRaw('CHAR_LENGTH(nik) != 16'))
            ->whereHas('order.services', fn ($q) => $q->where('service_type', 'Notaris'))
            ->orderBy('deed_date')->orderBy('monthly_number');
    }
}
