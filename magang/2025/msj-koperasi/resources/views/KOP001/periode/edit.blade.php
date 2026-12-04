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
                        @if ($authorize->edit == '1')
                            <button class="btn btn-primary mb-0"
                                onclick="event.preventDefault(); document.getElementById('{{ $dmenu }}-form').submit();">
                                <i class="fas fa-save me-1"></i>
                                <span class="font-weight-bold">Simpan Perubahan</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4" style="padding-bottom: 100px !important;">
        <div class="row">
            <div class="col-md-12">
                <form id="{{ $dmenu }}-form" method="POST" action="{{ url($url_menu . '/' . encrypt($list->id)) }}">
                    @csrf
                    @method('PUT')

                    @include('components.alert')

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="card h-100">
                                <div class="card-header pb-0">
                                    <h6 class="mb-0">Informasi Periode</h6>
                                    <p class="text-sm mb-0 text-muted">Edit data periode pencairan</p>
                                </div>
                                <div class="card-body">
                                    @foreach ($table_header_l as $header)
                                        <div class="mb-3">
                                            <label for="{{ $header->field }}" class="form-label">
                                                {{ $header->alias }}
                                                @if (strpos($header->validate, 'required') !== false && $header->field != 'id')
                                                    <span class="text-danger">*</span>
                                                @endif
                                            </label>

                                            @if ($header->field == 'id')
                                                <input type="text" class="form-control" id="{{ $header->field }}"
                                                    value="{{ $list->{$header->field} }}" readonly>
                                                <small class="form-text text-muted">ID periode tidak dapat
                                                    diubah</small>
                                            @elseif ($header->type == 'string' || $header->type == 'char')
                                                <input type="text"
                                                    class="form-control @error($header->field) is-invalid @enderror"
                                                    id="{{ $header->field }}" name="{{ $header->field }}"
                                                    value="{{ old($header->field, $list->{$header->field}) }}"
                                                    @if (strpos($header->validate, 'required') !== false) required @endif
                                                    @if ($header->length) maxlength="{{ $header->length }}" @endif>
                                            @elseif ($header->type == 'number')
                                                <input type="number"
                                                    class="form-control @error($header->field) is-invalid @enderror"
                                                    id="{{ $header->field }}" name="{{ $header->field }}"
                                                    value="{{ old($header->field, $list->{$header->field}) }}"
                                                    @if (strpos($header->validate, 'required') !== false) required @endif
                                                    @if ($header->field == 'periode_pencairan') min="1" max="12" @endif>
                                            @elseif ($header->type == 'date')
                                                <input type="date"
                                                    class="form-control @error($header->field) is-invalid @enderror"
                                                    id="{{ $header->field }}" name="{{ $header->field }}"
                                                    value="{{ old($header->field, $list->{$header->field}) }}"
                                                    @if (strpos($header->validate, 'required') !== false) required @endif>
                                            @elseif ($header->type == 'enum')
                                                <select class="form-control @error($header->field) is-invalid @enderror"
                                                    id="{{ $header->field }}" name="{{ $header->field }}"
                                                    @if (strpos($header->validate, 'required') !== false) required @endif>
                                                    <option value="">Pilih {{ $header->alias }}
                                                    </option>
                                                    @if ($header->query)
                                                        @php
                                                            $options = DB::select($header->query);
                                                        @endphp
                                                        @foreach ($options as $option)
                                                            @php
                                                                $optionArray = array_values((array) $option);
                                                                $value = $optionArray[0];
                                                                $label = $optionArray[1] ?? $value;
                                                            @endphp
                                                            <option value="{{ $value }}"
                                                                {{ old($header->field, $list->{$header->field}) == $value ? 'selected' : '' }}>
                                                                {{ $label }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            @elseif ($header->type == 'text')
                                                <textarea class="form-control @error($header->field) is-invalid @enderror" id="{{ $header->field }}"
                                                    name="{{ $header->field }}" rows="3" @if (strpos($header->validate, 'required') !== false) required @endif
                                                    @if ($header->length) maxlength="{{ $header->length }}" @endif>{{ old($header->field, $list->{$header->field}) }}</textarea>
                                            @elseif ($header->type == 'hidden')
                                                <input type="hidden" name="{{ $header->field }}"
                                                    value="{{ $list->{$header->field} }}">
                                            @endif

                                            @error($header->field)
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror

                                            @if ($header->field == 'periode_pencairan')
                                                <small class="form-text text-muted">
                                                    Bulan periode (1-12)
                                                </small>
                                            @endif
                                        </div>
                                    @endforeach

                                    <div class="mb-3">
                                        <label class="form-label">Preview Periode</label>
                                        <div class="form-control-plaintext">
                                            <span id="preview-periode" class="badge bg-info text-white">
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
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="card h-100">
                                <div class="card-header pb-0">
                                    <h6 class="mb-0">Informasi Status</h6>
                                    <p class="text-sm mb-0 text-muted">Status dan informasi sistem</p>
                                </div>
                                <div class="card-body">
                                    @foreach ($table_header_r as $header)
                                        @if ($header->field != 'isactive')
                                            <div class="mb-3">
                                                <label for="{{ $header->field }}" class="form-label">
                                                    {{ $header->alias }}
                                                    @if (strpos($header->validate, 'required') !== false)
                                                        <span class="text-danger">*</span>
                                                    @endif
                                                </label>

                                                @if ($header->type == 'string' || $header->type == 'char')
                                                    <input type="text"
                                                        class="form-control @error($header->field) is-invalid @enderror"
                                                        id="{{ $header->field }}" name="{{ $header->field }}"
                                                        value="{{ old($header->field, $list->{$header->field}) }}"
                                                        @if (strpos($header->validate, 'required') !== false) required @endif
                                                        @if ($header->length) maxlength="{{ $header->length }}" @endif>
                                                @elseif ($header->type == 'number')
                                                    <input type="number"
                                                        class="form-control @error($header->field) is-invalid @enderror"
                                                        id="{{ $header->field }}" name="{{ $header->field }}"
                                                        value="{{ old($header->field, $list->{$header->field}) }}"
                                                        @if (strpos($header->validate, 'required') !== false) required @endif>
                                                @elseif ($header->type == 'date')
                                                    <input type="date"
                                                        class="form-control @error($header->field) is-invalid @enderror"
                                                        id="{{ $header->field }}" name="{{ $header->field }}"
                                                        value="{{ old($header->field, $list->{$header->field}) }}"
                                                        @if (strpos($header->validate, 'required') !== false) required @endif>
                                                @elseif ($header->type == 'enum')
                                                    <select class="form-control @error($header->field) is-invalid @enderror"
                                                        id="{{ $header->field }}" name="{{ $header->field }}"
                                                        @if (strpos($header->validate, 'required') !== false) required @endif>
                                                        <option value="">Pilih {{ $header->alias }}
                                                        </option>
                                                        @if ($header->query)
                                                            @php
                                                                $options = DB::select($header->query);
                                                            @endphp
                                                            @foreach ($options as $option)
                                                                @php
                                                                    $optionArray = array_values((array) $option);
                                                                    $value = $optionArray[0];
                                                                    $label = $optionArray[1] ?? $value;
                                                                @endphp
                                                                <option value="{{ $value }}"
                                                                    {{ old($header->field, $list->{$header->field}) == $value ? 'selected' : '' }}>
                                                                    {{ $label }}
                                                                </option>
                                                            @endforeach
                                                        @endif
                                                    </select>
                                                @elseif ($header->type == 'text')
                                                    <textarea class="form-control @error($header->field) is-invalid @enderror" id="{{ $header->field }}"
                                                        name="{{ $header->field }}" rows="3" @if (strpos($header->validate, 'required') !== false) required @endif
                                                        @if ($header->length) maxlength="{{ $header->length }}" @endif>{{ old($header->field, $list->{$header->field}) }}</textarea>
                                                @elseif ($header->type == 'hidden')
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ $list->{$header->field} }}">
                                                @endif

                                                @error($header->field)
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endif
                                    @endforeach

                                    <div class="mb-3">
                                        <label class="form-label">Status Saat Ini</label>
                                        <div class="form-control-plaintext">
                                            @if ($list->isactive == '1')
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check-circle me-1"></i>Aktif
                                                </span>
                                            @else
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-times-circle me-1"></i>Non-Aktif
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Dibuat</label>
                                        <div class="form-control-plaintext">
                                            {{ $list->created_at->format('d/m/Y H:i:s') }}
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Terakhir Diupdate</label>
                                        <div class="form-control-plaintext">
                                            {{ $list->updated_at->format('d/m/Y H:i:s') }}
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">User Create</label>
                                        <div class="form-control-plaintext">
                                            {{ $list->user_create ?? '-' }}
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">User Update</label>
                                        <div class="form-control-plaintext">
                                            {{ $list->user_update ?? '-' }}
                                        </div>
                                    </div>

                                    @php
                                        $piutangCount = \App\Models\TrsPinjaman::where(
                                            \App\Models\TrsPinjaman::FIELD_PERIODE,
                                            $list->periode_pencairan,
                                        )->count();
                                    @endphp

                                    @if ($piutangCount > 0)
                                        <div class="alert alert-warning">
                                            <h6 class="alert-heading">
                                                <i class="fas fa-exclamation-triangle me-2"></i>Peringatan
                                            </h6>
                                            <p class="mb-2">
                                                Periode ini memiliki <strong>{{ $piutangCount }} data
                                                    piutang</strong> terkait.
                                            </p>
                                            <p class="mb-0 text-sm">
                                                Perubahan pada periode ini dapat mempengaruhi data piutang
                                                yang sudah ada.
                                                Pastikan perubahan yang dilakukan sudah benar.
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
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
    </style>
@endpush
