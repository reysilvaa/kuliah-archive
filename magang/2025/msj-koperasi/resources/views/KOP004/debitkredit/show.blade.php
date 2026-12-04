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
                            <a href="{{ url($url_menu . '/edit/' . encrypt($table_detail->{$table_primary[0]->field})) }}"
                                class="btn btn-warning mb-0">
                                <i class="fas fa-edit me-1"></i>
                                <span class="font-weight-bold">Edit Transaksi</span>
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
                                <h6 class="mb-0">Data Transaksi</h6>
                                <p class="text-sm mb-0 text-muted">Informasi dasar transaksi</p>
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

                                            @elseif ($header->type == 'date')
                                                <input class="form-control" type="date"
                                                    value="{{ $fieldValue ? (is_string($fieldValue) ? date('Y-m-d', strtotime($fieldValue)) : $fieldValue->format('Y-m-d')) : '' }}"
                                                    readonly>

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
                                                    value="{{ $format->CurrencyFormat($fieldValue) }}" readonly
                                                    style="font-weight: bold; color: #1697e6;">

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
                                <h6 class="mb-0">Detail Transaksi</h6>
                                <p class="text-sm mb-0 text-muted">Keterangan dan bukti transaksi</p>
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

                                            @elseif ($header->type == 'image' || $header->type == 'file')
                                                @php
                                                    $filePath = $table_detail->{$header->field};
                                                    $isPdf = $filePath && str_ends_with(strtolower($filePath), '.pdf');
                                                @endphp
                                                
                                                @if ($isPdf)
                                                    
                                                    <div class="border rounded p-3" style="background-color: #f8f9fa; cursor: pointer;" 
                                                         onclick="window.open('{{ asset('storage/' . $filePath) }}', '_blank')"
                                                         onmouseover="this.style.backgroundColor='#e9ecef'" 
                                                         onmouseout="this.style.backgroundColor='#f8f9fa'">
                                                        <div class="d-flex align-items-center">
                                                            <div class="me-3">
                                                                <img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAiIGhlaWdodD0iODAiIHZpZXdCb3g9IjAgMCA4MCA4MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjgwIiBoZWlnaHQ9IjgwIiByeD0iOCIgZmlsbD0iI0RDMjYyNiIvPgo8dGV4dCB4PSI0MCIgeT0iNDgiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxOCIgZm9udC13ZWlnaHQ9ImJvbGQiIGZpbGw9IndoaXRlIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj5QREY8L3RleHQ+Cjwvc3ZnPgo="
                                                                     alt="PDF" class="shadow-sm" style="width: 80px; height: 80px;">
                                                            </div>
                                                            <div class="flex-grow-1">
                                                                <h6 class="mb-1 text-primary">
                                                                    <i class="fas fa-file-pdf me-2"></i>Bukti Dokumen PDF
                                                                </h6>
                                                                <p class="mb-0 text-sm text-muted">
                                                                    Klik untuk membuka PDF di tab baru
                                                                </p>
                                                            </div>
                                                            <div class="ms-2">
                                                                <i class="fas fa-external-link-alt fa-2x text-primary"></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="position-relative d-inline-block">
                                                        <div class="position-relative">
                                                            <span class="h-12 w-12 rounded overflow-hidden d-inline-block">
                                                                <img src="{{ $filePath && $filePath !== 'noimage.png' ? asset('storage/' . $filePath) : asset('storage/noimage.png') }}"
                                                                    alt="image" class="w-30 border-radius-lg shadow-sm"
                                                                    data-bs-toggle="modal" data-bs-target="#imageModal"
                                                                    style="cursor: pointer;"
                                                                    onclick="window.open('{{ $filePath && $filePath !== 'noimage.png' ? asset('storage/' . $filePath) : asset('storage/noimage.png') }}', '_blank')">
                                                            </span>
                                                        </div>
                                                    </div>
                                                @endif
                                                
                                                @if ($table_detail->{$header->field} && $table_detail->{$header->field} !== 'noimage.png')
                                                    @if (!$isPdf)
                                                        <p class='text-success text-xs pt-3 mb-0'>
                                                            <i class="fas fa-check-circle me-1"></i>File tersedia - Klik gambar untuk memperbesar
                                                        </p>
                                                    @endif
                                                @else
                                                    <p class='text-secondary text-xs pt-3 mb-0'>
                                                        <i class="fas fa-info-circle me-1"></i>Tidak ada file bukti dokumen
                                                    </p>
                                                @endif
                                            @endif
                                        </div>
                                    @endif
                                @endforeach

                                <div class="form-group">
                                    <label class="form-control-label">Dibuat Tanggal</label>
                                    <input class="form-control" type="text"
                                        value="{{ $table_detail->created_at ? $table_detail->created_at->format('d/m/Y H:i:s') : '-' }}"
                                        readonly>
                                </div>

                                <div class="form-group">
                                    <label class="form-control-label">Dibuat Oleh</label>
                                    <input class="form-control" type="text"
                                        value="{{ $table_detail->user_create ?? '-' }}" readonly>
                                </div>

                                <div class="form-group">
                                    <label class="form-control-label">Diupdate Oleh</label>
                                    <input class="form-control" type="text"
                                        value="{{ $table_detail->user_update ?? '-' }}" readonly>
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
