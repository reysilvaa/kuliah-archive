@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => ''])

    <div class="card shadow-lg mx-4">
        <div class="card-body p-3">
            <div class="row gx-4">
                <div class="col-lg">
                    <div class="nav-wrapper">
                        <button class="btn btn-secondary mb-0" onclick="window.location='{{ URL::to($url_menu) }}'">
                            <i class="fas fa-arrow-left me-1"></i>
                            <span class="font-weight-bold">Kembali</span>
                        </button>
                        @if ($authorize->edit == '1' && $list->isactive == '1')
                            <button class="btn btn-primary mb-0"
                                onclick="window.location='{{ url($url_menu . '/edit/' . encrypt($list->id)) }}'">
                                <i class="fas fa-edit me-1"></i>
                                <span class="font-weight-bold">Simpan</span>
                            </button>
                        @endif
                        @if ($authorize->delete == '1')
                            <form action="{{ url($url_menu . '/' . encrypt($list->id)) }}" method="POST"
                                style="display: inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="btn btn-{{ $list->isactive == '0' ? 'success' : 'danger' }} mb-0"
                                    onclick="return confirmToggle(event, '{{ $list->id }}', '{{ $list->isactive == '0' ? 'Aktifkan' : 'Non-Aktifkan' }}')">
                                    <i class="fas fa-{{ $list->isactive == '0' ? 'check' : 'times' }} me-1"></i>
                                    <span
                                        class="font-weight-bold">{{ $list->isactive == '0' ? 'Aktifkan' : 'Non-Aktifkan' }}
                                        Periode</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4" style="padding-bottom: 100px !important;">
        <div class="row">
            <div class="col-md-12">
                @include('components.alert')

                <div class="row">
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header pb-0">
                                <h6 class="mb-0">Informasi Periode</h6>
                                <p class="text-sm mb-0 text-muted">Detail periode pencairan</p>
                            </div>
                            <div class="card-body">
                                @foreach ($table_header_l as $header)
                                    <div class="row mb-3">
                                        <div class="col-sm-4">
                                            <strong>{{ $header->alias }}:</strong>
                                        </div>
                                        <div class="col-sm-8">
                                            @if ($header->field == 'id')
                                                <span class="badge bg-primary">{{ $list->{$header->field} }}</span>
                                            @elseif ($header->field == 'periode_pencairan')
                                                <span class="badge bg-info text-white">
                                                    @php
                                                        $months = [
                                                            1 => 'Januari',
                                                            2 => 'Februari',
                                                            3 => 'Maret',
                                                            4 => 'April',
                                                            5 => 'Mei',
                                                            6 => 'Juni',
                                                            7 => 'Juli',
                                                            8 => 'Agustus',
                                                            9 => 'September',
                                                            10 => 'Oktober',
                                                            11 => 'November',
                                                            12 => 'Desember',
                                                        ];
                                                        $periode = $list->periode_pencairan;
                                                        if (strlen($periode) >= 6) {
                                                            $bulan = (int) substr($periode, 0, 2);
                                                            $tahun = substr($periode, 2, 4);
                                                            echo ($months[$bulan] ?? $bulan) . ' ' . $tahun;
                                                        } else {
                                                            echo $periode;
                                                        }
                                                    @endphp
                                                </span>
                                            @elseif ($header->type == 'date')
                                                {{ $list->{$header->field} ? $format->DateFormat($list->{$header->field}, 'd/m/Y') : '-' }}
                                            @elseif ($header->type == 'currency')
                                                {{ $format->CurrencyFormat($list->{$header->field} ?? 0) }}
                                            @elseif ($header->type == 'enum' && $header->query)
                                                @php
                                                    $options = DB::select($header->query);
                                                    $displayValue = $list->{$header->field};
                                                    foreach ($options as $option) {
                                                        $optionArray = array_values((array) $option);
                                                        if ($optionArray[0] == $list->{$header->field}) {
                                                            $displayValue = $optionArray[1] ?? $optionArray[0];
                                                            break;
                                                        }
                                                    }
                                                @endphp
                                                {{ $displayValue }}
                                            @else
                                                {{ $list->{$header->field} ?: '-' }}
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header pb-0">
                                <h6 class="mb-0">Informasi Sistem</h6>
                                <p class="text-sm mb-0 text-muted">Status dan informasi sistem</p>
                            </div>
                            <div class="card-body">
                                @foreach ($table_header_r as $header)
                                    <div class="row mb-3">
                                        <div class="col-sm-4">
                                            <strong>{{ $header->alias }}:</strong>
                                        </div>
                                        <div class="col-sm-8">
                                            @if ($header->field == 'isactive')
                                                @if ($list->isactive == '1')
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check-circle me-1"></i>Aktif
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary">
                                                        <i class="fas fa-times-circle me-1"></i>Non-Aktif
                                                    </span>
                                                @endif
                                            @elseif ($header->type == 'date')
                                                {{ $list->{$header->field} ? $format->DateFormat($list->{$header->field}, 'd/m/Y') : '-' }}
                                            @elseif ($header->type == 'currency')
                                                {{ $format->CurrencyFormat($list->{$header->field} ?? 0) }}
                                            @elseif ($header->type == 'enum' && $header->query)
                                                @php
                                                    $options = DB::select($header->query);
                                                    $displayValue = $list->{$header->field};
                                                    foreach ($options as $option) {
                                                        $optionArray = array_values((array) $option);
                                                        if ($optionArray[0] == $list->{$header->field}) {
                                                            $displayValue = $optionArray[1] ?? $optionArray[0];
                                                            break;
                                                        }
                                                    }
                                                @endphp
                                                {{ $displayValue }}
                                            @else
                                                {{ $list->{$header->field} ?: '-' }}
                                            @endif
                                        </div>
                                    </div>
                                @endforeach

                                <div class="row mb-3">
                                    <div class="col-sm-4">
                                        <strong>Dibuat:</strong>
                                    </div>
                                    <div class="col-sm-8">
                                        {{ $list->created_at->format('d/m/Y H:i:s') }}
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-sm-4">
                                        <strong>Diupdate:</strong>
                                    </div>
                                    <div class="col-sm-8">
                                        {{ $list->updated_at->format('d/m/Y H:i:s') }}
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-sm-4">
                                        <strong>User Create:</strong>
                                    </div>
                                    <div class="col-sm-8">
                                        {{ $list->user_create ?? '-' }}
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-sm-4">
                                        <strong>User Update:</strong>
                                    </div>
                                    <div class="col-sm-8">
                                        {{ $list->user_update ?? '-' }}
                                    </div>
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
                    <div class="card-header pb-0">
                        <h6 class="mb-0">Data Terkait</h6>
                        <p class="text-sm mb-0 text-muted">Informasi data yang terkait dengan periode ini</p>
                    </div>
                    <div class="card-body">
                        @php
                            
                            $piutangCount = \App\Models\TrsPinjaman::where(
                                \App\Models\TrsPinjaman::FIELD_PERIODE,
                                $list->periode_pencairan,
                            )->count();
                        @endphp

                        <div class="row">
                            <div class="col-md-4">
                                <div class="border-start border-4 border-primary ps-3">
                                    <h6 class="text-dark mb-1">Piutang Terkait</h6>
                                    <span class="badge bg-{{ $piutangCount > 0 ? 'success' : 'secondary' }}">
                                        {{ $piutangCount }} Data
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-8">
                                @if ($piutangCount > 0)
                                    <div class="alert alert-warning mb-0">
                                        <strong>Perhatian:</strong> Periode ini memiliki {{ $piutangCount }} data piutang
                                        terkait.
                                        Hati-hati saat mengubah status periode karena dapat mempengaruhi data piutang yang
                                        sudah ada.
                                    </div>
                                @else
                                    <div class="alert alert-info mb-0">
                                        <strong>Informasi:</strong> Tidak ada data piutang yang terkait dengan periode ini.
                                        Periode ini aman untuk diubah atau dihapus.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @if ($jsmenu == '1')
        @if (view()->exists("js.{$dmenu}"))
            @push('addjs')
                @include('js.' . $dmenu);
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
@endsection

@push('css')
    <style>
        
        .main-content {
            margin-bottom: 80px !important;
        }

        
        body {
            padding-bottom: 60px !important;
        }

        
        .card {
            box-shadow: 0 0 1rem 0 rgba(136, 152, 170, 0.15) !important;
        }

        .alert {
            border: none;
            border-radius: 10px;
        }
    </style>
@endpush

@push('js')
    <script>
        
    </script>
@endpush
