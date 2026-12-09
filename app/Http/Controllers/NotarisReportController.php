<?php

namespace App\Http\Controllers;

use App\Models\NotarisDeed;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\NotarisMonthlyReportDocument;
use PhpOffice\PhpWord\IOFactory;

class NotarisReportController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->validate(['month' => ['nullable', 'date_format:Y-m']])['month'] ?? now()->format('Y-m');
        $deeds = $this->query($month)->get();
        return view('notaris.reports.monthly', compact('deeds', 'month') + [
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
