@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => ''])

    <div class="card shadow-lg mx-4">
        <div class="card-body p-3">
            <div class="row gx-4">
                <div class="col-lg">
                    <div class="nav-wrapper">
                        <a href="{{ url($url_menu) }}" class="btn btn-secondary mb-0">
                            <i class="fas fa-arrow-left me-1"></i>
                            <span class="font-weight-bold">Kembali</span>
                        </a>
                        @if ($authorize->edit == '1')
                            @php
                                $compositeKey = $table_detail->periode . '|' . $table_detail->nik;
                            @endphp
                            <a href="{{ url($url_menu . '/edit/' . encrypt($compositeKey)) }}" class="btn btn-warning mb-0">
                                <i class="fas fa-edit me-1"></i>
                                <span class="font-weight-bold">Edit SHU</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-md-12">
                @include('components.alert')

                <div class="row">
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header pb-0">
                                <h6 class="mb-0">Data SHU</h6>
                                <p class="text-sm mb-0 text-muted">Informasi dasar SHU</p>
                            </div>
                            <div class="card-body">
                                @foreach ($table_header_l as $header)
                                    @php
                                        $primary = false;
                                        foreach ($table_primary as $p) {
                                            if ($p->field == $header->field) {
                                                $primary = true;
                                                break;
                                            }
                                        }
                                        $fieldValue = $table_detail->{$header->field} ?? $header->default;
                                    @endphp
                                    @if ($header->type != 'hidden')
                                        <div class="form-group">
                                            <label class="form-control-label">{{ $header->alias }}</label>

                                            @if ($primary)
                                                <input class="form-control" type="text" value="{{ $fieldValue }}"
                                                    readonly style="background-color: #f8f9fa; font-weight: bold;">
                                            @elseif ($header->type == 'date' || $header->type == 'datetime')
                                                <input class="form-control" type="text"
                                                    value="{{ $format->DateFormat($fieldValue) }}" readonly>
                                            @elseif ($header->type == 'enum')
                                                @php
                                                    $displayText = $fieldValue;
                                                    if ($header->query != '') {
                                                        $data_query = DB::select($header->query);
                                                        foreach ($data_query as $q) {
                                                            $sAsArray = array_values((array) $q);
                                                            if ($sAsArray[0] == $fieldValue) {
                                                                $displayText = $sAsArray[1];
                                                                break;
                                                            }
                                                        }
                                                    }
                                                @endphp
                                                <input class="form-control" type="text" value="{{ $displayText }}"
                                                    readonly>
                                            @elseif ($header->type == 'currency')
                                                <input class="form-control" type="text"
                                                    value="{{ $format->CurrencyFormat($fieldValue, $header->decimals ?? 0, $header->sub ?: 'Rp.') }}"
                                                    readonly style="font-weight: bold; color: #1697e6;">
                                            @elseif ($header->type == 'number')
                                                <input class="form-control" type="text" value="{{ $fieldValue }}"
                                                    readonly>
                                            @else
                                                <input class="form-control" type="text" value="{{ $fieldValue }}"
                                                    readonly>
                                            @endif
                                        </div>
                                    @endif
                                @endforeach

                                {{-- Informasi tambahan yang tidak dari sys_table --}}
                                <div class="form-group">
                                    <label class="form-control-label">Nama Anggota</label>
                                    <input class="form-control" type="text"
                                        value="{{ $table_detail->nama_anggota ?? '-' }}" readonly>
                                </div>

                                @if ($table_detail->telp)
                                    <div class="form-group">
                                        <label class="form-control-label">Telepon</label>
                                        <input class="form-control" type="text" value="{{ $table_detail->telp }}"
                                            readonly>
                                    </div>
                                @endif

                                <div class="form-group">
                                    <label class="form-control-label">Status</label>
                                    <input class="form-control" type="text"
                                        value="{{ $table_detail->isactive == '1' ? 'Aktif' : 'Non-Aktif' }}" readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header pb-0">
                                <h6 class="mb-0">Detail SHU</h6>
                                <p class="text-sm mb-0 text-muted">Rincian perhitungan SHU</p>
                            </div>
                            <div class="card-body">
                                @foreach ($table_header_r as $header)
                                    @php
                                        $fieldValue = $table_detail->{$header->field} ?? $header->default;
                                    @endphp
                                    @if ($header->type != 'hidden')
                                        <div class="form-group">
                                            <label class="form-control-label">{{ $header->alias }}</label>

                                            @if ($header->type == 'text')
                                                <textarea class="form-control" rows="4" readonly>{{ $fieldValue }}</textarea>
                                            @elseif ($header->type == 'currency')
                                                <input class="form-control" type="text"
                                                    value="{{ $format->CurrencyFormat($fieldValue, $header->decimals ?? 0, $header->sub ?: 'Rp.') }}"
                                                    readonly
                                                    style="font-weight: bold; 
                                                    @if ($header->field == 'total_shu') color: #198754; 
                                                    @elseif ($header->field == 'hasil_persen_simpanan') color: #0d6efd; 
                                                    @elseif ($header->field == 'hasil_persen_bunga') color: #fd7e14; 
                                                    @else color: #1697e6; @endif">
                                            @elseif ($header->type == 'date' || $header->type == 'datetime')
                                                <input class="form-control" type="text"
                                                    value="{{ $format->DateFormat($fieldValue) }}" readonly>
                                            @elseif ($header->type == 'enum')
                                                @php
                                                    $displayText = $fieldValue;
                                                    if ($header->query != '') {
                                                        $data_query = DB::select($header->query);
                                                        foreach ($data_query as $q) {
                                                            $sAsArray = array_values((array) $q);
                                                            if ($sAsArray[0] == $fieldValue) {
                                                                $displayText = $sAsArray[1];
                                                                break;
                                                            }
                                                        }
                                                    }
                                                @endphp
                                                <input class="form-control" type="text" value="{{ $displayText }}"
                                                    readonly>
                                            @else
                                                <input class="form-control" type="text" value="{{ $fieldValue }}"
                                                    readonly>
                                            @endif
                                        </div>
                                    @endif
                                @endforeach

                                <div class="form-group">
                                    <label class="form-control-label">Dibuat Tanggal</label>
                                    <input class="form-control" type="text"
                                        value="{{ $table_detail->created_at ? $format->DateFormat($table_detail->created_at) : '-' }}"
                                        readonly>
                                </div>

                                <div class="form-group">
                                    <label class="form-control-label">Dibuat Oleh</label>
                                    <input class="form-control" type="text"
                                        value="{{ $table_detail->user_create ?? '-' }}" readonly>
                                </div>

                                @if ($table_detail->user_update)
                                    <div class="form-group">
                                        <label class="form-control-label">Diupdate Oleh</label>
                                        <input class="form-control" type="text" value="{{ $table_detail->user_update }}"
                                            readonly>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header pb-0">
                                <h6 class="mb-0">Perhitungan Simpanan</h6>
                                <p class="text-sm mb-0 text-muted">Rincian perhitungan dari simpanan</p>
                            </div>
                            <div class="card-body">
                                @php
                                    $persenSimpanan =
                                        $table_detail->simpanan_total > 0
                                            ? ($table_detail->hasil_persen_simpanan / $table_detail->simpanan_total) *
                                                100
                                            : 0;
                                @endphp
                                <div class="form-group">
                                    <label class="form-control-label">Simpanan Total</label>
                                    <input class="form-control" type="text"
                                        value="{{ $format->CurrencyFormat($table_detail->simpanan_total) }}" readonly
                                        style="font-weight: bold; color: #1697e6;">
                                </div>
                                <div class="form-group">
                                    <label class="form-control-label">Persentase</label>
                                    <input class="form-control" type="text"
                                        value="{{ number_format($persenSimpanan, 2) }}%" readonly>
                                </div>
                                <div class="form-group">
                                    <label class="form-control-label">Hasil Simpanan</label>
                                    <input class="form-control" type="text"
                                        value="{{ $format->CurrencyFormat($table_detail->hasil_persen_simpanan) }}"
                                        readonly style="font-weight: bold; color: #0d6efd;">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header pb-0">
                                <h6 class="mb-0">Perhitungan Bunga</h6>
                                <p class="text-sm mb-0 text-muted">Rincian perhitungan dari bunga</p>
                            </div>
                            <div class="card-body">
                                @php
                                    $persenBunga =
                                        $table_detail->bunga_total > 0
                                            ? ($table_detail->hasil_persen_bunga / $table_detail->bunga_total) * 100
                                            : 0;
                                @endphp
                                <div class="form-group">
                                    <label class="form-control-label">Bunga Total</label>
                                    <input class="form-control" type="text"
                                        value="{{ $format->CurrencyFormat($table_detail->bunga_total) }}" readonly
                                        style="font-weight: bold; color: #1697e6;">
                                </div>
                                <div class="form-group">
                                    <label class="form-control-label">Persentase</label>
                                    <input class="form-control" type="text"
                                        value="{{ number_format($persenBunga, 2) }}%" readonly>
                                </div>
                                <div class="form-group">
                                    <label class="form-control-label">Hasil Bunga</label>
                                    <input class="form-control" type="text"
                                        value="{{ $format->CurrencyFormat($table_detail->hasil_persen_bunga) }}" readonly
                                        style="font-weight: bold; color: #fd7e14;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header pb-0">
                                <h6 class="mb-0">Total SHU</h6>
                                <p class="text-sm mb-0 text-muted">Hasil Simpanan + Hasil Bunga</p>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label class="form-control-label">Total SHU</label>
                                    <input class="form-control" type="text"
                                        value="{{ $format->CurrencyFormat($table_detail->total_shu) }}" readonly
                                        style="font-weight: bold; color: #198754; font-size: 1.25rem;">
                                </div>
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
                Swal.error('JS Not Found!!', 'Please Create File JS for {{ $dmenu }}');
            </script>
        @endpush
    @endif
@endif
