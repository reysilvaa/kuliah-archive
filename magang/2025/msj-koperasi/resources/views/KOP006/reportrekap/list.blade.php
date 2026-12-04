@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => ''])
    <div class="container-fluid py-4">
        <div class="row mt-4">
            <div class="col-12">
                <div class="card mb-4">
                    <div class="card-header pb-0 p-3">
                        <h6 class="mb-1">{{ $title_menu }}</h6>
                        <p class="text-sm">Selamat datang di dashboard laporan rekap</p>
                        @include('components.alert')

                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="row">
                    @php
                        $icons = [
                            'pinjaman' => 'fas fa-money-bill-wave',
                            'shu' => 'fas fa-trophy',
                            'potongan' => 'fas fa-cut',
                            'debitkredit' => 'fas fa-exchange-alt',
                            'transfer' => 'fas fa-paper-plane',
                        ];
                        $descriptions = [
                            'pinjaman' => 'Laporan data pinjaman anggota koperasi',
                            'shu' => 'Laporan Sisa Hasil Usaha (SHU) anggota',
                            'potongan' => 'Laporan potongan gaji anggota',
                            'debitkredit' => 'Laporan debit & kredit anggota',
                            'transfer' => 'Laporan Transfer Pinjaman — menampilkan transaksi transfer pinjaman yang telah disetujui untuk periode bulan dan tahun berjalan',
                        ];
                    @endphp

                    @foreach ($report_types as $type => $config)
                        <div class="col-xl-6 col-md-6 mb-4">
                            <div class="card h-100">
                                <div class="card-body p-3">
                                    <div class="row align-items-center">
                                        <div class="col-auto">
                                            <div class="bg-primary shadow rounded-circle d-flex align-items-center justify-content-center"
                                                style="width: 56px; height: 56px; min-width: 56px; min-height: 56px;">
                                                <i class="{{ $icons[$type] }} text-white" style="font-size: 1.25rem;"
                                                    aria-hidden="true"></i>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <div class="numbers">
                                                <h5 class="font-weight-bolder mb-1 text-dark">{{ $config['title'] }}</h5>
                                                <p class="text-sm mb-0 text-muted">
                                                    {{ $descriptions[$type] }}
                                                </p>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            @if ($type === 'transfer')
                                                <a href="{{ url('reportrekap/show/transfer') }}"
                                                   class="btn btn-primary btn-sm">
                                                    <i class="{{ $icons[$type] }} me-2"></i>
                                                    <span class="font-weight-bold">Lihat Laporan</span>
                                                </a>
                                            @else
                                                <button class="btn btn-primary btn-sm btn-generate"
                                                    data-type="{{ $type }}" data-title="{{ $config['title'] }}"
                                                    data-bs-toggle="modal" data-bs-target="#generateModal">
                                                    <i class="{{ $icons[$type] }} me-2"></i>
                                                    <span class="font-weight-bold">Lihat Laporan</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="row px-4 py-2">
                    <div class="col-lg">
                        <div class="nav-wrapper" id="noted">
                            <code>Note : Pilih jenis laporan yang ingin Anda lihat dan atur filter sesuai
                                kebutuhan</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="modal fade" id="generateModal" tabindex="-1" aria-labelledby="generateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ url('reportrekap/generate/placeholder') }}" id="form-generate-report">
                    @csrf
                    <input type="hidden" name="report_type" id="report_type" value="">
                    <input type="hidden" name="generate" value="1">

                    <div class="modal-header">
                        <h5 class="modal-title" id="generateModalLabel">
                            <i class="fas fa-chart-bar text-primary"></i>&nbsp;&nbsp;Lihat Laporan
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <div class="card border-primary mb-3">
                            <div class="card-body p-3">
                                <h6 class="text-sm mb-2"><i class="fas fa-info-circle me-1"></i> Ringkasan Laporan</h6>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <small class="text-muted d-block mb-1" style="font-size: 0.7rem;">Jenis:</small>
                                        <span id="preview-type" class="badge bg-primary text-xs">-</span>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted d-block mb-1" style="font-size: 0.7rem;">Periode:</small>
                                        <span id="preview-periode" class="badge bg-secondary text-xs">-</span>
                                    </div>
                                    <div class="col-6" id="preview-filter-container" style="display: none;">
                                        <small class="text-muted d-block mb-1" style="font-size: 0.7rem;">Filter:</small>
                                        <span id="preview-filter" class="badge bg-info text-xs">-</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="filter-content">
                            <div class="row" id="base-filter">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="bulan" class="form-label text-sm font-weight-bold mb-2">
                                            <i class="ni ni-calendar-grid-58 text-primary me-2"></i>Filter Bulan <span
                                                class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" name="bulan" id="bulan">
                                            <option value="all">Semua Bulan</option>
                                            <option value="01" {{ date('m') == '01' ? 'selected' : '' }}>Januari
                                            </option>
                                            <option value="02" {{ date('m') == '02' ? 'selected' : '' }}>Februari
                                            </option>
                                            <option value="03" {{ date('m') == '03' ? 'selected' : '' }}>Maret</option>
                                            <option value="04" {{ date('m') == '04' ? 'selected' : '' }}>April
                                            </option>
                                            <option value="05" {{ date('m') == '05' ? 'selected' : '' }}>Mei</option>
                                            <option value="06" {{ date('m') == '06' ? 'selected' : '' }}>Juni</option>
                                            <option value="07" {{ date('m') == '07' ? 'selected' : '' }}>Juli</option>
                                            <option value="08" {{ date('m') == '08' ? 'selected' : '' }}>Agustus
                                            </option>
                                            <option value="09" {{ date('m') == '09' ? 'selected' : '' }}>September
                                            </option>
                                            <option value="10" {{ date('m') == '10' ? 'selected' : '' }}>Oktober
                                            </option>
                                            <option value="11" {{ date('m') == '11' ? 'selected' : '' }}>November
                                            </option>
                                            <option value="12" {{ date('m') == '12' ? 'selected' : '' }}>Desember
                                            </option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="tahun" class="form-label text-sm font-weight-bold mb-2">
                                            <i class="ni ni-calendar-grid-58 text-primary me-2"></i>Filter Tahun <span
                                                class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" name="tahun" id="tahun"
                                            min="2020" max="{{ date('Y') + 2 }}" value="{{ date('Y') }}"
                                            required>
                                    </div>
                                </div>
                            </div>

                            <div id="additional-filters" style="display: none;">
                                <div class="pinjaman-filters" style="display: none;">
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="mb-3">
                                                <label for="status" class="form-label text-sm font-weight-bold mb-2">
                                                    <i class="ni ni-check-bold text-primary me-2"></i>Status <span
                                                        class="text-danger">*</span>
                                                </label>
                                                <select class="form-select" name="status" id="status">
                                                    <option value="">Pilih Status</option>
                                                    <option value="all">Semua Status</option>
                                                    <option value="0">Menunggu Persetujuan</option>
                                                    <option value="1">Disetujui Admin Koperasi</option>
                                                    <option value="2">Disetujui Admin Kredit</option>
                                                    <option value="3">Disetujui Ketua Umum</option>
                                                    <option value="4">Pinjaman Berjalan</option>
                                                    <option value="5">Pinjaman Selesai</option>
                                                    <option value="-1">Ditolak (-1)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="mb-3">
                                                <label for="nik" class="form-label text-sm font-weight-bold mb-2">
                                                    <i class="ni ni-single-02 text-primary me-2"></i>NIK Anggota
                                                </label>
                                                <input type="text" class="form-control" name="nik" id="nik"
                                                    placeholder="Masukkan NIK untuk filter spesifik anggota">
                                                <small class="text-muted">Kosongkan untuk menampilkan semua anggota</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="shu-filters" style="display: none;">
                                </div>

                                <div class="potongan-filters" style="display: none;">
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="mb-3">
                                                <label for="jenis_potongan"
                                                    class="form-label text-sm font-weight-bold mb-2">
                                                    <i class="ni ni-scissors text-primary me-2"></i>Jenis Potongan <span
                                                        class="text-danger">*</span>
                                                </label>
                                                <select class="form-select" name="jenis_potongan" id="jenis_potongan">
                                                    <option value="">Pilih Jenis Potongan</option>
                                                    <option value="all">Semua Jenis</option>
                                                    <option value="simpanan">Simpanan Saja</option>
                                                    <option value="cicilan">Cicilan Saja</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="debitkredit-filters" style="display: none;">
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="mb-3">
                                                <label for="type" class="form-label text-sm font-weight-bold mb-2">
                                                    <i class="ni ni-money-coins text-primary me-2"></i>Jenis Transaksi
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <select class="form-select" name="type" id="type">
                                                    <option value="">Pilih Jenis Transaksi</option>
                                                    <option value="all">Semua Transaksi</option>
                                                    <option value="debit">Debit</option>
                                                    <option value="kredit">Kredit</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i>&nbsp;Batal
                        </button>
                        <button type="submit" class="btn btn-primary" id="btn-submit-generate">
                            <i class="fas fa-chart-bar"></i>&nbsp;Lihat Laporan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@if ($jsmenu == '1')
    @if (view()->exists("js.{$dmenu}"))
        @push('addjs')
            @include('js.' . $dmenu)
        @endpush
    @else
        @push('addjs')
            <script>
                Swal.fire({
                    title: 'JS Not Found!!',
                    text: 'Please Create File JS',
                    icon: 'error',
                    confirmButtonColor: '#028284'
                });
            </script>
        @endpush
    @endif
@endif
