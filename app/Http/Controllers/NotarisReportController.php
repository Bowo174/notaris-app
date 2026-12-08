<?php

namespace App\Http\Controllers;

use App\Models\NotarisDeed;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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

    public function download(Request $request)
    {
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']])['month'];
        $deeds = $this->query($month)->get();
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Buku Akta');
        $sheet->fromArray([['No. Bulanan', 'No. Tahunan', 'Tanggal Akta', 'Sifat Akta', 'Keterangan', 'Penghadap']], null, 'A1');
        foreach ($deeds as $index => $deed) {
            $sheet->fromArray([[$deed->monthly_number, $deed->annual_number, $deed->deed_date->format('d/m/Y'), $deed->deed_nature, $deed->description, $deed->appearers->pluck('name')->implode('; ')]], null, 'A'.($index + 2));
        }
        foreach (range('A', 'F') as $column) $sheet->getColumnDimension($column)->setAutoSize(true);
        $filename = 'Buku-Akta-Notaris-'.$month.'.xlsx';
        return response()->streamDownload(function () use ($book) { (new Xlsx($book))->save('php://output'); }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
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
