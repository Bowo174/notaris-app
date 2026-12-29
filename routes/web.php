<?php

use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PpatOrderController;
use App\Http\Controllers\PpatInvoiceController;
use App\Http\Controllers\PpatWorkSheetController;
use App\Http\Controllers\NotarisOrderController;
use App\Http\Controllers\NotarisInvoiceController;
use App\Http\Controllers\NotarisWorkSheetController;
use App\Http\Controllers\NotarisReportController;
use App\Http\Controllers\RoleWorkspaceController;
use App\Http\Controllers\StaffWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->middleware('auth')->name('home');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/admin', [DashboardController::class, 'admin'])->middleware(['auth', 'role:Admin'])->name('admin.dashboard');
Route::get('/staff', [DashboardController::class, 'staff'])->middleware(['auth', 'role:Staff'])->name('staff.dashboard');
Route::middleware(['auth', 'role:Staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/task', [StaffWorkspaceController::class, 'tasks'])->name('tasks.index');
    Route::get('/lembar-kerja', [StaffWorkspaceController::class, 'workSheets'])->name('work-sheets.index');
    Route::get('/lembar-kerja/berkas/{workspace}/{file}', [StaffWorkspaceController::class, 'previewFile'])
        ->whereIn('workspace', ['ppat', 'notaris'])->whereNumber('file')->name('work-sheets.files.preview');
    Route::get('/lembar-kerja/{workspace}/{source}/edit', [StaffWorkspaceController::class, 'edit'])
        ->whereIn('workspace', ['ppat', 'notaris'])->whereNumber('source')->name('work-sheets.edit');
    Route::patch('/lembar-kerja/{workspace}/{source}', [StaffWorkspaceController::class, 'update'])
        ->whereIn('workspace', ['ppat', 'notaris'])->whereNumber('source')->name('work-sheets.update');
});

Route::middleware(['auth', 'role:Notaris'])->prefix('notaris')->name('notaris.')->group(function () {
    Route::get('/', [RoleWorkspaceController::class, 'dashboard'])->name('dashboard');
    Route::get('/pemesanan', [NotarisOrderController::class, 'index'])->name('orders.index');
    Route::post('/pemesanan/{order}/buku-akta', [NotarisOrderController::class, 'addToBook'])->name('orders.book-akta.store');
    Route::get('/pemesanan/tambah', [NotarisOrderController::class, 'create'])->name('orders.create');
    Route::post('/pemesanan', [NotarisOrderController::class, 'store'])->name('orders.store');
    Route::get('/pemesanan/{order}/edit', [NotarisOrderController::class, 'edit'])->name('orders.edit');
    Route::patch('/pemesanan/{order}', [NotarisOrderController::class, 'update'])->name('orders.update');
    Route::delete('/pemesanan/{order}', [NotarisOrderController::class, 'destroy'])->name('orders.destroy');
    Route::get('/pemesanan/{order}', [NotarisOrderController::class, 'show'])->name('orders.show');
    Route::get('/invoice', [NotarisInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoice/tambah', [NotarisInvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoice', [NotarisInvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoice/{invoice}/edit', [NotarisInvoiceController::class, 'edit'])->name('invoices.edit');
    Route::patch('/invoice/{invoice}', [NotarisInvoiceController::class, 'update'])->name('invoices.update');
    Route::delete('/invoice/{invoice}', [NotarisInvoiceController::class, 'destroy'])->name('invoices.destroy');
    Route::post('/invoice/{invoice}/payments', [NotarisInvoiceController::class, 'addPayment'])->name('invoices.payments.store');
    Route::get('/lembar-kerja', [NotarisWorkSheetController::class, 'index'])->name('work-sheets.index');
    Route::get('/lembar-kerja/berkas/{deedFile}', [NotarisWorkSheetController::class, 'previewFile'])->name('work-sheets.files.preview');
    Route::patch('/lembar-kerja/berkas/{deedFile}', [NotarisWorkSheetController::class, 'updateFile'])->name('work-sheets.files.update');
    Route::delete('/lembar-kerja/berkas/{deedFile}', [NotarisWorkSheetController::class, 'destroyFile'])->name('work-sheets.files.destroy');
    Route::get('/lembar-kerja/{process}/qr.jpg', [NotarisWorkSheetController::class, 'downloadQr'])->name('work-sheets.qr');
    Route::get('/lembar-kerja/{process}', [NotarisWorkSheetController::class, 'show'])->name('work-sheets.show');
    Route::get('/lembar-kerja/{process}/edit', [NotarisWorkSheetController::class, 'edit'])->name('work-sheets.edit');
    Route::patch('/lembar-kerja/{process}', [NotarisWorkSheetController::class, 'update'])->name('work-sheets.update');
    Route::delete('/buku-akta/proses/{process}', [NotarisWorkSheetController::class, 'removeFromBook'])->name('work-sheets.process.destroy');
    Route::get('/laporan-bulanan', [NotarisReportController::class, 'index'])->name('reports.monthly');
    Route::get('/laporan-bulanan/unduh', [NotarisReportController::class, 'download'])->name('reports.monthly.download');
    Route::patch('/pemesanan/{order}/status', [NotarisOrderController::class, 'updateStatus'])->name('orders.status.update');
    Route::get('/berkas-pemesanan/{orderFile}', [NotarisOrderController::class, 'previewFile'])->name('orders.files.preview');
    Route::delete('/berkas-pemesanan/{orderFile}', [NotarisOrderController::class, 'destroyFile'])->name('orders.files.destroy');
    Route::get('/layanan/{service}', [RoleWorkspaceController::class, 'service'])->name('services.show');
    Route::get('/data-client', [RoleWorkspaceController::class, 'clients'])->name('clients.index');
    Route::get('/data-client/{client}', [RoleWorkspaceController::class, 'client'])->name('clients.show');
    Route::get('/berkas/{clientFile}', [RoleWorkspaceController::class, 'previewFile'])->name('files.preview');
});

Route::middleware(['auth', 'role:PPAT'])->prefix('ppat')->name('ppat.')->group(function () {
    Route::get('/', [RoleWorkspaceController::class, 'dashboard'])->name('dashboard');
    Route::get('/pemesanan', [PpatOrderController::class, 'index'])->name('orders.index');
    Route::get('/laporan-bulanan', [PpatWorkSheetController::class, 'monthlyReports'])->name('reports.monthly');
    Route::get('/laporan-bulanan/unduh', [PpatWorkSheetController::class, 'downloadMonthlyReport'])->name('reports.monthly.download');
    Route::get('/invoice', [PpatInvoiceController::class, 'index'])->name('invoices.index');
    Route::post('/invoice', [PpatInvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoice/{invoice}/unduh', [PpatInvoiceController::class, 'download'])->name('invoices.download');
    Route::post('/invoice/{invoice}/payments', [PpatInvoiceController::class, 'addPayment'])->name('invoices.payments.store');
    Route::patch('/invoice/{invoice}', [PpatInvoiceController::class, 'update'])->name('invoices.update');
    Route::delete('/invoice/{invoice}', [PpatInvoiceController::class, 'destroy'])->name('invoices.destroy');
    Route::get('/lembar-kerja', [PpatWorkSheetController::class, 'index'])->name('work-sheets.index');
    Route::get('/lembar-kerja/{workSheet}/qr.jpg', [PpatWorkSheetController::class, 'downloadQr'])->name('work-sheets.qr');
    Route::get('/lembar-kerja/{workSheet}/ringkasan.docx', [PpatWorkSheetController::class, 'downloadSummary'])->name('work-sheets.summary');
    Route::get('/lembar-kerja/{workSheet}', [PpatWorkSheetController::class, 'show'])->name('work-sheets.show');
    Route::get('/lembar-kerja/{workSheet}/edit', [PpatWorkSheetController::class, 'edit'])->name('work-sheets.edit');
    Route::patch('/lembar-kerja/{workSheet}', [PpatWorkSheetController::class, 'update'])->name('work-sheets.update');
    Route::delete('/lembar-kerja/{workSheet}', [PpatWorkSheetController::class, 'destroy'])->name('work-sheets.destroy');
    Route::post('/lembar-kerja/{workSheet}/dokumen-pihak', [PpatWorkSheetController::class, 'storePersonDocuments'])->name('work-sheets.person-documents.store');
    Route::get('/lembar-kerja/berkas/{workSheetFile}', [PpatWorkSheetController::class, 'previewFile'])->name('work-sheets.files.preview');
    Route::patch('/lembar-kerja/berkas/{workSheetFile}', [PpatWorkSheetController::class, 'updateFile'])->name('work-sheets.files.update');
    Route::delete('/lembar-kerja/berkas/{workSheetFile}', [PpatWorkSheetController::class, 'destroyFile'])->name('work-sheets.files.destroy');
    Route::get('/pemesanan/tambah', [PpatOrderController::class, 'create'])->name('orders.create');
    Route::get('/pemesanan/cari-client', [PpatOrderController::class, 'searchClients'])->name('orders.clients.search');
    Route::post('/pemesanan', [PpatOrderController::class, 'store'])->name('orders.store');
    Route::patch('/pemesanan/{order}', [PpatOrderController::class, 'update'])->name('orders.update');
    Route::post('/pemesanan/{order}/lembar-kerja/{processType}', [PpatOrderController::class, 'enableWorkSheets'])->name('orders.work-sheets.enable');
    Route::delete('/pemesanan/{order}', [PpatOrderController::class, 'destroy'])->name('orders.destroy');
    Route::patch('/pemesanan/{order}/status', [PpatOrderController::class, 'updateStatus'])->name('orders.status.update');
    Route::patch('/pemesanan/{order}/requirements-status', [PpatOrderController::class, 'updateRequirementsStatus'])->name('orders.requirements-status.update');
    Route::get('/pemesanan/{order}/tanda-terima', [PpatOrderController::class, 'downloadReceipt'])->name('orders.receipt');
    Route::get('/pemesanan/{order}', [PpatOrderController::class, 'show'])->name('orders.show');
    Route::get('/berkas-pemesanan/{orderFile}', [PpatOrderController::class, 'previewFile'])->name('orders.files.preview');
    Route::patch('/berkas-pemesanan/{orderFile}', [PpatOrderController::class, 'updateFile'])->name('orders.files.update');
    Route::delete('/berkas-pemesanan/{orderFile}', [PpatOrderController::class, 'destroyFile'])->name('orders.files.destroy');
    Route::get('/layanan/{service}', [RoleWorkspaceController::class, 'service'])->name('services.show');
    Route::get('/data-client', [RoleWorkspaceController::class, 'clients'])->name('clients.index');
    Route::get('/data-client/{client}', [RoleWorkspaceController::class, 'client'])->name('clients.show');
    Route::get('/berkas/{clientFile}', [RoleWorkspaceController::class, 'previewFile'])->name('files.preview');
});

Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/backup', [BackupController::class, 'download'])->middleware('throttle:3,1')->name('backup.download');
    Route::get('/akun', [UserController::class, 'index'])->name('users.index');
    Route::post('/akun', [UserController::class, 'store'])->name('users.store');
    Route::get('/akun/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::put('/akun/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
    Route::delete('/akun/{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');

    Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/layanan/kode-berikutnya', [ServiceController::class, 'nextCode'])->name('services.next-code');
    Route::post('/layanan', [ServiceController::class, 'store'])->name('services.store');
    Route::put('/layanan/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::delete('/layanan/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');

    Route::get('/data-client', [ClientController::class, 'index'])->name('clients.index');
    Route::post('/data-client', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/data-client/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::put('/data-client/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::delete('/data-client/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
    Route::get('/data-client/berkas/{clientFile}', [ClientController::class, 'downloadFile'])->name('clients.files.download');
    Route::delete('/data-client/berkas/{clientFile}', [ClientController::class, 'destroyFile'])->name('clients.files.destroy');
});
