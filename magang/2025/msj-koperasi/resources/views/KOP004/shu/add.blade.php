@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => $title_menu])

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                @include('components.alert')

                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex align-items-center">
                            <p class="mb-0">Tambah {{ $title_menu }}</p>
                            <a href="{{ URL::to($url_menu) }}" class="btn btn-secondary btn-sm ms-auto">
                                <i class="fas fa-arrow-left me-1"></i>Kembali
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ URL::to($url_menu) }}">
                            @csrf

                            <div class="row">
                                <div class="col-md-6">
                                    @foreach ($table_header as $header)
                                        @php
                                            $primary = false;
                                            foreach ($table_primary as $p) {
                                                if ($p->field == $header->field) {
                                                    $primary = true;
                                                    break;
                                                }
                                            }
                                        @endphp
                                        @if (
                                            $header->type != 'hidden' &&
                                                $header->field != 'hasil_persen_simpanan' &&
                                                $header->field != 'hasil_persen_bunga' &&
                                                $header->field != 'total_shu' &&
                                                $header->field != 'id' &&
                                                $header->field != 'isactive')
                                            <div class="form-group">
                                                <label class="form-control-label">
                                                    {{ $header->alias }}
                                                    @if (str_contains($header->validate ?? '', 'required'))
                                                        <span class="text-danger">*</span>
                                                    @endif
                                                </label>

                                                @if ($header->type == 'string' && $header->field == 'periode')
                                                    <input type="number"
                                                        class="form-control @error($header->field) is-invalid @enderror"
                                                        name="{{ $header->field }}" min="2020" max="{{ date('Y') + 5 }}"
                                                        value="{{ old($header->field, date('Y')) }}" required>
                                                    @error($header->field)
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <small class="text-muted">Format YYYY (contoh: 2025)</small>
                                                @elseif ($header->type == 'enum' && $header->field == 'nik')
                                                    <select
                                                        class="form-control select2 @error($header->field) is-invalid @enderror"
                                                        name="{{ $header->field }}" required>
                                                        <option value="">Pilih Anggota</option>
                                                        @if ($header->query != '')
                                                            @php
                                                                $data_query = DB::select($header->query);
                                                            @endphp
                                                            @foreach ($data_query as $q)
                                                                <?php $sAsArray = array_values((array) $q); ?>
                                                                <option value="{{ $sAsArray[0] }}"
                                                                    {{ old($header->field) == $sAsArray[0] ? 'selected' : '' }}>
                                                                    {{ $sAsArray[1] }}
                                                                </option>
                                                            @endforeach
                                                        @endif
                                                    </select>
                                                    @error($header->field)
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <small class="text-muted">Pilih anggota yang akan dihitung
                                                        SHU-nya</small>
                                                @elseif ($header->type == 'currency')
                                                    <input type="number" step="0.01" min="0"
                                                        class="form-control @error($header->field) is-invalid @enderror"
                                                        name="{{ $header->field }}"
                                                        value="{{ old($header->field, $header->default ?? 0) }}" required>
                                                    @error($header->field)
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <small class="text-muted">{{ $header->note ?? '' }}</small>
                                                @endif
                                            </div>
                                        @endif
                                    @endforeach
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-control-label">Persentase Simpanan (%) <span
                                                class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" max="100"
                                            class="form-control @error('hasil_persen_simpanan') is-invalid @enderror"
                                            name="hasil_persen_simpanan"
                                            value="{{ old('hasil_persen_simpanan', $persen_simpanan ?? 40) }}" required>
                                        @error('hasil_persen_simpanan')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted">Persentase SHU dari simpanan (default:
                                            {{ $persen_simpanan ?? 40 }}%)</small>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-control-label">Persentase Bunga (%) <span
                                                class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" max="100"
                                            class="form-control @error('hasil_persen_bunga') is-invalid @enderror"
                                            name="hasil_persen_bunga"
                                            value="{{ old('hasil_persen_bunga', $persen_bunga ?? 35) }}" required>
                                        @error('hasil_persen_bunga')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted">Persentase SHU dari bunga (default:
                                            {{ $persen_bunga ?? 35 }}%)</small>
                                    </div>

                                    <div class="card bg-light">
                                        <div class="card-header bg-transparent">
                                            <h6 class="mb-0"><i class="fas fa-calculator me-1"></i> Preview Perhitungan
                                                SHU</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="form-group mb-2">
                                                        <label class="text-xs mb-1">Hasil Simpanan:</label>
                                                        <div class="border rounded p-2 bg-white"
                                                            id="hasil_simpanan_preview">
                                                            Rp 0
                                                        </div>
                                                    </div>
                                                    <div class="form-group mb-2">
                                                        <label class="text-xs mb-1">Hasil Bunga:</label>
                                                        <div class="border rounded p-2 bg-white" id="hasil_bunga_preview">
                                                            Rp 0
                                                        </div>
                                                    </div>
                                                    <div class="form-group mb-0">
                                                        <label class="text-xs mb-1 text-success font-weight-bold">Total
                                                            SHU:</label>
                                                        <div class="border rounded p-2 bg-success text-white font-weight-bold"
                                                            id="total_shu_preview">
                                                            Rp 0
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="horizontal dark">

                            <div class="d-flex justify-content-end">
                                <a href="{{ URL::to($url_menu) }}" class="btn btn-secondary me-2">
                                    <i class="fas fa-times me-1"></i>Batal
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-1"></i>Simpan SHU
                                </button>
                            </div>
                        </form>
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

@push('js')
    <script>
        $(document).ready(function() {

            $('.select2').select2({
                placeholder: "Ketik untuk mencari...",
                allowClear: true
            });


            function calculatePreview() {
                const simpananTotal = parseFloat($('input[name="simpanan_total"]').val()) || 0;
                const bungaTotal = parseFloat($('input[name="bunga_total"]').val()) || 0;
                const persenSimpanan = parseFloat($('input[name="hasil_persen_simpanan"]').val()) || 0;
                const persenBunga = parseFloat($('input[name="hasil_persen_bunga"]').val()) || 0;

                const hasilSimpanan = simpananTotal * (persenSimpanan / 100);
                const hasilBunga = bungaTotal * (persenBunga / 100);
                const totalShu = hasilSimpanan + hasilBunga;


                $('#hasil_simpanan_preview').text(formatCurrency(hasilSimpanan));
                $('#hasil_bunga_preview').text(formatCurrency(hasilBunga));
                $('#total_shu_preview').text(formatCurrency(totalShu));
            }


            function formatCurrency(amount) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(amount));
            }


            $('input[name="simpanan_total"], input[name="bunga_total"], input[name="hasil_persen_simpanan"], input[name="hasil_persen_bunga"]')
                .on('input change', calculatePreview);


            calculatePreview();


            $('form').on('submit', function(e) {
                let isValid = true;
                const requiredFields = ['periode', 'nik', 'simpanan_total', 'bunga_total',
                    'hasil_persen_simpanan', 'hasil_persen_bunga'
                ];

                requiredFields.forEach(function(field) {
                    const value = $(`[name="${field}"]`).val();
                    if (!value || value.trim() === '') {
                        isValid = false;
                        $(`[name="${field}"]`).addClass('is-invalid');
                    } else {
                        $(`[name="${field}"]`).removeClass('is-invalid');
                    }
                });

                if (!isValid) {
                    e.preventDefault();

                    return validateShuForm(e);
                }
            });
        });
    </script>
@endpush

@push('css')
    <link href="https:
    <script src=" https: @endpush
