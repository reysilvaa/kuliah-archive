@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])
@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => ''])
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">

                @php

                    $userRole = $user_role_info['role'];
                    $isAdmin = $user_role_info['is_admin'];
                    $username = $user_role_info['username'];

                    $userNik = null;
                    if (!$isAdmin) {
                        $anggota = \App\Helpers\Koperasi\Pengajuan\FormHelper::getMemberByUsername($username);
                        $userNik = $anggota ? $anggota->nik : null;
                    }

                    if ($isAdmin) {
                        if ($userRole === 'kadmin') {
                            $card1Title = 'Menunggu Verifikasi Anda';
                        } elseif ($userRole === 'akredt') {
                            $card1Title = 'Menunggu Review Kredit';
                        } elseif ($userRole === 'ketuum') {
                            $card1Title = 'Menunggu Approval Final';
                        } elseif ($userRole === 'atrans') {
                            $card1Title = 'Siap untuk Transfer';
                        } else {
                            $card1Title = 'Menunggu Approval Anda';
                        }
                        if ($userRole === 'kadmin') {
                            $card1Description = 'Pengajuan baru untuk diverifikasi';
                        } elseif ($userRole === 'akredt') {
                            $card1Description = 'Pengajuan untuk analisis kredit';
                        } elseif ($userRole === 'ketuum') {
                            $card1Description = 'Pengajuan untuk persetujuan final';
                        } elseif ($userRole === 'atrans') {
                            $card1Description = 'Pengajuan yang sudah disetujui';
                        } else {
                            $card1Description = 'Pengajuan dengan status pending';
                        }
                        $card1Value = $stats['menunggu_approval'];
                        $card1Icon = 'fas fa-clock';
                        $card1Color = 'bg-warning';
                    } else {
                        $card1Title = 'Pengajuan Saya';
                        $card1Description = 'Total pengajuan yang saya buat';
                        $card1Value = $stats['my_loans'];
                        $card1Icon = 'fas fa-user-check';
                        $card1Color = 'bg-primary';
                    }

                    if ($isAdmin) {
                        $card2Title = 'Sisa Paket Bulan Ini';
                        $card2Description = 'Paket tersedia untuk pinjaman';
                        $card2Value = $stats['sisa_paket'];
                        $card2Icon = 'fas fa-box';
                        $card2Color = 'bg-info';
                    } else {
                        $card2Title = 'Disetujui';
                        $card2Description = 'Pengajuan yang sudah disetujui';
                        $card2Value = $stats['my_approved'];
                        $card2Icon = 'fas fa-check-circle';
                        $card2Color = 'bg-success';
                    }
                @endphp

                <div class="row mx-1 mb-4">
                    <div class="col-xl-6 col-sm-6 mb-xl-0 mb-4">
                        <div class="card">
                            <div class="card-body p-3">
                                <div class="row">
                                    <div class="col-4 text-start">
                                        <div class="icon icon-shape {{ $card1Color }} shadow text-center border-radius-md">
                                            <i class="{{ $card1Icon }} text-lg opacity-10 text-white"></i>
                                        </div>
                                    </div>
                                    <div class="col-8">
                                        <div class="numbers text-end">
                                            <p class="text-sm mb-0 text-capitalize font-weight-bold">{{ $card1Title }}</p>
                                            <h5 class="font-weight-bolder mb-0">{{ $card1Value }}</h5>
                                            <small class="text-muted">{{ $card1Description }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-6 col-sm-6">
                        <div class="card">
                            <div class="card-body p-3">
                                <div class="row">
                                    <div class="col-4 text-start">
                                        <div
                                            class="icon icon-shape {{ $card2Color }} shadow text-center border-radius-md">
                                            <i class="{{ $card2Icon }} text-lg opacity-10 text-white"></i>
                                        </div>
                                    </div>
                                    <div class="col-8">
                                        <div class="numbers text-end">
                                            <p class="text-sm mb-0 text-capitalize font-weight-bold">{{ $card2Title }}</p>
                                            <h5 class="font-weight-bolder mb-0">{{ $card2Value }}</h5>
                                            <small class="text-muted">{{ $card2Description }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mx-1">
                    <div class="card">
                        <div class="row">
                            <div class="card-header col-md-auto">
                                <h5 class="mb-0">{{ $title_menu }}</h5>
                            </div>
                            <div class="col">
                            </div>
                        </div>
                        <hr class="horizontal dark mt-0">
                        <div class="row px-4 py-2">
                            <div class="col-lg-6">
                                <div class="nav-wrapper">
                                    @if ($authorize->add == '1')
                                        <a href="{{ url($url_menu . '/add') }}" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus"></i>&nbsp;&nbsp;
                                            @if ($isAdmin)
                                                Tambah Pengajuan (Admin)
                                            @else
                                                Ajukan Pinjaman
                                            @endif
                                        </a>
                                    @endif
                                    <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal"
                                        data-bs-target="#filterModal">
                                        <i class="fas fa-filter"></i>&nbsp;&nbsp;Filter Data
                                    </button>
                                </div>
                            </div>
                            <div class="col-lg-6 text-end">
                                @php

                                    $badgeClass = $isAdmin ? 'bg-info' : 'bg-primary';
                                    $badgeIcon = $isAdmin ? 'fas fa-user-shield' : 'fas fa-user';

                                    if ($isAdmin) {
                                        if ($userRole === 'kadmin') {
                                            $badgeText = 'Ketua Admin';
                                        } elseif ($userRole === 'akredt') {
                                            $badgeText = 'Admin Kredit';
                                        } elseif ($userRole === 'ketuum') {
                                            $badgeText = 'Ketua Umum';
                                        } elseif ($userRole === 'atrans') {
                                            $badgeText = 'Admin Transfer';
                                        } else {
                                            $badgeText = 'Admin';
                                        }
                                    } else {
                                        $badgeText = 'Anggota Koperasi';
                                    }
                                @endphp
                                <div class="badge {{ $badgeClass }} me-2">
                                    <i class="{{ $badgeIcon }} me-1"></i>
                                    {{ $badgeText }}
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="filterModal" tabindex="-1" aria-labelledby="filterModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form id="filterForm">
                                        <div class="modal-header">
                                            <h5 class="modal-title font-weight-bold" id="filterModalLabel">
                                                Filter Data Pengajuan Pinjaman
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>

                                        <div class="modal-body p-3">
                                            <!-- Filter Summary -->
                                            <div class="mb-3 p-3 bg-light rounded">
                                                <small class="text-muted d-block mb-2">Filter Aktif:</small>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <span id="preview-periode" class="badge bg-secondary">-</span>
                                                    <span id="preview-status" class="badge bg-info">-</span>
                                                    <span id="preview-jenis" class="badge bg-warning" style="display: none;">-</span>
                                                </div>
                                            </div>

                                            <!-- Filter Periode -->
                                            <div class="row mb-3">
                                                <div class="col-6">
                                                    <label for="bulan" class="form-label font-weight-bold">Bulan</label>
                                                    <select class="form-select form-select-sm" name="bulan" id="bulan">
                                                        <option value="all" {{ request('bulan', 'all') == 'all' ? 'selected' : '' }}>Semua Bulan</option>
                                                        <option value="01" {{ request('bulan') == '01' ? 'selected' : '' }}>Januari</option>
                                                        <option value="02" {{ request('bulan') == '02' ? 'selected' : '' }}>Februari</option>
                                                        <option value="03" {{ request('bulan') == '03' ? 'selected' : '' }}>Maret</option>
                                                        <option value="04" {{ request('bulan') == '04' ? 'selected' : '' }}>April</option>
                                                        <option value="05" {{ request('bulan') == '05' ? 'selected' : '' }}>Mei</option>
                                                        <option value="06" {{ request('bulan') == '06' ? 'selected' : '' }}>Juni</option>
                                                        <option value="07" {{ request('bulan') == '07' ? 'selected' : '' }}>Juli</option>
                                                        <option value="08" {{ request('bulan') == '08' ? 'selected' : '' }}>Agustus</option>
                                                        <option value="09" {{ request('bulan') == '09' ? 'selected' : '' }}>September</option>
                                                        <option value="10" {{ request('bulan') == '10' ? 'selected' : '' }}>Oktober</option>
                                                        <option value="11" {{ request('bulan') == '11' ? 'selected' : '' }}>November</option>
                                                        <option value="12" {{ request('bulan') == '12' ? 'selected' : '' }}>Desember</option>
                                                    </select>
                                                </div>
                                                <div class="col-6">
                                                    <label for="tahun" class="form-label font-weight-bold">Tahun</label>
                                                    <input type="number" class="form-control form-control-sm" name="tahun" id="tahun"
                                                           min="2020" max="{{ date('Y') + 2 }}"
                                                           value="{{ request('tahun', date('Y')) }}"
                                                           placeholder="Tahun">
                                                </div>
                                            </div>

                                            <!-- Status dan Jenis -->
                                            <div class="row">
                                                <div class="col-6">
                                                    <label for="status" class="form-label font-weight-bold">Status</label>
                                                    <select class="form-select form-select-sm" name="status" id="status">
                                                        <option value="all" {{ request('status', 'all') == 'all' ? 'selected' : '' }}>Semua Status</option>
                                                        <option value="0" {{ request('status') == '0' ? 'selected' : '' }}>Pending</option>
                                                        <option value="1" {{ request('status') == '1' ? 'selected' : '' }}>Approved Admin 1</option>
                                                        <option value="2" {{ request('status') == '2' ? 'selected' : '' }}>Approved Admin 2</option>
                                                        <option value="3" {{ request('status') == '3' ? 'selected' : '' }}>Approved Ketua</option>
                                                        <option value="4" {{ request('status') == '4' ? 'selected' : '' }}>Sudah Transfer</option>
                                                        <option value="5" {{ request('status') == '5' ? 'selected' : '' }}>Selesai</option>
                                                        <option value="-1" {{ request('status') == '-1' ? 'selected' : '' }}>Ditolak</option>
                                                    </select>
                                                </div>
                                                <div class="col-6">
                                                    <label for="jenis_pengajuan" class="form-label font-weight-bold">Jenis</label>
                                                    <select class="form-select form-select-sm" name="jenis_pengajuan" id="jenis_pengajuan">
                                                        <option value="" {{ request('jenis_pengajuan') == '' ? 'selected' : '' }}>Semua Jenis</option>
                                                        <option value="baru" {{ request('jenis_pengajuan') == 'baru' ? 'selected' : '' }}>Pengajuan Baru</option>
                                                        <option value="top_up" {{ request('jenis_pengajuan') == 'top_up' ? 'selected' : '' }}>Top Up</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                                                Batal
                                            </button>
                                            <button type="button" class="btn btn-warning btn-sm" id="resetFilterBtn">
                                                Reset
                                            </button>
                                            <button type="button" class="btn btn-primary btn-sm" id="applyFilterBtn">
                                                Terapkan Filter
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="row px-4 py-2">
                            <div class="table-responsive">
                                <table class="table display" id="list_{{ $dmenu }}">
                                    <thead class="thead-light" style="background-color:#00b7bd4f;">
                                        <tr>
                                            <th>Action</th>
                                            <th>No</th>
                                            <th>Tenor Pinjaman</th>
                                            @foreach ($table_header as $header)
                                                @if ($header->list == '1')
                                                    <th>{{ $header->alias }}</th>
                                                @endif
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($table_detail as $detail)
                                            @php
                                                $vcount = $loop->iteration;
                                                $primary = 'nomor_pinjaman';
                                            @endphp
                                            @php

                                                $rowBgColor = '';
                                                $rowClass = '';

                                                $status = $detail->status ?? '0';

                                                // Row yang ditolak atau tidak aktif = merah
                                                if ($detail->isactive == '0' || $status == '-1') {
                                                    $rowBgColor = '#ffe9ed';
                                                    $rowClass = 'bg-danger-light';
                                                } else {
                                                    $userLevel = \App\Helpers\Koperasi\Pengajuan\ApprovalHelper::getUserLevel(
                                                        $userRole,
                                                    );

                                                    if ($userRole === 'atrans') {
                                                        // Admin transfer: status 3 tanpa tanggal_transfer = putih (bisa transfer), dengan tanggal_transfer = hijau (sudah transfer)
                                                        if ($status === '3') {
                                                            if ($detail->tanggal_transfer) {
                                                                $rowBgColor = '#e8f5e9';
                                                                $rowClass = 'bg-success-light';
                                                            }
                                                            // Jika tidak ada tanggal_transfer, tetap putih (bisa transfer)
                                                        } elseif ($status === '4') {
                                                            // Status 4 = sudah transfer = hijau
                                                            $rowBgColor = '#e8f5e9';
                                                            $rowClass = 'bg-success-light';
                                                        }
                                                    } elseif ($userLevel !== null) {
                                                        // Untuk admin approval:
                                                        // - Row yang bisa di-approve (status = userLevel - 1) = putih (default, tidak perlu set background)
                                                        // - Row yang sudah di-approve oleh user tersebut (status = userLevel) = hijau
                                                        // - Row yang sudah melewati level user (status > userLevel) = hijau juga
                                                        $currentStatusInt = (int) $status;
                                                        if ($currentStatusInt >= $userLevel && $currentStatusInt <= 3) {
                                                            // Status yang sudah di-approve atau sudah melewati level user = hijau
                                                            $rowBgColor = '#e8f5e9';
                                                            $rowClass = 'bg-success-light';
                                                        }
                                                        // Status yang bisa di-approve (status = userLevel - 1) tetap putih (default, tidak set background)
                                                    }
                                                }
                                            @endphp
                                            <tr style="{{ $rowBgColor ? 'background-color:' . $rowBgColor . ' !important;' : '' }}"
                                                class="{{ $rowClass }}" data-status="{{ $detail->status ?? '0' }}"
                                                data-active="{{ $detail->isactive }}">

                                                <td class="text-sm font-weight-normal">
                                                    @php

                                                        $canApprove = false;
                                                        $canTransfer = false;
                                                        $canEdit = false;
                                                        $canDelete = false;
                                                        $approvalText = 'Approve';

                                                        $status = $detail->status ?? '0';

                                                        // Logika approval: admin level 1 approve status 0, admin level 2 approve status 1, admin level 3 approve status 2
                                                        if ($isAdmin && $authorize->approval == '1') {
                                                            $userLevel = \App\Helpers\Koperasi\Pengajuan\ApprovalHelper::getUserLevel(
                                                                $userRole,
                                                            );
                                                            if ($userLevel !== null) {
                                                                $expectedStatus = (string) ($userLevel - 1);
                                                                $canApprove = $status === $expectedStatus;
                                                            }
                                                        }

                                                        $canTransfer = $userRole === 'atrans' && $status === '3';

                                                        if ($userRole === 'kadmin') {
                                                            $approvalText = 'Verifikasi';
                                                        } elseif ($userRole === 'akredt') {
                                                            $approvalText = 'Review Kredit';
                                                        } elseif ($userRole === 'ketuum') {
                                                            $approvalText = 'Approval Final';
                                                        } else {
                                                            $approvalText = 'Approve';
                                                        }

                                                        if (!$isAdmin) {
                                                            $canEdit =
                                                                $authorize->edit == '1' &&
                                                                $userNik &&
                                                                $detail->nik === $userNik &&
                                                                $status === '0' &&
                                                                $detail->isactive == 1;
                                                            $canDelete =
                                                                $authorize->delete == '1' &&
                                                                $userNik &&
                                                                $detail->nik === $userNik &&
                                                                $status === '0';
                                                        } else {
                                                            // Admin hanya kadmin yang bisa edit, dan hanya pada status 0 dan 1
                                                            $canEdit =
                                                                $authorize->edit == '1' &&
                                                                $userRole === 'kadmin' &&
                                                                in_array($status, ['0', '1']) &&
                                                                $detail->isactive == 1;
                                                            $canDelete = $authorize->delete == '1' && $status === '0';
                                                        }
                                                    @endphp
                                                    <div class="btn-group">
                                                        <button class="btn btn-primary btn-sm mb-0 px-3" type="button"
                                                            title="View Data"
                                                            onclick="window.location='{{ url($url_menu . '/show' . '/' . encrypt($detail->$primary)) }}'">
                                                            <i class="fas fa-eye"> </i><span class="font-weight-bold">
                                                                View
                                                        </button>

                                                        @if ($canApprove || $canTransfer || $canEdit || $canDelete)
                                                            <button type="button"
                                                                class="btn btn-sm btn-primary mb-0 px-3 dropdown-toggle dropdown-toggle-split"
                                                                data-bs-toggle="dropdown" aria-expanded="false">
                                                                <span class="visually-hidden">Toggle Dropdown</span>
                                                            </button>
                                                            <ul class="dropdown-menu">
                                                                @if ($canApprove)
                                                                    <li>
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-success mx-2 mb-0 w-90"
                                                                            title="Approve Loan"
                                                                            onclick="window.location='{{ url($url_menu . '/show' . '/' . encrypt($detail->$primary)) }}'">
                                                                            <i class="fas fa-check-circle me-2"></i>
                                                                            <span
                                                                                class="font-weight-bold">{{ $approvalText }}</span>
                                                                        </button>
                                                                    </li>
                                                                    <li>
                                                                        <hr class="dropdown-divider">
                                                                    </li>
                                                                @endif

                                                                @if ($canTransfer)
                                                                    <li>
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-info mx-2 mb-0 w-90"
                                                                            title="Process Transfer"
                                                                            onclick="window.location='{{ url($url_menu . '/show' . '/' . encrypt($detail->$primary)) }}'">
                                                                            <i class="fas fa-money-bill-transfer me-2"></i>
                                                                            <span class="font-weight-bold">Proses
                                                                                Transfer</span>
                                                                        </button>
                                                                    </li>
                                                                    <li>
                                                                        <hr class="dropdown-divider">
                                                                    </li>
                                                                @endif

                                                                @if ($canEdit)
                                                                    <li>
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-warning mx-2 mb-0 w-90"
                                                                            title="Edit Data"
                                                                            onclick="window.location='{{ url($url_menu . '/edit' . '/' . encrypt($detail->$primary)) }}'">
                                                                            <i class="fas fa-edit"></i><span
                                                                                class="font-weight-bold"> Edit</span>
                                                                        </button>
                                                                    </li>
                                                                    <li>
                                                                        <hr class="dropdown-divider">
                                                                    </li>
                                                                @endif

                                                                @if ($canDelete)
                                                                    <form
                                                                        action="{{ url($url_menu . '/' . encrypt($detail->$primary)) }}"
                                                                        method="POST" style="display: inline">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <li>
                                                                            <button type="submit"
                                                                                class="btn btn-sm btn-{{ $detail->isactive == '0' ? 'success' : 'danger' }} mx-2 mb-0 w-90"
                                                                                title="Toggle Status"
                                                                                onclick="return deleteData(event, '{{ $detail->$primary }}','{{ $detail->isactive == '0' ? 'Aktifkan' : 'Non Aktifkan' }}')">
                                                                                <i
                                                                                    class="fas fa-{{ $detail->isactive == '0' ? 'user-check' : 'user-slash' }} me-2"></i>
                                                                                <span class="font-weight-bold">
                                                                                    {{ $detail->isactive == '0' ? 'Aktifkan' : 'Non Aktifkan' }}
                                                                                </span>
                                                                            </button>
                                                                        </li>
                                                                    </form>
                                                                @endif
                                                            </ul>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td>{{ $vcount }}</td>
                                                <td class="text-sm">
                                                    @php
                                                        $tenorOptionsManual = $tenorOptionsManual ?? collect(\App\Helpers\Koperasi\Constants\EnumValues::get('tenor_options'))
                                                            ->pluck('name', 'value');
                                                        $tenorRaw = $detail->{\App\Models\TrsPinjaman::FIELD_TENOR_PINJAMAN} ?? null;
                                                        $tenorText = $tenorRaw !== null ? ($tenorOptionsManual[$tenorRaw] ?? $tenorRaw.' Bulan') : '-';
                                                    @endphp
                                                    {{ $tenorText }}
                                                </td>
                                                @foreach ($table_header as $field)
                                                    @if ($field->list == '1')
                                                        @php
                                                            $string = $field->field;
                                                        @endphp
                                                        @if ($field->field == 'status')
                                                            @php
                                                                $statusLabel = match ($detail->$string) {
                                                                    '0' => ['label' => 'Pending', 'class' => 'bg-warning text-white'],
                                                                    '1' => ['label' => 'Approved Admin 1', 'class' => 'bg-success'],
                                                                    '2' => ['label' => 'Approved Admin 2', 'class' => 'bg-success'],
                                                                    '3' => ['label' => 'Approved Ketua Umum', 'class' => 'bg-success'],
                                                                    '4' => ['label' => 'Sudah di Transfer', 'class' => 'bg-info'],
                                                                    '5' => ['label' => 'Pinjaman Selesai', 'class' => 'bg-primary'],
                                                                    '-1' => ['label' => 'Ditolak', 'class' => 'bg-danger'],
                                                                    default => ['label' => $detail->$string, 'class' => 'bg-secondary'],
                                                                };
                                                            @endphp
                                                            <td class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                <span class="badge {{ $statusLabel['class'] }}">{{ $statusLabel['label'] }}</span>
                                                            </td>
                                                        @elseif ($field->field == 'isactive')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                <span
                                                                    class="badge badge-sm bg-gradient-{{ $detail->isactive == '1' ? 'success' : 'danger' }}">
                                                                    {{ $detail->isactive == '1' ? 'Aktif' : 'Tidak Aktif' }}
                                                                </span>
                                                            </td>
                                                        @elseif ($field->type == 'currency')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }} text-currency text-end">
                                                                {{ $format->CurrencyFormat($detail->$string, $field->decimals ?? 0, $field->sub ?: 'Rp.') }}
                                                            </td>
                                                        @elseif ($field->type == 'date' || $field->type == 'datetime')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }} {{ $field->class == 'check-date' ? $detail->$string : '' }}">
                                                                {{ $format->DateFormat($detail->$string) }}
                                                            </td>
                                                            @if ($field->note != '')
                                                                <p id="datenote" style="display: none">
                                                                    {{ $field->note }}
                                                                </p>
                                                            @else
                                                                <p id="datenote" style="display: none">Date Expired <=
                                                                        {{ $field->length }} Day</p>
                                                            @endif
                                                            @if ($field->class == 'check-date')
                                                                <script>
                                                                    var inputDate = new Date('{{ $detail->$string }}');
                                                                    var currentDate = new Date();
                                                                    var futureDate = new Date(currentDate.setDate(currentDate.getDate() + parseInt('{{ $field->length }}')));

                                                                    if (inputDate <= futureDate) {
                                                                        $('.{{ $detail->$string }}').parents('tr').addClass('exp');
                                                                        $('.{{ $detail->$string }}').parents('tr').css('background-color', '#ffe768');
                                                                    }
                                                                </script>
                                                            @endif
                                                        @elseif ($field->type == 'enum')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                {{ $detail->$string ?? '-' }}
                                                            </td>
                                                        @elseif($field->type == 'image')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                @if ($detail->$string && $detail->$string !== 'noimage.png')
                                                                    <span class="my-2 text-xs">
                                                                        <img src="{{ file_exists(public_path('storage/' . $detail->$string . 'tumb.png')) ? asset('/storage' . '/' . $detail->$string . 'tumb.png') : asset('storage/' . $detail->$string) }}"
                                                                            alt="image" style="height: 35px;"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#imageModal{{ $field->field }}{{ $vcount }}">
                                                                    </span>

                                                                    <div class="modal fade"
                                                                        id="imageModal{{ $field->field }}{{ $vcount }}"
                                                                        tabindex="-1" role="dialog"
                                                                        aria-labelledby="imageModalLabel"
                                                                        aria-hidden="true">
                                                                        <div class="modal-dialog modal-dialog-centered"
                                                                            role="document">
                                                                            <div class="modal-content">
                                                                                <div class="modal-header">
                                                                                    <h5 class="modal-title"
                                                                                        id="imageModalLabel">
                                                                                        Preview Image
                                                                                    </h5>
                                                                                    <button type="button"
                                                                                        class="btn-close"
                                                                                        data-bs-dismiss="modal"
                                                                                        aria-label="Close">
                                                                                        <span
                                                                                            aria-hidden="true">&times;</span>
                                                                                    </button>
                                                                                </div>
                                                                                <div class="modal-body">
                                                                                    <img src="{{ asset('/storage' . '/' . $detail->$string) }}"
                                                                                        id="preview" alt="image"
                                                                                        class="w-100 border-radius-lg shadow-sm">
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @else
                                                                    <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                        @elseif ($field->type == 'file')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                @if ($detail->$string)
                                                                    <a target="_blank"
                                                                        class="btn btn-sm btn-outline-success mb-0 py-1 px-2"
                                                                        href="{{ asset('/storage' . '/' . $detail->$string) }}">
                                                                        <i aria-hidden="true"
                                                                            class="fas fa-file-lines text-lg">
                                                                        </i>
                                                                        {{ $field->alias }}</a>
                                                                @else
                                                                    <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                        @elseif($field->type == 'join')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                @if ($field->query != '')
                                                                    @php
                                                                        $query =
                                                                            $field->query .
                                                                            "'" .
                                                                            $detail->$string .
                                                                            "'";
                                                                        $data_query = DB::select($query);
                                                                    @endphp
                                                                    @foreach ($data_query as $q)
                                                                        <?php $sAsArray = array_values((array) $q); ?>
                                                                        {{ $sAsArray[0] != '' ? $sAsArray[0] : '-' }}
                                                                    @endforeach
                                                                @else
                                                                    {{ $detail->$string ?? '-' }}
                                                                @endif
                                                            </td>
                                                        @elseif ($field->type == 'number')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }} text-number text-end {{ $field->class == 'check-stock' ? $detail->$string . $detail->{$field->sub} : '' }}">
                                                                {{ $detail->$string ?? '-' }}
                                                            </td>
                                                            @if ($field->note != '')
                                                                <p id="stocknote" style="display: none">
                                                                    {{ $field->note }}
                                                                </p>
                                                            @else
                                                                <p id="stocknote" style="display: none">Stock < minimal
                                                                        stock</p>
                                                            @endif
                                                            @if ($field->class == 'check-stock')
                                                                <script>
                                                                    var vstock = {{ $detail->$string }};
                                                                    var vminstock = {{ $detail->{$field->sub} }};

                                                                    if (vstock < vminstock) {
                                                                        $('.{{ $detail->$string . $detail->{$field->sub} }}').parents('tr').addClass('stock');
                                                                        $('.{{ $detail->$string . $detail->{$field->sub} }}').parents('tr').css('background-color', '#f93c3c');
                                                                        $('.{{ $detail->$string . $detail->{$field->sub} }}').parents('tr').css('color', '#000');
                                                                    }
                                                                </script>
                                                            @endif
                                                        @else
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                @if ($field->field == 'nik')
                                                                    {{ $detail->nik }}
                                                                    @if (isset($anggota_data[$detail->nik]))
                                                                        <br><small
                                                                            class="text-muted">{{ $anggota_data[$detail->nik]->nama_lengkap }}</small>
                                                                    @endif
                                                                @elseif ($field->link != '')
                                                                    <a target="_blank"
                                                                        href="{{ url($field->link . '/?id=' . encrypt($detail->$string)) }}">
                                                                        {{ $detail->$string ?? '-' }}&nbsp;&nbsp;
                                                                        <i aria-hidden="true"
                                                                            class="fas fa-external-link-alt"></i>
                                                                    </a>
                                                                @else
                                                                    {{ $detail->$string ?? '-' }}
                                                                @endif
                                                            </td>
                                                        @endif
                                                    @endif
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if (method_exists($table_detail, 'firstItem'))
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        Data {{ $table_detail->firstItem() }} - {{ $table_detail->lastItem() }}
                                        dari {{ $table_detail->total() }} data.
                                    </div>
                                    <div>
                                        {{ $table_detail->appends(request()->query())->links('pagination::bootstrap-4') }}
                                    </div>
                                </div>
                            @else
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        Total {{ $table_detail->count() }} data.
                                    </div>
                                </div>
                            @endif
                        </div>
                        <div class="row px-4 py-2">
                            <div class="col-lg">
                                <div class="nav-wrapper" id="noted">
                                    <code>
                                        Note :
                                        <i aria-hidden="true" style="color: #ffc2cd;" class="fas fa-circle"></i> Data
                                        Ditolak/Tidak Aktif &nbsp;&nbsp;
                                        <i aria-hidden="true" style="color: #a5d6a7;" class="fas fa-circle"></i> Data
                                        Sudah Disetujui / Sudah Dicairkan &nbsp;&nbsp;
                                        <i aria-hidden="true" style="color: #ffffff;" class="fas fa-circle"></i> Data
                                        Menunggu Persetujuan / Belum Dicairkan
                                    </code>
                                </div>
                            </div>
                        </div>
                    </div>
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
                    Swal.error('JS Not Found!!', 'Please Create File JS');
                </script>
            @endpush
        @endif
    @endif

    @push('js')
        <script>
            let columnAbjad = '';
            $(document).ready(function() {
                let numColumns = $('#list_{{ $dmenu }}').DataTable().columns().count();
                let columnNames = '';
                for (let index = 0; index < numColumns; index++) {
                    columnNames = $('#list_{{ $dmenu }}').DataTable().columns(index).header()[0].textContent;
                    if (columnNames == 'Status' || columnNames == 'status') {
                        columnAbjad = String.fromCharCode(65 + index);
                    }
                }

                if ($('*').hasClass('exp')) {
                    $('#noted').html(`<code>Note :( <i aria-hidden="true" style="color: #ffc2cd;"
                class="fas fa-circle"></i> Data not active ), ( <i aria-hidden="true"
                style="color: #ffe768;" class="fas fa-circle"></i> ` + $('#datenote').text() + ` )</code>`)
                }
                if ($('*').hasClass('stock')) {
                    $('#noted').html(`<code>Note :( <i aria-hidden="true" style="color: #ffc2cd;"
                class="fas fa-circle"></i> Data not active ), ( <i aria-hidden="true"
                style="color: #f93c3c;" class="fas fa-circle"></i> ` + $('#stocknote').text() + ` )</code>`)
                }
                if ($('*').hasClass('exp') && $('*').hasClass('stock')) {
                    $('#noted').html(`<code>Note :( <i aria-hidden="true" style="color: #ffc2cd;"
                class="fas fa-circle"></i> Data not active ), ( <i aria-hidden="true"
                style="color: #ffe768;" class="fas fa-circle"></i> ` + $('#datenote').text() + ` ), ( <i aria-hidden="true"
                style="color: #f93c3c;" class="fas fa-circle"></i> ` + $('#stocknote').text() + ` )</code>`)
                }
            });

            $('#list_{{ $dmenu }}').DataTable({
                "language": {
                    "search": "Cari :",
                    "lengthMenu": "Tampilkan _MENU_ baris",
                    "zeroRecords": "Maaf - Data tidak ada",
                    "info": "Data _START_ - _END_ dari _TOTAL_",
                    "infoEmpty": "Tidak ada data",
                    "infoFiltered": "(pencarian dari _MAX_ data)"
                },
                paging: false,
                info: false,
                searching: true,
                responsive: true,
                order: [],
                columnDefs: [{
                    targets: 0,
                    orderable: false,
                    width: '100px'
                }],
                dom: '<"row d-flex justify-content-between align-items-center"<"col-lg-12 d-flex justify-content-between align-items-center"Bf>>rtip',
                buttons: @include('components.export.datatable-buttons')
            });

            $('.dt-button').addClass('btn btn-secondary');
            $('.dt-button').removeClass('dt-button');
        </script>
    @endpush
