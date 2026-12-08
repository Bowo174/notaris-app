@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])
@section('title', 'Invoice Notaris')
@section('content')
<div class="d-flex justify-content-between align-items-start mb-4"><div><h1 class="h3 text-gray-800 mb-1">Invoice</h1><p class="text-gray-600 mb-0">Satu invoice untuk setiap pemesanan Notaris.</p></div><a class="btn btn-primary" href="{{ route('notaris.invoices.create') }}"><i class="fas fa-plus mr-1"></i>Buat Invoice</a></div>
@if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="table-responsive bg-white border rounded shadow-sm p-3"><table class="table table-bordered table-sm"><thead><tr><th>No.</th><th>Invoice</th><th>Kode Pemesanan</th><th>Pemohon</th><th>Tanggal</th><th>Total</th><th>Dibayar</th><th>Sisa</th><th>Aksi</th></tr></thead><tbody>
@forelse ($invoices as $i => $invoice)@php($paid = $invoice->payments->sum('amount'))<tr><td>{{ $i + 1 }}</td><td>{{ $invoice->invoice_number }}</td><td>{{ $invoice->order->order_code }}</td><td>{{ $invoice->order->client_name_snapshot }}</td><td>{{ $invoice->invoice_date->format('d/m/Y') }}</td><td>Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</td><td>Rp {{ number_format($paid, 0, ',', '.') }}</td><td>{{ $paid >= $invoice->total_amount ? 'Lunas' : 'Rp '.number_format($invoice->total_amount - $paid, 0, ',', '.') }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('notaris.invoices.edit', $invoice) }}" title="Edit"><i class="fas fa-pen"></i></a></td></tr>@empty<tr><td colspan="9" class="text-center">Belum ada invoice.</td></tr>@endforelse
</tbody></table></div>
@endsection
