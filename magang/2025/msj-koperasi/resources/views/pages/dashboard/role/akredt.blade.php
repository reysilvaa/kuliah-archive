<div class="row">
    <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
        <div class="card">
            <div class="card-body p-3">
                <div class="row">
                    <div class="col-8">
                        <div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Pengajuan Review</p>
                            <h5 class="font-weight-bolder">
                                {{ $pengajuan_review ?? 0 }}
                            </h5>
                            <p class="mb-0">
                                <span class="text-warning text-sm font-weight-bolder">Menunggu Review Akredt</span>
                            </p>
                        </div>
                    </div>
                    <div class="col-4 text-end">
                        <div class="icon icon-shape bg-warning shadow-warning text-center rounded-circle">
                            <i class="ni ni-time-alarm text-lg opacity-10" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
        <div class="card">
            <div class="card-body p-3">
                <div class="row">
                    <div class="col-8">
                        <div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Approved Bulan {{ date('F Y') }}</p>
                            <h5 class="font-weight-bolder">
                                {{ $pengajuan_approved ?? 0 }}
                            </h5>
                            <p class="mb-0">
                                <span class="text-primary text-sm font-weight-bolder">Bulan {{ date('F Y') }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="col-4 text-end">
                        <div class="icon icon-shape bg-primary shadow-primary text-center rounded-circle">
                            <i class="ni ni-check-bold text-lg opacity-10" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-sm-6">
        <div class="card">
            <div class="card-body p-3">
                <div class="row">
                    <div class="col-8">
                        <div class="numbers">
                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Rejected Bulan {{ date('F Y') }}</p>
                            <h5 class="font-weight-bolder">
                                {{ $pengajuan_rejected ?? 0 }}
                            </h5>
                            <p class="mb-0">
                                <span class="text-danger text-sm font-weight-bolder">Bulan {{ date('F Y') }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="col-4 text-end">
                        <div class="icon icon-shape bg-danger shadow-danger text-center rounded-circle">
                            <i class="ni ni-fat-remove text-lg opacity-10" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header pb-0 p-3">
                <h6 class="mb-0">Menu Akses Cepat Panitia Kredit</h6>
            </div>
            <div class="card-body p-3">
                <div class="row">
                    <div class="col-md-3 col-sm-6 mb-3">
                        <a href="{{ URL::to('pengajuanPinjaman') }}" class="btn btn-outline-warning w-100">
                            <i class="ni ni-check-bold me-2"></i>
                            Approval Pengajuan
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <a href="{{ URL::to('potongan') }}" class="btn btn-outline-info w-100">
                            <i class="fa fa-money me-2"></i>
                            Potongan
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <a href="{{ URL::to('cicilan') }}" class="btn btn-outline-success w-100">
                            <i class="fas fa-hand-holding-usd me-2"></i>
                            Cicilan
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <a href="{{ URL::to('reportrekap') }}" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-file-alt me-2"></i>
                            Report Rekap
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- <div class="row mt-4">
    <div class="col-lg-6 mb-4">
        @include('components.chart', [
            'chartId' => 'paymentMethodChart',
            'title' => 'Statistik Metode Pembayaran',
            'chartType' => 'doughnut',
            'labels' => ['Potongan Gaji', 'Pelunasan Manual'],
            'data' => [$pinjamanDenganPotongan ?? 0, $pinjamanDenganPelunasan ?? 0],
            'colors' => [
                'rgba(67, 97, 238, 0.8)', 
                'rgba(251, 99, 64, 0.8)', 
            ],
            'height' => 350,
            'showTypeSelector' => true,
            'availableTypes' => ['bar', 'pie', 'doughnut', 'polarArea'],
            'unit' => 'pinjaman',
            'showPercentage' => true,
            'description' => 'Data berdasarkan pinjaman aktif yang telah disetujui',
            'showFilters' => true,
            'dataType' => 'paymentMethod',
            'ajaxUrl' => '/dashboard/chart-data',
            'currentMonth' => $currentMonth ?? date('m'),
            'currentYear' => $currentYear ?? date('Y'),
        ])
    </div> -->
    <!-- <div class="col-lg-6 mb-4">
        @if (isset($shuData))
            @include('components.chart', [
                'chartId' => 'chart-shu',
                'title' => 'Visualisasi Data SHU (Sisa Hasil Usaha)',
                'chartType' => 'bar',
                'labels' => [],
                'data' => [],
                'height' => 375,
                'showTypeSelector' => false,
                'showFilters' => false,
                'showDataSelector' => false,
                'dataType' => 'shu',
                'ajaxUrl' => route('dashboard.chart-data'),
                'currentMonth' => null,
                'currentYear' => date('Y'),
                'unit' => 'Rp',
                'description' => 'Grafik menampilkan data SHU yang sudah di-generate per tahun dalam satuan Rupiah',
            ])
        @endif
    </div>
</div> -->

<div class="row mt-4">
    <div class="col-12 mb-4">
        @include('components.chart', [
            'chartId' => 'chartVisualisasiAkredt',
            'title' => 'Visualisasi Data SHU (Sisa Hasil Usaha)',
            'chartType' => 'bar',
            'labels' => [],
            'data' => [],
            'height' => 300,
            'showTypeSelector' => false,
            'showFilters' => false,
            'showDataSelector' => false,
            'dataType' => 'shu',
            'ajaxUrl' => route('dashboard.chart-data'),
            'currentMonth' => null,
            'currentYear' => date('Y'),
            'unit' => 'Rp',
            'description' => 'Grafik menampilkan data SHU yang sudah di-generate per tahun dalam satuan Rupiah',
        ])
    </div>
</div>
