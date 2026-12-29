@extends('layouts.dashboard', ['role' => $role, 'dashboardRoute' => $dashboardRoute])

@section('title', 'Dashboard ' . $role)

@push('styles')
    <style>
        .dashboard-chart-container { position: relative; width: 100%; min-width: 0; height: 300px; }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
        <div><h1 class="h3 mb-1 text-gray-800">Dashboard {{ $role }}</h1><p class="mb-0 text-gray-600">Ringkasan dan analisis aktivitas {{ $role }}.</p></div>
    </div>

    @if (in_array($role, ['PPAT', 'Notaris'], true))
        <form method="GET" action="{{ route($dashboardRoute) }}" class="form-row align-items-end mb-4">
            <div class="form-group col-sm-5 col-md-3 mb-2"><label for="analytics-start">Dari tanggal</label><input id="analytics-start" name="start_date" type="date" class="form-control" value="{{ $analytics['startDate'] }}"></div>
            <div class="form-group col-sm-5 col-md-3 mb-2"><label for="analytics-end">Sampai tanggal</label><input id="analytics-end" name="end_date" type="date" class="form-control" value="{{ $analytics['endDate'] }}"></div>
            <div class="form-group col-sm-2 col-md-2 mb-2"><button class="btn btn-outline-primary" type="submit"><i class="fas fa-filter mr-1" aria-hidden="true"></i>Terapkan</button></div>
        </form>

        <div class="row mb-2">
            <div class="col-6 col-xl-2 mb-3"><div class="bg-white border-left-primary shadow-sm p-3 h-100"><div class="small text-muted">Pemesanan</div><div class="h4 font-weight-bold mb-0"><span data-counter="{{ $analytics['orderCount'] }}">{{ number_format($analytics['orderCount']) }}</span></div><a class="small" href="{{ route($workspaceRoute . '.orders.index') }}">Lihat daftar</a></div></div>
            <div class="col-6 col-xl-2 mb-3"><div class="bg-white border-left-info shadow-sm p-3 h-100"><div class="small text-muted">{{ $role === 'PPAT' ? 'Lembar Kerja' : 'Buku Akta' }}</div><div class="h4 font-weight-bold mb-0"><span data-counter="{{ $analytics['worksheetCount'] }}">{{ number_format($analytics['worksheetCount']) }}</span></div><a class="small" href="{{ route($workspaceRoute . '.work-sheets.index') }}">Lihat daftar</a></div></div>
            <div class="col-6 col-xl-2 mb-3"><div class="bg-white border-left-success shadow-sm p-3 h-100"><div class="small text-muted">{{ $role === 'PPAT' ? 'Lembar Lengkap' : 'Salinan Diterima' }}</div><div class="h4 font-weight-bold mb-0"><span data-counter="{{ $analytics['completeCount'] }}">{{ number_format($analytics['completeCount']) }}</span> <small class="text-muted">(<span data-counter="{{ $analytics['worksheetCount'] ? $analytics['completeCount'] * 100 / $analytics['worksheetCount'] : 0 }}" data-decimals="1">{{ $analytics['worksheetCount'] ? number_format($analytics['completeCount'] * 100 / $analytics['worksheetCount'], 1) : '0,0' }}</span>%)</small></div><a class="small" href="{{ route($workspaceRoute . '.work-sheets.index') }}">Lihat daftar</a></div></div>
            <div class="col-6 col-xl-2 mb-3"><div class="bg-white border-left-warning shadow-sm p-3 h-100"><div class="small text-muted">Nilai Invoice</div><div class="h5 font-weight-bold mb-0">Rp <span data-counter="{{ $analytics['billedTotal'] }}" data-currency>{{ number_format($analytics['billedTotal'], 0, ',', '.') }}</span></div><small class="text-muted"><span data-counter="{{ $analytics['invoiceCount'] }}">{{ number_format($analytics['invoiceCount']) }}</span> invoice</small><br><a class="small" href="{{ route($workspaceRoute . '.invoices.index') }}">Lihat daftar</a></div></div>
            <div class="col-6 col-xl-2 mb-3"><div class="bg-white border-left-success shadow-sm p-3 h-100"><div class="small text-muted">Pembayaran Masuk</div><div class="h5 font-weight-bold mb-0">Rp <span data-counter="{{ $analytics['paidTotal'] }}" data-currency>{{ number_format($analytics['paidTotal'], 0, ',', '.') }}</span></div><a class="small" href="{{ route($workspaceRoute . '.invoices.index') }}">Lihat daftar</a></div></div>
            <div class="col-6 col-xl-2 mb-3"><div class="bg-white border-left-danger shadow-sm p-3 h-100"><div class="small text-muted">Sisa Tagihan</div><div class="h5 font-weight-bold mb-0">Rp <span data-counter="{{ $analytics['outstandingTotal'] }}" data-currency>{{ number_format($analytics['outstandingTotal'], 0, ',', '.') }}</span></div><a class="small" href="{{ route($workspaceRoute . '.invoices.index') }}">Lihat daftar</a></div></div>
        </div>

        <div class="row">
            <div class="col-xl-8 mb-3"><section class="bg-white border rounded shadow-sm p-3 h-100"><h2 class="h6 font-weight-bold mb-3">Tren Pemesanan dan {{ $role === 'PPAT' ? 'Lembar Kerja' : 'Buku Akta' }}</h2><div class="dashboard-chart-container"><canvas id="activity-chart" role="img" aria-label="Grafik bulanan pemesanan dan {{ $role === 'PPAT' ? 'lembar kerja' : 'buku akta' }}"></canvas></div></section></div>
            <div class="col-xl-4 mb-3"><section class="bg-white border rounded shadow-sm p-3 h-100"><h2 class="h6 font-weight-bold mb-3">Status {{ $role === 'PPAT' ? 'Lembar Kerja' : 'Berkas Buku Akta' }}</h2><div class="dashboard-chart-container"><canvas id="worksheet-status-chart" role="img" aria-label="Grafik status berkas"></canvas></div></section></div>
            <div class="col-12 mb-3"><section class="bg-white border rounded shadow-sm p-3 h-100"><h2 class="h6 font-weight-bold mb-3">Tren Invoice dan Pembayaran</h2><div class="dashboard-chart-container"><canvas id="finance-chart" role="img" aria-label="Grafik bulanan nilai invoice dan pembayaran masuk"></canvas></div></section></div>
            <div class="col-lg-6 mb-3"><section class="bg-white border rounded shadow-sm p-3 h-100"><h2 class="h6 font-weight-bold mb-3">{{ $role === 'PPAT' ? 'Jenis Akta Terbanyak' : 'Layanan Notaris Terbanyak' }}</h2><div class="dashboard-chart-container"><canvas id="service-chart" role="img" aria-label="Grafik jumlah proses per layanan"></canvas></div></section></div>
            <div class="col-lg-6 mb-3"><section class="bg-white border rounded shadow-sm p-3 h-100"><h2 class="h6 font-weight-bold mb-3">Status Pemesanan</h2><div class="dashboard-chart-container"><canvas id="order-status-chart" role="img" aria-label="Grafik status pemesanan"></canvas></div></section></div>
        </div>

        <section class="bg-white border rounded shadow-sm p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h6 font-weight-bold mb-0">Pemesanan Terbaru</h2><a href="{{ route($workspaceRoute . '.orders.index') }}" class="small">Semua pemesanan</a></div>
            <div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead class="thead-light"><tr><th>Kode</th><th>Pemohon</th><th>Judul</th><th>{{ $role === 'PPAT' ? 'Jenis Akta' : 'Layanan / Proses' }}</th><th>Status</th><th>Tanggal</th></tr></thead><tbody>
                @forelse($analytics['recentOrders'] as $order)<tr><td>{{ $order->order_code }}</td><td>{{ $order->client_name_snapshot }}</td><td>{{ $order->title ?: '-' }}</td><td>{{ $role === 'PPAT' ? $order->services_count : $order->processes->map(fn ($process) => $process->service?->name ?: $process->name_snapshot)->filter()->unique()->implode(', ') }}</td><td>{{ $order->status }}</td><td>{{ $order->created_at?->format('d/m/Y') }}</td></tr>@empty<tr><td colspan="6" class="text-center text-muted py-3">Belum ada pemesanan.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    @endif

    @if ($role === 'PPAT')
    <section class="mb-4">
        <h2 class="h5 font-weight-bold text-gray-800 mb-3">Layanan {{ $role }}</h2>
        @if ($services->isEmpty())
            <p class="text-muted">Belum ada layanan untuk role ini.</p>
        @else
            <div class="table-responsive bg-white border rounded shadow-sm">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr><th>Kode</th><th>Nama Layanan</th><th>Harga Dasar</th><th>Estimasi</th><th>{{ $role === 'PPAT' ? 'Pemesanan' : 'Client' }}</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($services as $service)
                            <tr>
                                <td>{{ $service->code }}</td>
                                <td>{{ $service->name }}</td>
                                <td>{{ $service->base_price === null ? '-' : 'Rp ' . number_format($service->base_price, 0, ',', '.') }}</td>
                                <td>{{ $service->estimated_duration === null ? '-' : $service->estimated_duration . ' ' . $service->estimate_unit }}</td>
                                <td>{{ $role === 'PPAT' ? $service->orders_count : $service->clients_count }}</td>
                                <td class="text-right"><a class="btn btn-sm btn-outline-primary" href="{{ route($workspaceRoute . '.services.show', $service) }}">Lihat</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @endif
@endsection

@if (in_array($role, ['PPAT', 'Notaris'], true))
    @push('scripts')
        <script src="{{ asset('template_dashboard/vendor/chart.js/Chart.min.js') }}"></script>
        <script>
            (function () {
                const monthly = @json($analytics['monthly']);
                const statuses = @json($analytics['worksheetStatuses']);
                const orderStatuses = @json($analytics['orderStatuses']);
                const services = @json($analytics['serviceTypes']);
                const money = value => 'Rp ' + new Intl.NumberFormat('id-ID').format(value || 0);
                const palette = ['#176b63', '#4d72d8', '#e6a23c', '#d95d5d', '#4895a8', '#72808f', '#7d9b50', '#a76c9f'];
                const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                document.querySelectorAll('[data-counter]').forEach(element => {
                    const target = Number(element.dataset.counter || 0), decimals = Number(element.dataset.decimals || 0);
                    const format = value => new Intl.NumberFormat('id-ID', {minimumFractionDigits:decimals, maximumFractionDigits:decimals}).format(value);
                    if (reduceMotion) { element.textContent = format(target); return; }
                    const started = performance.now(), duration = 950;
                    element.textContent = format(0);
                    const tick = now => {
                        const progress = Math.min((now - started) / duration, 1), eased = 1 - Math.pow(1 - progress, 4);
                        element.textContent = format(target * eased);
                        if (progress < 1) requestAnimationFrame(tick);
                    };
                    requestAnimationFrame(tick);
                });
                const chartAnimation = reduceMotion ? {duration:0} : {duration:850, easing:'easeOutQuart'};
                const labels = monthly.map(x => x.label);
                const commonOptions = () => ({responsive:true, responsiveAnimationDuration:0, maintainAspectRatio:false, animation:Object.assign({}, chartAnimation), hover:{animationDuration:0}, legend:{position:'bottom'}});
                new Chart(document.getElementById('activity-chart'), {type:'bar',data:{labels,datasets:[
                    {label:'Pemesanan',data:monthly.map(x=>x.orders),backgroundColor:'#4d72d8'},
                    {label:@json($role === 'PPAT' ? 'Lembar Kerja' : 'Buku Akta'),data:monthly.map(x=>x.worksheets),backgroundColor:'#176b63'}
                ]},options:Object.assign(commonOptions(), {scales:{yAxes:[{ticks:{beginAtZero:true,precision:0}}]},tooltips:{mode:'index',intersect:false}})});
                new Chart(document.getElementById('finance-chart'), {type:'line',data:{labels,datasets:[
                    {label:'Nilai Invoice',data:monthly.map(x=>x.billed),borderColor:'#e6a23c',backgroundColor:'rgba(230,162,60,.12)',pointBackgroundColor:'#e6a23c',fill:false,lineTension:.25},
                    {label:'Pembayaran Masuk',data:monthly.map(x=>x.paid),borderColor:'#176b63',backgroundColor:'rgba(23,107,99,.1)',pointBackgroundColor:'#176b63',fill:false,lineTension:.25}
                ]},options:Object.assign(commonOptions(), {scales:{yAxes:[{ticks:{beginAtZero:true,callback:value=>money(value)}}]},tooltips:{mode:'index',intersect:false,callbacks:{label:(item,data)=>{
                    const dataset=data.datasets[item.datasetIndex];
                    return (dataset ? dataset.label : 'Nilai')+': '+money(item.yLabel);
                }}}})});
                function doughnut(id, rows) { new Chart(document.getElementById(id), {type:'doughnut',data:{labels:rows.map(x=>x.label),datasets:[{data:rows.map(x=>Number(x.total)),backgroundColor:palette}]},options:Object.assign(commonOptions(), {animation:Object.assign({}, chartAnimation, {animateRotate:true,animateScale:false})})}); }
                doughnut('worksheet-status-chart', statuses); doughnut('order-status-chart', orderStatuses);
                new Chart(document.getElementById('service-chart'), {type:'horizontalBar',data:{labels:services.map(x=>x.label),datasets:[{label:@json($role === 'PPAT' ? 'Jumlah Lembar Kerja' : 'Jumlah Buku Akta'),data:services.map(x=>Number(x.total)),backgroundColor:palette}]},options:Object.assign(commonOptions(), {legend:{display:false},scales:{xAxes:[{ticks:{beginAtZero:true,precision:0}}]}})});
            })();
        </script>
    @endpush
@endif
