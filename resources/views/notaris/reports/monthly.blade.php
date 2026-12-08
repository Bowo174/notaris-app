@extends('layouts.dashboard', ['role' => 'Notaris', 'workspaceRoute' => 'notaris', 'dashboardRoute' => 'notaris.dashboard'])
@section('title', 'Laporan Bulanan Notaris')
@section('content')
<div class="mb-4"><h1 class="h3 text-gray-800 mb-1">Laporan Bulanan</h1><p class="text-gray-600">Rekap buku akta Notaris per bulan.</p></div>
<form class="form-inline mb-4"><label for="month" class="mr-2">Bulan</label><input class="form-control mr-2" id="month" name="month" type="month" value="{{ $month }}"><button class="btn btn-outline-primary">Tampilkan</button><a class="btn btn-primary ml-2" href="{{ route('notaris.reports.monthly.download',['month'=>$month]) }}"><i class="fas fa-download mr-1"></i>Unduh Excel</a></form>
<div class="table-responsive bg-white border rounded shadow-sm p-3"><table class="table table-bordered"><thead><tr><th>No. Bulanan</th><th>No. Tahunan</th><th>Tanggal</th><th>Sifat Akta</th><th>Keterangan</th><th>Penghadap</th></tr></thead><tbody>@forelse($deeds as $deed)<tr><td>{{ $deed->monthly_number }}</td><td>{{ $deed->annual_number }}</td><td>{{ $deed->deed_date->format('d/m/Y') }}</td><td>{{ $deed->deed_nature }}</td><td>{{ $deed->description ?: '-' }}</td><td>{{ $deed->appearers->pluck('name')->implode(', ') }}</td></tr>@empty<tr><td colspan="6" class="text-center">Belum ada akta tercatat pada bulan ini.</td></tr>@endforelse</tbody></table></div>
@endsection
