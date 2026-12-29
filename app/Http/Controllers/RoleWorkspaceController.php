<?php

namespace App\Http\Controllers;

use App\Models\ClientFile;
use App\Models\ClientProfile;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Order;
use App\Models\OrderProcess;
use App\Models\Service;
use App\Models\WorkSheet;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class RoleWorkspaceController extends Controller
{
    public function dashboard(Request $request): View
    {
        $role = $this->serviceType($request);
        $context = $this->viewContext($role);
        $services = $role === 'PPAT'
            ? Service::query()->where('service_type', 'PPAT')->withCount(['workOrders as orders_count'])->orderBy('name')->get()
            : collect();

        $analytics = match ($role) {
            'PPAT' => $this->ppatAnalytics($request),
            'Notaris' => $this->notarisAnalytics($request),
        };
        $orderCount = $analytics['orderCount'];

        return view('workspace.dashboard', $context + ['services' => $services, 'orderCount' => $orderCount, 'analytics' => $analytics]);
    }

    private function ppatAnalytics(Request $request): array
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $start = isset($filters['start_date']) ? CarbonImmutable::parse($filters['start_date'])->startOfDay() : CarbonImmutable::now()->subMonths(11)->startOfMonth();
        $end = isset($filters['end_date']) ? CarbonImmutable::parse($filters['end_date'])->endOfDay() : CarbonImmutable::now()->endOfDay();
        abort_if($start->gt($end), 422, 'Tanggal mulai harus sebelum tanggal akhir.');

        $months = [];
        $cursor = $start->startOfMonth();
        while ($cursor->lte($end)) {
            $months[$cursor->format('Y-m')] = ['label' => $this->monthLabel($cursor), 'orders' => 0, 'worksheets' => 0, 'billed' => 0, 'paid' => 0];
            $cursor = $cursor->addMonth();
        }

        $orders = $this->ppatOrders()->whereBetween('created_at', [$start, $end]);
        $worksheets = $this->ppatWorkSheets()->whereBetween('created_at', [$start, $end]);
        $invoices = $this->ppatInvoices()->whereBetween('invoice_date', [$start->toDateString(), $end->toDateString()]);
        $payments = InvoicePayment::query()->whereHas('invoice', fn (Builder $invoice) => $this->wherePpatInvoice($invoice))
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()]);

        foreach ($this->monthlyCounts(clone $orders, 'created_at') as $row) {
            $months[$row->period]['orders'] = (int) $row->total;
        }
        foreach ($this->monthlyCounts(clone $worksheets, 'created_at') as $row) {
            $months[$row->period]['worksheets'] = (int) $row->total;
        }
        foreach ($this->monthlySums(clone $invoices, 'invoice_date', 'total_amount') as $row) {
            $months[$row->period]['billed'] = (int) $row->total;
        }
        foreach ($this->monthlyPaymentSums(clone $payments) as $row) {
            $months[$row->period]['paid'] = (int) $row->total;
        }

        $invoiceRows = (clone $invoices)->withSum('payments', 'amount')->get(['id', 'total_amount']);
        $statusRows = (clone $worksheets)->selectRaw("COALESCE(completion_status, 'Belum lengkap') as label, COUNT(*) as total")
            ->groupBy('label')->get();
        $orderStatusRows = (clone $orders)->selectRaw("COALESCE(status, 'Belum diatur') as label, COUNT(*) as total")
            ->groupBy('label')->get();
        $types = (clone $worksheets)->selectRaw("COALESCE(service_name_snapshot, 'Layanan lain') as label, COUNT(*) as total")
            ->groupBy('label')->orderByDesc('total')->limit(8)->get();
        $recentOrders = $this->ppatOrders()->withCount('services')->latest()->limit(8)->get();

        return [
            'startDate' => $start->toDateString(), 'endDate' => $end->toDateString(),
            'orderCount' => (clone $orders)->count(),
            'worksheetCount' => (clone $worksheets)->count(),
            'completeCount' => (clone $worksheets)->where('completion_status', 'Lengkap')->count(),
            'invoiceCount' => $invoiceRows->count(),
            'billedTotal' => (int) $invoiceRows->sum('total_amount'),
            'paidTotal' => (int) $payments->sum('amount'),
            'outstandingTotal' => (int) $invoiceRows->sum(fn ($invoice) => max(0, $invoice->total_amount - (int) $invoice->payments_sum_amount)),
            'monthly' => array_values($months),
            'worksheetStatuses' => $statusRows->values(),
            'orderStatuses' => $orderStatusRows->values(),
            'serviceTypes' => $types->values(),
            'recentOrders' => $recentOrders,
        ];
    }

    private function notarisAnalytics(Request $request): array
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $start = isset($filters['start_date']) ? CarbonImmutable::parse($filters['start_date'])->startOfDay() : CarbonImmutable::now()->subMonths(11)->startOfMonth();
        $end = isset($filters['end_date']) ? CarbonImmutable::parse($filters['end_date'])->endOfDay() : CarbonImmutable::now()->endOfDay();
        abort_if($start->gt($end), 422, 'Tanggal mulai harus sebelum tanggal akhir.');

        $months = [];
        $cursor = $start->startOfMonth();
        while ($cursor->lte($end)) {
            $months[$cursor->format('Y-m')] = ['label' => $this->monthLabel($cursor), 'orders' => 0, 'worksheets' => 0, 'billed' => 0, 'paid' => 0];
            $cursor = $cursor->addMonth();
        }

        $orders = $this->notarisOrders()->whereBetween('orders.created_at', [$start, $end]);
        $bookEntries = $this->notarisBookEntries()->whereBetween('order_processes.created_at', [$start, $end]);
        $invoices = $this->notarisInvoices()->whereBetween('invoices.invoice_date', [$start->toDateString(), $end->toDateString()]);
        $payments = InvoicePayment::query()
            ->whereHas('invoice.order', fn (Builder $order) => $this->whereOrderServiceType($order, 'Notaris'))
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()]);

        foreach ($this->monthlyCounts(clone $orders, 'orders.created_at') as $row) {
            $months[$row->period]['orders'] = (int) $row->total;
        }
        foreach ($this->monthlyCounts(clone $bookEntries, 'order_processes.created_at') as $row) {
            $months[$row->period]['worksheets'] = (int) $row->total;
        }
        foreach ($this->monthlySums(clone $invoices, 'invoices.invoice_date', 'invoices.total_amount') as $row) {
            $months[$row->period]['billed'] = (int) $row->total;
        }
        foreach ($this->monthlyPaymentSums(clone $payments) as $row) {
            $months[$row->period]['paid'] = (int) $row->total;
        }

        $invoiceRows = (clone $invoices)->withSum('payments', 'amount')->get(['invoices.id', 'invoices.total_amount']);
        $statusRows = (clone $bookEntries)
            ->leftJoin('notaris_deeds', 'notaris_deeds.order_process_id', '=', 'order_processes.id')
            ->selectRaw("COALESCE(notaris_deeds.file_status, 'Drafting') as label, COUNT(*) as total")
            ->groupBy('label')->get();
        $orderStatusRows = (clone $orders)->selectRaw("COALESCE(orders.status, 'Belum diatur') as label, COUNT(*) as total")
            ->groupBy('label')->get();
        $types = (clone $bookEntries)->selectRaw("COALESCE(order_processes.name_snapshot, 'Layanan lain') as label, COUNT(*) as total")
            ->groupBy('label')->orderByDesc('total')->limit(8)->get();
        $recentOrders = $this->notarisOrders()->with(['processes.service'])->whereBetween('orders.created_at', [$start, $end])
            ->latest('orders.created_at')->limit(8)->get();

        $finishedCount = (clone $bookEntries)->whereHas('notarisDeed', fn (Builder $deed) => $deed->where('file_status', 'Salinan Sudah Diterima'))->count();
        $bookEntryCount = (clone $bookEntries)->count();
        $paidTotal = (int) $payments->sum('amount');

        return [
            'startDate' => $start->toDateString(), 'endDate' => $end->toDateString(),
            'orderCount' => (clone $orders)->count(),
            'worksheetCount' => $bookEntryCount,
            'completeCount' => $finishedCount,
            'invoiceCount' => $invoiceRows->count(),
            'billedTotal' => (int) $invoiceRows->sum('total_amount'),
            'paidTotal' => $paidTotal,
            'outstandingTotal' => (int) $invoiceRows->sum(fn ($invoice) => max(0, $invoice->total_amount - (int) $invoice->payments_sum_amount)),
            'monthly' => array_values($months),
            'worksheetStatuses' => $statusRows->values(),
            'orderStatuses' => $orderStatusRows->values(),
            'serviceTypes' => $types->values(),
            'recentOrders' => $recentOrders,
        ];
    }

    private function notarisOrders(): Builder
    {
        return Order::query()->where(fn (Builder $order) => $this->whereOrderServiceType($order, 'Notaris'));
    }

    private function notarisBookEntries(): Builder
    {
        return OrderProcess::query()->where('process_type', 'Akta')
            ->where('book_entry_enabled', true)
            ->whereHas('service', fn (Builder $service) => $service->where('service_type', 'Notaris'));
    }

    private function notarisInvoices(): Builder
    {
        return Invoice::query()->whereHas('order', fn (Builder $order) => $this->whereOrderServiceType($order, 'Notaris'));
    }

    private function ppatOrders(): Builder
    {
        return Order::query()->where(fn (Builder $query) => $query
            ->whereHas('services', fn (Builder $service) => $service->where('service_type', 'PPAT'))
            ->orWhereHas('service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
            ->orWhere(fn (Builder $custom) => $custom->whereNull('service_id')->whereNotNull('other_service')));
    }

    private function ppatWorkSheets(): Builder
    {
        return WorkSheet::query()->where(fn (Builder $query) => $this->wherePpatSheet($query));
    }

    private function wherePpatSheet(Builder $query): Builder
    {
        return $query->whereHas('service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
            ->orWhere(fn (Builder $custom) => $custom->whereNull('service_id')->whereHas('order', fn (Builder $order) => $order
                ->whereHas('services', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhereHas('service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
                ->orWhere(fn (Builder $other) => $other->whereNull('service_id')->whereNotNull('other_service'))));
    }

    private function ppatInvoices(): Builder
    {
        return Invoice::query()->where(fn (Builder $invoice) => $this->wherePpatInvoice($invoice));
    }

    private function wherePpatInvoice(Builder $invoice): Builder
    {
        return $invoice->whereHas('orderProcess.service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
            ->orWhereHas('orderProcess.order.service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
            ->orWhereHas('orderProcess.order.services', fn (Builder $service) => $service->where('service_type', 'PPAT'))
            ->orWhereHas('order.service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
            ->orWhereHas('order.services', fn (Builder $service) => $service->where('service_type', 'PPAT'))
            ->orWhereHas('order.processes.service', fn (Builder $service) => $service->where('service_type', 'PPAT'))
            ->orWhereHas('order', fn (Builder $order) => $order->whereNull('service_id')->whereNotNull('other_service'))
            ->orWhereHas('workSheet', fn (Builder $sheet) => $this->wherePpatSheet($sheet));
    }

    private function monthlyCounts(Builder $query, string $dateColumn)
    {
        return $query->selectRaw($this->monthExpression($dateColumn).' as period, COUNT(*) as total')
            ->groupBy('period')->get();
    }

    private function monthlySums(Builder $query, string $dateColumn, string $sumColumn)
    {
        return $query->selectRaw($this->monthExpression($dateColumn)." as period, SUM({$sumColumn}) as total")
            ->groupBy('period')->get();
    }

    private function monthlyPaymentSums(Builder $query)
    {
        return $query->selectRaw($this->monthExpression('payment_date').' as period, SUM(amount) as total')
            ->groupBy('period')->get();
    }

    private function monthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "TO_CHAR({$column}, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }

    private function monthLabel(CarbonImmutable $date): string
    {
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return $months[$date->month - 1].' '.$date->format('y');
    }

    public function service(Request $request, Service $service): View|JsonResponse
    {
        $role = $this->serviceType($request);
        abort_unless($service->service_type === $role, 404);

        if ($role === 'PPAT') {
            $orders = Order::query()
                ->whereHas('services', fn ($query) => $query->whereKey($service->id))
                ->withCount('files')
                ->latest()
                ->paginate(15);

            return view('workspace.service', $this->viewContext($role) + [
                'service' => $service,
                'orders' => $orders,
                'clients' => collect(),
            ]);
        }

        $clientsQuery = ClientProfile::query()
            ->whereHas('orders', fn (Builder $order) => $order->where(fn (Builder $match) => $match
                ->whereHas('services', fn (Builder $linkedService) => $linkedService->whereKey($service->id))
                ->orWhereHas('service', fn (Builder $legacyService) => $legacyService->whereKey($service->id))))
            ->with(['orders' => fn ($orders) => $orders
                ->where(fn (Builder $match) => $match
                    ->whereHas('services', fn (Builder $linkedService) => $linkedService->whereKey($service->id))
                    ->orWhereHas('service', fn (Builder $legacyService) => $legacyService->whereKey($service->id)))
                ->with(['services:id,name,service_type', 'service:id,name,service_type'])])
            ->withCount(['orders as orders_count' => fn (Builder $order) => $order->where(fn (Builder $match) => $match
                ->whereHas('services', fn (Builder $linkedService) => $linkedService->whereKey($service->id))
                ->orWhereHas('service', fn (Builder $legacyService) => $legacyService->whereKey($service->id)))])
            ->orderBy('name');

        if ($request->ajax()) {
            return DataTables::eloquent($clientsQuery)
                ->addIndexColumn()
                ->addColumn('services_display', fn (ClientProfile $client) => $this->profileServiceNames($client))
                ->addColumn('client_type_display', fn (ClientProfile $client) => $this->clientTypeLabel($client->client_type))
                ->addColumn('actions', fn (ClientProfile $client) => '<a class="btn btn-sm btn-outline-primary" href="'.e(route(strtolower($role).'.clients.show', $client)).'" title="Lihat client"><i class="fas fa-eye" aria-hidden="true"></i></a>')
                ->rawColumns(['actions'])
                ->toJson();
        }

        return view('workspace.service', $this->viewContext($role) + [
            'service' => $service,
            'clients' => collect(),
        ]);
    }

    public function clients(Request $request): View|JsonResponse
    {
        $role = $this->serviceType($request);
        $clientsQuery = ClientProfile::query()
            ->whereHas('orders', fn (Builder $order) => $this->whereOrderServiceType($order, $role))
            ->with(['orders' => fn ($orders) => $orders
                ->where(fn (Builder $order) => $this->whereOrderServiceType($order, $role))
                ->with(['services:id,name,service_type', 'service:id,name,service_type'])])
            ->withCount(['orders as orders_count' => fn (Builder $order) => $this->whereOrderServiceType($order, $role)])
            ->orderBy('name');

        if ($request->ajax()) {
            return DataTables::eloquent($clientsQuery)
                ->addIndexColumn()
                ->addColumn('services_display', fn (ClientProfile $client) => $this->profileServiceNames($client))
                ->addColumn('client_type_display', fn (ClientProfile $client) => $this->clientTypeLabel($client->client_type))
                ->addColumn('actions', fn (ClientProfile $client) => '<a class="btn btn-sm btn-outline-primary" href="'.e(route(strtolower($role).'.clients.show', $client)).'" title="Lihat client"><i class="fas fa-eye" aria-hidden="true"></i></a>')
                ->rawColumns(['actions'])
                ->toJson();
        }

        return view('workspace.clients', $this->viewContext($role) + ['clients' => collect()]);
    }

    private function clientTypeLabel(?string $type): string
    {
        return ['perorangan' => 'Perorangan', 'individu' => 'Perorangan', 'badan_usaha' => 'Badan usaha/badan hukum', 'lembaga_non_ahu' => 'Lembaga non-AHU', 'kuasa' => 'Kuasa'][$type ?? ''] ?? ($type ?: '-');
    }

    public function client(Request $request, ClientProfile $client): View
    {
        $role = $this->serviceType($request);
        abort_unless($client->orders()->where(fn (Builder $order) => $this->whereOrderServiceType($order, $role))->exists(), 404);
        $client->load(['orders' => fn ($orders) => $orders
            ->where(fn (Builder $order) => $this->whereOrderServiceType($order, $role))
            ->with(['services:id,name,service_type', 'service:id,name,service_type'])
            ->latest('created_at')]);

        return view('workspace.client', $this->viewContext($role) + ['client' => $client]);
    }

    private function whereOrderServiceType(Builder $order, string $role): Builder
    {
        return $order->where(fn (Builder $match) => $match
            ->whereHas('services', fn (Builder $service) => $service->where('service_type', $role))
            ->orWhereHas('service', fn (Builder $service) => $service->where('service_type', $role)));
    }

    private function profileServiceNames(ClientProfile $client): string
    {
        return $client->orders->flatMap(fn (Order $order) => $order->services->pluck('name')
            ->push($order->service?->name))->filter()->unique()->implode(', ') ?: '-';
    }

    public function previewFile(Request $request, ClientFile $clientFile)
    {
        $role = $this->serviceType($request);
        $clientFile->load('client.service');
        abort_unless($clientFile->client?->service?->service_type === $role, 404);
        abort_unless(Storage::disk('local')->exists($clientFile->path), 404);
        $isPdf = strtolower(pathinfo($clientFile->original_name, PATHINFO_EXTENSION)) === 'pdf';

        return Storage::disk('local')->response($clientFile->path, $clientFile->original_name, [
            'Content-Type' => $clientFile->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], $isPdf ? 'inline' : 'attachment');
    }

    private function serviceType(Request $request): string
    {
        if ($request->user()->hasRole('Notaris')) {
            return 'Notaris';
        }

        if ($request->user()->hasRole('PPAT')) {
            return 'PPAT';
        }

        abort(403);
    }

    private function viewContext(string $role): array
    {
        $workspaceRoute = strtolower($role);

        return [
            'role' => $role,
            'workspaceRoute' => $workspaceRoute,
            'dashboardRoute' => $workspaceRoute.'.dashboard',
            'accessibleServices' => Service::query()
                ->where('service_type', $role)
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'service_type']),
        ];
    }
}
