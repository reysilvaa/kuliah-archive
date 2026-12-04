@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => ''])

    <div class="card shadow-lg mx-4">
        <div class="card-body p-3">
            <div class="row gx-4">
                <div class="col-lg">
                    <div class="nav-wrapper">
                        <button class="btn btn-secondary mb-0" onclick="history.back()">
                            <i class="fas fa-arrow-left me-1"></i>
                            <span class="font-weight-bold">Kembali</span>
                        </button>

                        @if ($authorize->edit == '1' && $anggota->isactive == '1')
                            <a class="btn btn-primary mb-0" href="{{ url($url_menu . '/edit/' . encrypt($anggota->nik)) }}">
                                <i class="fas fa-edit me-1"></i>
                                <span class="font-weight-bold">Edit Data</span>
                            </a>
                        @endif

                        @if ($authorize->delete == '1' && $anggota->nik != 'msjit')
                            <button type="button" class="btn btn-danger mb-0"
                                onclick="confirmToggleAnggota('{{ $anggota->nama_lengkap }}', '{{ $anggota->isactive == '0' ? 'Aktifkan' : 'Non Aktifkan' }}', {{ $anggota->user_id ? 'true' : 'false' }}, '{{ encrypt($anggota->nik) }}')">
                                <i class="fas fa-{{ $anggota->isactive == '0' ? 'user-check' : 'user-slash' }} me-1"></i>
                                <span class="font-weight-bold">{{ $anggota->isactive == '0' ? 'Aktifkan' : 'Non Aktifkan' }}
                                    Anggota</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                @include('components.alert')

                <div class="card mb-4 shadow-sm">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <div class="avatar avatar-xxl">
                                    <img src="{{ $anggota->foto_ktp && $anggota->foto_ktp !== 'noimage.png' ? asset('storage/' . $anggota->foto_ktp) : asset('storage/noimage.png') }}"
                                        alt="profile_image" class="w-100 border-radius-lg shadow-sm">
                                </div>
                            </div>
                            <div class="col">
                                <div class="h-100">
                                    <h4 class="mb-2 font-weight-bold text-dark">{{ $anggota->nama_lengkap }}</h4>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p class="mb-1 text-sm">
                                                <strong class="d-inline-block" style="width: 100px;">NIK</strong><strong> :
                                                </strong>{{ $anggota->nik }}
                                            </p>
                                            <p class="mb-1 text-sm">
                                                <strong class="d-inline-block"
                                                    style="width: 100px;">Departemen</strong><strong> :
                                                </strong>{{ $anggota->departemen ?? '-' }}
                                            </p>
                                            <p class="mb-0 text-sm">
                                                <strong class="d-inline-block"
                                                    style="width: 100px;">Jabatan</strong><strong> :
                                                </strong>{{ $anggota->jabatan ?? '-' }}
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            <p class="mb-1 text-sm">
                                                <strong class="d-inline-block"
                                                    style="width: 100px;">Bergabung</strong><strong> : </strong>
                                                {{ $anggota->tanggal_bergabung ? $format->DateFormat($anggota->tanggal_bergabung, 'd/m/Y') : '-' }}
                                            </p>
                                            @if ($anggota->no_telp)
                                                <p class="mb-1 text-sm">
                                                    <strong class="d-inline-block"
                                                        style="width: 100px;">Telp</strong><strong> :
                                                    </strong>{{ $anggota->no_telp }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-auto">
                                <div class="text-end">
                                    @php
                                        $hasActiveLogin =
                                            $anggota->user_id &&
                                            isset($anggota->user_isactive) &&
                                            $anggota->user_isactive == '1';
                                        $hasInactiveLogin =
                                            $anggota->user_id &&
                                            isset($anggota->user_isactive) &&
                                            $anggota->user_isactive == '0';
                                    @endphp

                                    <div class="mb-2">
                                        <span
                                            class="badge badge-lg bg-gradient-{{ $anggota->isactive == '1' ? 'success' : 'danger' }} px-3 py-2">
                                            {{ $anggota->isactive == '1' ? 'ANGGOTA AKTIF' : 'ANGGOTA NONAKTIF' }}
                                        </span>
                                    </div>

                                    <div>
                                        @if ($hasActiveLogin)
                                            <span class="badge badge-lg bg-gradient-success px-3 py-2">
                                                LOGIN AKTIF
                                            </span>
                                        @elseif ($hasInactiveLogin)
                                            <span class="badge badge-lg bg-gradient-warning px-3 py-2">
                                                LOGIN NONAKTIF
                                            </span>
                                        @else
                                            <span class="badge badge-lg bg-gradient-secondary px-3 py-2">
                                                BELUM ADA LOGIN
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    
                    <div class="col-12 col-xl-4">
                        <div class="card mb-4">
                            <div class="card-header pb-0 p-3">
                                <h6 class="mb-0">Informasi Login</h6>
                            </div>
                            <div class="card-body p-3">
                                @if ($anggota->user_id)
                                    <div class="p-2 rounded bg-light border">
                                        <ul class="list-group">
                                            <li class="list-group-item border-0 ps-0 pt-0 text-sm bg-transparent">
                                                <strong class="d-inline-block"
                                                    style="width: 80px;">Username</strong><strong> : </strong>
                                                {{ $anggota->user_username ?: $anggota->nik }}
                                            </li>
                                            <li class="list-group-item border-0 ps-0 text-sm bg-transparent">
                                                <strong class="d-inline-block" style="width: 80px;">Email</strong><strong> :
                                                </strong>
                                                {{ $anggota->user_email ?: $anggota->nik . '@gmail.com' }}
                                            </li>
                                            <li class="list-group-item border-0 ps-0 text-sm bg-transparent">
                                                <strong class="d-inline-block" style="width: 80px;">Status</strong><strong>
                                                    : </strong>
                                                <span class="badge bg-{{ $hasActiveLogin ? 'success' : 'warning' }}">
                                                    {{ $hasActiveLogin ? 'Aktif' : 'Tidak Aktif' }}
                                                </span>
                                            </li>
                                        </ul>
                                    </div>
                                @else
                                    <div class="text-center p-3">
                                        <i class="fas fa-user-slash text-secondary fa-2x mb-2"></i>
                                        <p class="text-sm text-muted mb-0">Belum memiliki akses login</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        @foreach ($table_header_r as $header)
                            @if ($header->type == 'image')
                                <div class="card">
                                    <div class="card-header pb-0 p-3">
                                        <h6 class="mb-0">{{ $header->alias }}</h6>
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="text-center">
                                            <img src="{{ $anggota->{$header->field} && $anggota->{$header->field} !== 'noimage.png' ? asset('storage/' . $anggota->{$header->field}) : asset('storage/noimage.png') }}"
                                                alt="{{ $header->alias }}" class="img-fluid border-radius-lg shadow-sm"
                                                style="max-height: 200px;">
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    
                    <div class="col-12 col-xl-4">
                        <div class="card h-100">
                            <div class="card-header pb-0 p-3">
                                <h6 class="mb-0">Data Pribadi</h6>
                            </div>
                            <div class="card-body p-3">
                                <ul class="list-group">
                                    @foreach ($table_header_l as $header)
                                        @if ($header->type != 'hidden' && $header->field != 'user_id')
                                            <li class="list-group-item border-0 ps-0 text-sm">
                                                <strong class="d-inline-block"
                                                    style="width: 140px;">{{ $header->alias }}</strong><strong> : </strong>
                                                @if ($header->field == 'nik')
                                                    {{ $anggota->nik ?: '-' }}
                                                @elseif ($header->field == 'jenis_kelamin')
                                                    {{ $anggota->{$header->field} == 'L' ? 'Laki-laki' : 'Perempuan' }}
                                                @elseif ($header->type == 'date')
                                                    {{ $anggota->{$header->field} ? $format->DateFormat($anggota->{$header->field}, 'd/m/Y') : '-' }}
                                                @elseif ($header->type == 'currency')
                                                    {{ $format->CurrencyFormat($anggota->{$header->field} ?? 0) }}
                                                @elseif ($header->type == 'enum')
                                                    @if ($header->query != '')
                                                        @php
                                                            $data_query = DB::select($header->query);
                                                            $displayValue = '-';
                                                            foreach ($data_query as $q) {
                                                                $sAsArray = array_values((array) $q);
                                                                if ($sAsArray[0] == $anggota->{$header->field}) {
                                                                    $displayValue = $sAsArray[1];
                                                                    break;
                                                                }
                                                            }
                                                        @endphp
                                                        {{ $displayValue }}
                                                    @else
                                                        {{ $anggota->{$header->field} ?: '-' }}
                                                    @endif
                                                @else
                                                    {{ $anggota->{$header->field} ?: '-' }}
                                                @endif
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-xl-4 mt-4 mt-xl-0">
                        <div class="card h-100">
                            <div class="card-header pb-0 p-3">
                                <h6 class="mb-0">Data Pekerjaan & Bank</h6>
                            </div>
                            <div class="card-body p-3">
                                <ul class="list-group">
                                    @foreach ($table_header_r as $header)
                                        @if ($header->type != 'hidden' && $header->type != 'image')
                                            <li class="list-group-item border-0 ps-0 text-sm">
                                                <strong class="d-inline-block"
                                                    style="width: 140px;">{{ $header->alias }}</strong><strong> :
                                                </strong>
                                                @if ($header->type == 'date')
                                                    {{ $anggota->{$header->field} ? $format->DateFormat($anggota->{$header->field}, 'd/m/Y') : '-' }}
                                                @elseif ($header->type == 'currency')
                                                    {{ $format->CurrencyFormat($anggota->{$header->field} ?? 0) }}
                                                @elseif ($header->type == 'enum')
                                                    @if ($header->query != '')
                                                        @php
                                                            $data_query = DB::select($header->query);
                                                            $displayValue = '-';
                                                            foreach ($data_query as $q) {
                                                                $sAsArray = array_values((array) $q);
                                                                if ($sAsArray[0] == $anggota->{$header->field}) {
                                                                    $displayValue = $sAsArray[1];
                                                                    break;
                                                                }
                                                            }
                                                        @endphp
                                                        {{ $displayValue }}
                                                    @else
                                                        {{ $anggota->{$header->field} ?: '-' }}
                                                    @endif
                                                @else
                                                    {{ $anggota->{$header->field} ?: '-' }}
                                                @endif
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                
                @if (isset($pinjaman) && count($pinjaman) > 0)
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header pb-0">
                                    <div class="d-flex justify-content-between">
                                        <h6>Riwayat Pinjaman</h6>
                                        <span class="badge bg-primary">{{ count($pinjaman) }} Pinjaman</span>
                                    </div>
                                </div>
                                <div class="card-body px-0 pt-3 pb-3">
                                    <div class="table-responsive px-3">
                                        <table class="table align-items-center mb-3 display" id="pinjaman_table">
                                            <thead class="thead-light" style="background-color: #00b7bd4f;">
                                                <tr>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                        No Pinjaman</th>
                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                        Periode</th>
                                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                        Nominal</th>
                                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                        Tenor</th>
                                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                        Status</th>
                                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                        Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($pinjaman->take(5) as $item)
                                                    <tr>
                                                        <td class="text-sm font-weight-normal">
                                                            <div class="d-flex px-2 py-1">
                                                                <div class="d-flex flex-column justify-content-center">
                                                                    <h6 class="mb-0 text-sm">{{ $item->nomor_pinjaman ?? '-' }}</h6>
                                                                    <p class="text-xs text-secondary mb-0">
                                                                        {{ $item->jenis_pengajuan == 'top_up' ? 'Top Up' : 'Pinjaman Baru' }}
                                                                    </p>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="text-sm font-weight-normal">
                                                            <p class="text-xs font-weight-bold mb-0">{{ $item->periode_pencairan ?? '-' }}</p>
                                                            <p class="text-xs text-secondary mb-0">
                                                                {{ $item->tanggal_pengajuan ? $format->DateFormat($item->tanggal_pengajuan, 'd/m/Y') : '-' }}
                                                            </p>
                                                        </td>
                                                        <td class="align-middle text-center text-sm font-weight-normal">
                                                            <span class="text-xs font-weight-bold">{{ $format->CurrencyFormat($item->nominal_pinjaman ?? 0) }}</span>
                                                        </td>
                                                        <td class="align-middle text-center text-sm font-weight-normal">
                                                            <span class="text-xs font-weight-bold">{{ $item->tenor_pinjaman ?? '-' }}</span>
                                                        </td>
                                                        <td class="align-middle text-center text-sm font-weight-normal">
                                                            @php
                                                                $status = $item->status ?? '0';
                                                                $statusConfig = match($status) {
                                                                    '0' => ['color' => 'info', 'text' => 'Pending'],
                                                                    '1' => ['color' => 'info', 'text' => 'Approved Admin 1'],
                                                                    '2' => ['color' => 'info', 'text' => 'Approved Admin 2'],
                                                                    '3' => ['color' => 'primary', 'text' => 'Approved Ketua'],
                                                                    '4' => ['color' => 'success', 'text' => 'Sudah Transfer'],
                                                                    '5' => ['color' => 'success', 'text' => 'Lunas'],
                                                                    '-1' => ['color' => 'danger', 'text' => 'Ditolak'],
                                                                    default => ['color' => 'secondary', 'text' => 'Unknown'],
                                                                };
                                                            @endphp
                                                            <span class="badge badge-sm bg-{{ $statusConfig['color'] }}">
                                                                {{ $statusConfig['text'] }}
                                                            </span>
                                                        </td>
                                                        <td class="align-middle text-center text-sm font-weight-normal">
                                                            <span class="text-xs font-weight-bold text-success">{{ $format->CurrencyFormat($item->total_pinjaman ?? 0) }}</span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    @if (method_exists($pinjaman, 'firstItem'))
                                        <div class="d-flex justify-content-between align-items-center px-3 pb-3">
                                            <div>
                                                Data {{ $pinjaman->firstItem() }} - {{ $pinjaman->lastItem() }}
                                                dari {{ $pinjaman->total() }} data.
                                            </div>
                                            <div>
                                                {{ $pinjaman->appends(request()->query())->links('pagination::bootstrap-4') }}
                                            </div>
                                        </div>
                                    @else
                                        <div class="d-flex justify-content-between align-items-center px-3 pb-3">
                                            <div>
                                                Total {{ count($pinjaman) }} data.
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    
    <script>
        function confirmToggleAnggota(nama, action, hasLogin, encryptedId) {
            let message = `Apakah Anda yakin ingin ${action.toLowerCase()} anggota "${nama}"?`;

            if (action === 'Non Aktifkan' && hasLogin) {
                message += '\n\nPerhatian: Akses login anggota akan ikut dinonaktifkan.';
            }

            if (confirm(message)) {
                
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `{{ url($url_menu) }}/${encryptedId}`;

                const csrfToken = document.createElement('input');
                csrfToken.type = 'hidden';
                csrfToken.name = '_token';
                csrfToken.value = '{{ csrf_token() }}';

                const methodField = document.createElement('input');
                methodField.type = 'hidden';
                methodField.name = '_method';
                methodField.value = 'DELETE';

                form.appendChild(csrfToken);
                form.appendChild(methodField);
                document.body.appendChild(form);
                form.submit();
            }
        }

        
        $(document).ready(function() {
            
            if ($('#pinjaman_table').length) {
                $('#pinjaman_table').DataTable({
                    paging: false, 
                    info: false, 
                    searching: true,
                    responsive: true,
                    language: {
                        search: "Cari :",
                        lengthMenu: "Tampilkan _MENU_ baris",
                        zeroRecords: "Maaf - Data tidak ada",
                        info: "Data _START_ - _END_ dari _TOTAL_",
                        infoEmpty: "Tidak ada data",
                        infoFiltered: "(pencarian dari _MAX_ data)"
                    },
                    dom: 'Bfrtip',
                    buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel me-1 text-lg text-success"></i><span class="font-weight-bold"> Excel</span>',
                        exportOptions: {
                            columns: ':visible'
                        }
                    }]
                });
            }

            
            if ($('#potongan_table').length) {
                $('#potongan_table').DataTable({
                    paging: false, 
                    info: false, 
                    searching: true,
                    responsive: true,
                    language: {
                        search: "Cari :",
                        lengthMenu: "Tampilkan _MENU_ baris",
                        zeroRecords: "Maaf - Data tidak ada",
                        info: "Data _START_ - _END_ dari _TOTAL_",
                        infoEmpty: "Tidak ada data",
                        infoFiltered: "(pencarian dari _MAX_ data)"
                    },
                    dom: 'Bfrtip',
                    buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel me-1 text-lg text-success"></i><span class="font-weight-bold"> Excel</span>',
                        exportOptions: {
                            columns: ':visible'
                        }
                    }]
                });
            }

            
            $('.dt-button').addClass('btn btn-secondary');
            $('.dt-button').removeClass('dt-button');
        });
    </script>

@endsection
