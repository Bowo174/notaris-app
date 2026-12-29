<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderProcess;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkSheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        if ($request->user()->hasRole('Admin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($request->user()->hasRole('Staff')) {
            return redirect()->route('staff.dashboard');
        }

        if ($request->user()->hasRole('Notaris')) {
            return redirect()->route('notaris.dashboard');
        }

        if ($request->user()->hasRole('PPAT')) {
            return redirect()->route('ppat.dashboard');
        }

        abort(403);
    }

    public function admin(): View
    {
        $roleSummary = collect(['Notaris', 'PPAT'])->mapWithKeys(function (string $role): array {
            $orders = Order::query()->whereHas('services', fn ($query) => $query->where('service_type', $role));
            $invoices = Invoice::query()->whereHas('order.services', fn ($query) => $query->where('service_type', $role));
            $bookCount = $role === 'Notaris'
                ? OrderProcess::query()->where('process_type', 'Akta')->where('book_entry_enabled', true)
                    ->whereHas('service', fn ($query) => $query->where('service_type', 'Notaris'))->count()
                : WorkSheet::query()->whereHas('service', fn ($query) => $query->where('service_type', 'PPAT'))->count();

            return [$role => [
                'users' => User::role($role)->count(),
                'services' => Service::query()->where('service_type', $role)->count(),
                'orders' => $orders->count(),
                'invoices' => $invoices->count(),
                'invoice_total' => (int) $invoices->sum('total_amount'),
                'book_count' => $bookCount,
            ]];
        });

        return view('dashboard.index', [
            'role' => 'Admin',
            'dashboardRoute' => 'admin.dashboard',
            'roleSummary' => $roleSummary,
            'recentUsers' => User::query()->with('roles')->latest('id')->limit(8)->get(),
            'userCounts' => [
                'total' => User::count(),
                'admin' => User::role('Admin')->count(),
                'staff' => User::role('Staff')->count(),
            ],
        ]);
    }

    public function staff(): RedirectResponse
    {
        return redirect()->route('staff.tasks.index');
    }
}
