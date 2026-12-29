<?php

namespace App\Services;

use App\Models\ClientProfile;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderProcess;
use App\Models\Service;
use App\Models\WorkSheet;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class WorkspaceBackup
{
    public function generate(string $workspace): string
    {
        if (! class_exists(ZipArchive::class)) {
            abort(503, 'Ekstensi PHP ZIP belum aktif, backup belum dapat dibuat.');
        }

        $workspace = strtoupper($workspace);
        abort_unless(in_array($workspace, ['PPAT', 'NOTARIS'], true), 404);
        $role = $workspace === 'PPAT' ? 'PPAT' : 'Notaris';
        $root = storage_path('app/tmp');
        if (! is_dir($root) && ! mkdir($root, 0755, true) && ! is_dir($root)) {
            abort(500, 'Folder sementara untuk backup tidak dapat dibuat.');
        }

        $token = bin2hex(random_bytes(12));
        $path = $root.DIRECTORY_SEPARATOR.'backup-'.$workspace.'-'.$token.'.zip';
        $zip = new ZipArchive;
        abort_unless($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500, 'Arsip backup gagal dibuat.');
        $zip->addFromString('README.txt', "Backup {$workspace} Notaris App\nDibuat: ".now()->format('Y-m-d H:i:s')."\n\nData CSV berada di folder Data. Berkas unggahan berada di folder Berkas dan diurutkan menurut kode pemesanan.\n");

        $services = Service::query()->where('service_type', $role)->orderBy('id')->get();
        $orders = Order::query()->with(['service', 'services', 'files', 'processes.service', 'workSheets.files', 'invoices.items', 'invoices.payments'])
            ->where(fn ($query) => $query->whereHas('services', fn ($service) => $service->where('service_type', $role))
                ->orWhereHas('service', fn ($service) => $service->where('service_type', $role)))
            ->orderBy('id')->get();
        $orderIds = $orders->pluck('id');
        $profiles = ClientProfile::query()->whereIn('id', $orders->pluck('client_profile_id'))->orderBy('id')->get();
        $invoices = Invoice::query()->with(['items', 'payments'])->whereIn('order_id', $orderIds)->orderBy('id')->get();

        $this->addCsv($zip, 'Data/layanan.csv', $services->map(fn (Service $service) => $service->getAttributes())->all());
        $this->addCsv($zip, 'Data/pemohon.csv', $profiles->map(fn (ClientProfile $profile) => $profile->getAttributes())->all());
        $this->addCsv($zip, 'Data/pemesanan.csv', $orders->map(fn (Order $order) => $order->getAttributes())->all());
        $this->addCsv($zip, 'Data/pemesanan_layanan.csv', $orders->flatMap(fn (Order $order) => $order->services->map(fn (Service $service) => [
            'order_id' => $order->id, 'service_id' => $service->id, 'service_code_snapshot' => $service->pivot->service_code_snapshot,
            'service_name_snapshot' => $service->pivot->service_name_snapshot,
        ]))->all());
        $this->addCsv($zip, 'Data/proses.csv', $orders->flatMap(fn (Order $order) => $order->processes->map(fn (OrderProcess $process) => $process->getAttributes()))->all());
        $this->addCsv($zip, 'Data/invoice.csv', $invoices->map(fn (Invoice $invoice) => $invoice->getAttributes())->all());
        $this->addCsv($zip, 'Data/rincian_invoice.csv', $invoices->flatMap(fn (Invoice $invoice) => $invoice->items->map(fn ($item) => ['invoice_id' => $invoice->id] + $item->getAttributes()))->all());
        $this->addCsv($zip, 'Data/pembayaran.csv', $invoices->flatMap(fn (Invoice $invoice) => $invoice->payments->map(fn ($payment) => ['invoice_id' => $invoice->id] + $payment->getAttributes()))->all());

        if ($role === 'PPAT') {
            $sheets = $orders->flatMap->workSheets;
            $this->addCsv($zip, 'Data/lembar_kerja.csv', $sheets->map(fn (WorkSheet $sheet) => $sheet->getAttributes())->all());
            foreach ($sheets as $sheet) {
                $folder = 'Berkas/'.$this->safeSegment($sheet->order?->order_code ?? 'Pemesanan-'.$sheet->order_id).'/Lembar-Kerja';
                foreach ($sheet->files as $file) {
                    $this->addStoredFile($zip, $file->path, $folder, $file->original_name);
                }
            }
        } else {
            $processes = OrderProcess::query()->with(['notarisDeed.appearers', 'notarisDeed.files'])
                ->whereIn('order_id', $orderIds)->whereHas('service', fn ($service) => $service->where('service_type', 'Notaris'))->orderBy('id')->get();
            $deeds = $processes->pluck('notarisDeed')->filter();
            $deeds->load('order');
            $this->addCsv($zip, 'Data/buku_akta.csv', $deeds->map(fn ($deed) => $deed->getAttributes())->all());
            $this->addCsv($zip, 'Data/penghadap.csv', $deeds->flatMap(fn ($deed) => $deed->appearers->map(fn ($person) => [
                'notaris_deed_id' => $deed->id, 'position' => $person->pivot->position,
            ] + $person->getAttributes()))->all());
            foreach ($deeds as $deed) {
                $orderCode = $deed->order?->order_code ?? 'Pemesanan-'.$deed->order_id;
                foreach ($deed->files as $file) {
                    $this->addStoredFile($zip, $file->path, 'Berkas/'.$this->safeSegment($orderCode).'/Buku-Akta', $file->original_name);
                }
            }
            $this->addCsv($zip, 'Data/proses.csv', $processes->map(fn (OrderProcess $process) => $process->getAttributes())->all());
        }

        foreach ($orders as $order) {
            $folder = 'Berkas/'.$this->safeSegment($order->order_code ?: 'Pemesanan-'.$order->id).'/Pemesanan';
            foreach ($order->files as $file) {
                $this->addStoredFile($zip, $file->path, $folder, $file->original_name);
            }
        }

        if (! $zip->close()) {
            @unlink($path);
            abort(500, 'Arsip backup gagal diselesaikan.');
        }

        return $path;
    }

    private function addCsv(ZipArchive $zip, string $name, array $rows): void
    {
        $stream = fopen('php://temp', 'r+');
        $headers = collect($rows)->flatMap(fn (array $row) => array_keys($row))->unique()->values()->all();
        if ($headers === []) {
            $headers = ['data'];
        }
        fputcsv($stream, $headers);
        foreach ($rows as $row) {
            fputcsv($stream, array_map(fn ($header) => is_scalar($row[$header] ?? null) ? $row[$header] : json_encode($row[$header] ?? null, JSON_UNESCAPED_UNICODE), $headers));
        }
        rewind($stream);
        $zip->addFromString($name, stream_get_contents($stream) ?: '');
        fclose($stream);
    }

    private function addStoredFile(ZipArchive $zip, string $storedPath, string $folder, string $originalName): void
    {
        if (! Storage::disk('local')->exists($storedPath)) {
            return;
        }
        $zip->addFile(Storage::disk('local')->path($storedPath), $folder.'/'.$this->safeSegment($originalName));
    }

    private function safeSegment(string $name): string
    {
        $name = preg_replace('/[<>:"\/\\|?*\x00-\x1F]/u', '_', trim($name)) ?: 'Berkas';

        return mb_substr($name, 0, 180);
    }
}
