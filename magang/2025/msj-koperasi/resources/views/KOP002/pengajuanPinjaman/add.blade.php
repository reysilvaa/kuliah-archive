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
                        @if ($authorize->add == '1')
                            @if (!$isAdmin)
                                <button type="button" class="btn btn-primary mb-0"
                                    onclick="showToSBeforeSubmit('{{ $dmenu }}-form', {{ $nominalPerPaket }})">
                                    <i class="fas fa-paper-plane me-1"></i>
                                    <span class="font-weight-bold">Ajukan Pinjaman</span>
                                </button>
                            @else
                                <button class="btn btn-primary mb-0"
                                    onclick="event.preventDefault(); document.getElementById('{{ $dmenu }}-form').submit();">
                                    <i class="fas fa-paper-plane me-1"></i>
                                    <span class="font-weight-bold">Ajukan Pinjaman</span>
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-md-12">
                <form role="form" method="POST" action="{{ URL::to($url_menu) }}" id="{{ $dmenu }}-form"
                    enctype="multipart/form-data">
                    @csrf

                    @include('components.alert')

                    @if ($isAdmin)
                        <div class="card border-warning mb-3">
                            <div class="card-body py-2">
                                <div class="row text-center">
                                    <div class="col-6">
                                        <strong>Paket Saat Ini:</strong><br>
                                        <span class="h5 text-warning">{{ $totalPaket }}</span>
                                    </div>
                                    <div class="col-6">
                                        <strong>Paket Setelah Pinjaman:</strong><br>
                                        <span class="h5 text-info" id="paketSetelah">{{ $totalPaket }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="card h-100">
                                <div class="card-header pb-0">
                                    <h6 class="mb-0">Data Pinjaman</h6>
                                    <p class="text-sm mb-0 text-muted">Informasi dasar pinjaman</p>
                                </div>
                                <div class="card-body">
                                    @foreach ($table_header_l as $header)
                                        @php
                                            $primary = false;
                                            $generateid = false;
                                            foreach ($table_primary as $p) {
                                                $primary == false
                                                    ? ($p->field == $header->field
                                                        ? ($primary = true)
                                                        : ($primary = false))
                                                    : '';
                                                $generateid == false
                                                    ? ($p->generateid != ''
                                                        ? ($generateid = true)
                                                        : ($generateid = false))
                                                    : '';
                                            }
                                        @endphp
                                        <div class="form-group">
                                            @if ($header->type != 'hidden' && $header->field != 'status')
                                                <label class="form-control-label"
                                                    {{ $primary ? ($generateid ? ' style=display:none;' : '') : '' }}>
                                                    {{ $header->alias }}
                                                    @if (str_contains($header->validate, 'required'))
                                                        <span class="text-danger">*</span>
                                                    @endif
                                                </label>
                                            @endif


                                            @if ($primary && $generateid)
                                                <input class="form-control" type="text" value="Auto Generate" readonly
                                                    style="background-color: #f8f9fa; font-style: italic;">
                                                <input type="hidden" name="{{ $header->field }}" key="true">
                                            @elseif ($header->type == 'char' || $header->type == 'string')
                                                <input class="form-control {{ $header->class }}" type="text"
                                                    value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                    name="{{ $header->field }}" maxlength="{{ $header->length }}"
                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                            @elseif ($header->type == 'search')
                                                @if ($header->field == 'nik' && !$isAdmin && isset($currentAnggota))
                                                    <input type="text" class="form-control"
                                                        value="{{ $currentAnggota->nik }}"
                                                        readonly style="background-color: #f8f9fa;">
                                                    <input type="hidden" name="nik"
                                                        value="{{ $currentAnggota->nik }}">
                                                    <small class="text-muted">Data anggota otomatis dari akun Anda</small>
                                                @else
                                                    <div class="flex flex-col mb-2 input-group">
                                                        <input type="text" name="{{ $header->field }}"
                                                            class="form-control {{ $header->class }}"
                                                            id="input_{{ $header->field }}"
                                                            value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}
                                                            readonly>
                                                        <span class="input-group-text bg-primary text-light"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#searchModal{{ $header->field }}"
                                                            style="border-color:#d2d6da;border-left:3px solid #d2d6da;cursor: pointer;">
                                                            <i class="fas fa-search"></i>
                                                        </span>
                                                    </div>
                                                @endif

                                                @if ($isAdmin || $header->field != 'nik')
                                                    <div class="modal fade" id="searchModal{{ $header->field }}"
                                                        tabindex="-1" role="dialog" aria-labelledby="searchModalLabel"
                                                        aria-hidden="true">
                                                        <div class="modal-dialog modal-dialog-centered modal-lg"
                                                            role="document">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title" id="searchModalLabel">
                                                                        List Data {{ $header->alias }}
                                                                    </h5>
                                                                    <button type="button" class="btn-close"
                                                                        data-bs-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span>
                                                                    </button>
                                                                </div>
                                                                @if ($header->query != '')
                                                                    @php
                                                                        $table_result = DB::select($header->query);
                                                                    @endphp
                                                                @endif
                                                                <div class="modal-body">
                                                                    <table class="table display"
                                                                        id="list_{{ $dmenu }}_{{ $header->field }}">
                                                                        @if ($table_result)
                                                                            <thead class="thead-light"
                                                                                style="background-color: #00b7bd4f;">
                                                                                <tr>
                                                                                    <th width="20px">Action</th>
                                                                                    @foreach ($table_result as $result)
                                                                                        @php
                                                                                            $sAsArray = array_keys(
                                                                                                (array) $result,
                                                                                            );
                                                                                        @endphp
                                                                                    @endforeach
                                                                                    @foreach ($sAsArray as $modal_h)
                                                                                        <th>{{ $modal_h }}</th>
                                                                                    @endforeach
                                                                                </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                                @foreach ($table_result as $modal_d)
                                                                                    <tr>
                                                                                        @foreach ($table_result as $result)
                                                                                            @php
                                                                                                $field = array_keys(
                                                                                                    (array) $result,
                                                                                                );
                                                                                            @endphp
                                                                                        @endforeach
                                                                                        <td width="20px">
                                                                                            <span
                                                                                                class="btn badge bg-primary badge-lg"
                                                                                                onclick="select_modal_{{ $header->field }}('{{ $modal_d->{$field[0]} }}')">
                                                                                                <i
                                                                                                    class="bi bi-check-circle me-1"></i>
                                                                                                Select
                                                                                            </span>
                                                                                        </td>
                                                                                        @foreach ($field as $header_field)
                                                                                            @php
                                                                                                $string = $header_field;
                                                                                            @endphp
                                                                                            <td
                                                                                                class="text-sm font-weight-normal">
                                                                                                {{ $modal_d->$string }}
                                                                                            </td>
                                                                                        @endforeach
                                                                                    </tr>
                                                                                @endforeach
                                                                            </tbody>
                                                                        @endif
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <script>
                                                        function select_modal_{{ $header->field }}(id) {
                                                            $('input[name="{{ $header->field }}"]').val(id);
                                                            $('#searchModal{{ $header->field }}').modal('hide');

                                                            @if ($header->field == 'nik')
                                                                // Trigger change - global handler di KOP201 akan handle loadAnggotaInfo
                                                                $('input[name="{{ $header->field }}"]').trigger('change');
                                                            @endif
                                                        }

                                                        $(document).ready(function() {
                                                            $('#list_{{ $dmenu }}_{{ $header->field }}').DataTable({
                                                                "pageLength": 10,
                                                                "language": {
                                                                    "search": "Cari:",
                                                                    "lengthMenu": "Tampilkan _MENU_ data per halaman",
                                                                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                                                                    "infoEmpty": "Tidak ada data",
                                                                    "infoFiltered": "(difilter dari _MAX_ total data)",
                                                                    "paginate": {
                                                                        "first": "Pertama",
                                                                        "last": "Terakhir",
                                                                        "next": "Selanjutnya",
                                                                        "previous": "Sebelumnya"
                                                                    },
                                                                    "zeroRecords": "Data tidak ditemukan"
                                                                }
                                                            });
                                                        });
                                                    </script>
                                                @endif
                                            @elseif ($header->type == 'enum')
                                                @if ($header->field == 'status')
                                                    <input type="hidden" name="{{ $header->field }}" value="0">
                                                @elseif ($header->field == 'tenor_pinjaman')
                                                    @if (isset($isAdmin) && $isAdmin)
                                                        {{-- Admin: input bebas (number) --}}
                                                        <input type="number" class="form-control {{ $header->class }}"
                                                            name="{{ $header->field }}" min="1"
                                                            value="{{ old($header->field) ?? '' }}"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}
                                                            placeholder="Masukkan {{ strtolower($header->alias) }}">
                                                    @else
                                                        {{-- Anggota: dropdown pilihan tenor (terbatas) --}}
                                                        <select class="form-control {{ $header->class }}"
                                                            name="{{ $header->field }}"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                            <option value="">-- Pilih {{ $header->alias }} --</option>
                                                            @foreach (\App\Helpers\Koperasi\Constants\EnumValues::get('tenor_options') as $option)
                                                                <option value="{{ $option->value }}"
                                                                    {{ old($header->field) == $option->value ? 'selected' : '' }}>
                                                                    {{ $option->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    @endif
                                                @else
                                                    <select class="form-control {{ $header->class }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                        <option value="">-- Pilih {{ $header->alias }} --</option>
                                                        @if ($header->field == 'nik' && isset($anggota_options))
                                                            @foreach ($anggota_options as $option)
                                                                <option value="{{ $option->value }}"
                                                                    data-alamat="{{ $option->alamat ?? 'Alamat tidak tersedia' }}"
                                                                    data-ttl="{{ $option->ttl ?? 'Tempat, Tanggal Lahir' }}"
                                                                    data-departemen="{{ $option->departemen ?? 'Departemen/Jabatan' }}"
                                                                    {{ old($header->field) == $option->value ? 'selected' : '' }}>
                                                                    {{ $option->name }}
                                                                </option>
                                                            @endforeach
                                                        @elseif ($header->field == 'jenis_pengajuan')
                                                            @foreach (\App\Helpers\Koperasi\Constants\EnumValues::get('jenis_pengajuan_options') as $option)
                                                                <option value="{{ $option->value }}"
                                                                    {{ old($header->field) == $option->name ? 'selected' : '' }}>
                                                                    {{ $option->value }}
                                                                </option>
                                                            @endforeach
                                                        @elseif ($header->query != '' && $header->field != 'jenis_pengajuan')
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
                                                @endif
                                            @elseif ($header->type == 'date')
                                                @if ($header->field == 'tanggal_pengajuan')
                                                    <input class="form-control" type="date"
                                                        value="{{ date('Y-m-d') }}" readonly
                                                        style="background-color: #f8f9fa;">
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ now()->format('Y-m-d H:i:s') }}">
                                                @else
                                                    <input class="form-control {{ $header->class }}" type="date"
                                                        value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                @endif
                                            @elseif ($header->type == 'datetime')
                                                @if ($header->field == 'tanggal_pengajuan')
                                                    <input class="form-control" type="datetime-local"
                                                        value="{{ date('Y-m-d\TH:i') }}" readonly
                                                        style="background-color: #f8f9fa;">
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ now()->format('Y-m-d H:i:s') }}">
                                                @else
                                                    <input class="form-control {{ $header->class }}"
                                                        type="datetime-local"
                                                        value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                @endif
                                            @elseif ($header->type == 'number')
                                                @if ($header->field == 'jumlah_paket_dipilih')
                                                    @if (isset($isAdmin) && $isAdmin)
                                                        <input class="form-control {{ $header->class }}" type="number" placeholder="Masukkan {{ strtolower($header->alias) }}"
                                                            value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                            name="{{ $header->field }}" id="jumlah_paket_dipilih"
                                                            min="1" max="{{ $maxPaket ?? 999 }}"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                        <small class="text-muted">Maks: {{ $totalPaket ?? 0 }} paket
                                                            (Admin)</small>
                                                    @else
                                                        @php
                                                            $maxPaketAnggota = \App\Helpers\Koperasi\Constants\EnumValues::get(
                                                                'max_paket_anggota',
                                                                null,
                                                            );
                                                        @endphp
                                                        <div class="mb-2">
                                                            <div class="row align-items-center g-2 mb-2">
                                                                <div class="col-2 col-sm-1 text-center">
                                                                    <small class="text-muted">1</small>
                                                                </div>
                                                                <div class="col-8 col-sm-10 text-center">
                                                                    <span class="badge bg-primary px-3 py-2"
                                                                        id="paket_value_display">
                                                                        {{ old($header->field) ? old($header->field) : ($header->default ?: 1) }}
                                                                        Paket
                                                                    </span>
                                                                </div>
                                                                <div class="col-2 col-sm-1 text-center">
                                                                    <small
                                                                        class="text-muted">{{ $maxPaketAnggota }}</small>
                                                                </div>
                                                            </div>
                                                            <input type="range" class="form-range w-100"
                                                                id="jumlah_paket_dipilih_slider" min="1"
                                                                max="{{ $maxPaketAnggota }}" step="1"
                                                                value="{{ old($header->field) ? old($header->field) : ($header->default ?: 1) }}">
                                                        </div>
                                                        <input type="hidden" name="{{ $header->field }}"
                                                            id="jumlah_paket_dipilih"
                                                            value="{{ old($header->field) ? old($header->field) : ($header->default ?: 1) }}"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                    @endif
                                                @else
                                                    <input class="form-control {{ $header->class }}" type="number"
                                                        value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                @endif
                                            @elseif ($header->type == 'text')
                                                <textarea class="form-control {{ $header->class }}" name="{{ $header->field }}" maxlength="{{ $header->length }}"
                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>{{ old($header->field) ? old($header->field) : $header->default }}</textarea>
                                            @elseif ($header->type == 'join')
                                                @if ($header->show == '1')
                                                    @php
                                                        $joinValue = '';
                                                        if ($header->field == 'nik' && !$isAdmin && isset($currentAnggota)) {
                                                            $joinValue = $currentAnggota->nama_lengkap;
                                                        }
                                                    @endphp
                                                    <input type="text" class="form-control"
                                                        id="join_{{ $header->field }}"
                                                        value="{{ $joinValue }}"
                                                        readonly style="background-color: #f8f9fa;">
                                                    <small class="text-muted">{{ $header->note ?: 'Data otomatis dari ' . strtolower($header->alias) }}</small>
                                                @endif
                                            @elseif ($header->type == 'hidden')
                                                @if ($header->field == 'status')
                                                    <input type="hidden" name="{{ $header->field }}" value="0">
                                                @else
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ $header->default }}">
                                                @endif
                                            @endif

                                            @error($header->field)
                                                <p class='text-danger text-xs pt-1'> {{ $message }} </p>
                                            @enderror

                                            @if ($header->note != '')
                                                <p class='text-secondary text-xs pt-1 px-1'>
                                                    {{ '*) ' . $header->note }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach



                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="card h-100">
                                <div class="card-header pb-0">
                                    <h6 class="mb-0">Detail Pinjaman</h6>
                                    <p class="text-sm mb-0 text-muted">Rincian pinjaman yang diajukan</p>
                                </div>
                                <div class="card-body">

                                    @if (isset($nominalPerPaket))
                                        <div class="form-group">
                                            <label class="form-control-label">Paket Pinjaman</label>
                                            <input class="form-control" type="text"
                                                value="{{ $format->CurrencyFormat($nominalPerPaket) }}/paket" readonly
                                                style="background-color: #f8f9fa;">
                                        </div>
                                    @endif

                                    @foreach ($table_header_r as $header)
                                        @php
                                            $primary = false;
                                            $generateid = false;
                                            foreach ($table_primary as $p) {
                                                $primary == false
                                                    ? ($p->field == $header->field
                                                        ? ($primary = true)
                                                        : ($primary = false))
                                                    : '';
                                                $generateid == false
                                                    ? ($p->generateid != ''
                                                        ? ($generateid = true)
                                                        : ($generateid = false))
                                                    : '';
                                            }
                                        @endphp
                                        <div class="form-group">
                                            @if ($header->type != 'hidden' && $header->field != 'status')
                                                <label class="form-control-label">
                                                    {{ $header->alias }}
                                                    @if (str_contains($header->validate, 'required'))
                                                        <span class="text-danger">*</span>
                                                    @endif
                                                </label>
                                            @endif

                                            @if ($header->type == 'search')
                                                <div class="flex flex-col mb-2 input-group">
                                                    <input type="text" name="{{ $header->field }}"
                                                        class="form-control {{ $header->class }}"
                                                        value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}
                                                        readonly>
                                                    <span class="input-group-text bg-primary text-light"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#searchModal{{ $header->field }}"
                                                        style="border-color:#d2d6da;border-left:3px solid #d2d6da;cursor: pointer;">
                                                        <i class="fas fa-search"></i>
                                                    </span>
                                                </div>

                                                <div class="modal fade" id="searchModal{{ $header->field }}"
                                                    tabindex="-1" role="dialog" aria-labelledby="searchModalLabel"
                                                    aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered modal-lg"
                                                        role="document">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title" id="searchModalLabel">
                                                                    List Data {{ $header->alias }}
                                                                </h5>
                                                                <button type="button" class="btn-close"
                                                                    data-bs-dismiss="modal" aria-label="Close">
                                                                    <span aria-hidden="true">&times;</span>
                                                                </button>
                                                            </div>
                                                            @if ($header->query != '')
                                                                @php
                                                                    $table_result_r = DB::select($header->query);
                                                                @endphp
                                                            @endif
                                                            <div class="modal-body">
                                                                <table class="table display"
                                                                    id="list_{{ $dmenu }}_{{ $header->field }}_r">
                                                                    @if ($table_result_r)
                                                                        <thead class="thead-light"
                                                                            style="background-color: #00b7bd4f;">
                                                                            <tr>
                                                                                <th width="20px">Action</th>
                                                                                @foreach ($table_result_r as $result)
                                                                                    @php
                                                                                        $sAsArray = array_keys(
                                                                                            (array) $result,
                                                                                        );
                                                                                    @endphp
                                                                                @endforeach
                                                                                @foreach ($sAsArray as $modal_h)
                                                                                    <th>{{ $modal_h }}</th>
                                                                                @endforeach
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                            @foreach ($table_result_r as $modal_d)
                                                                                <tr>
                                                                                    @foreach ($table_result_r as $result)
                                                                                        @php
                                                                                            $field = array_keys(
                                                                                                (array) $result,
                                                                                            );
                                                                                        @endphp
                                                                                    @endforeach
                                                                                    <td width="20px">
                                                                                        <span
                                                                                            class="btn badge bg-primary badge-lg"
                                                                                            onclick="select_modal_{{ $header->field }}('{{ $modal_d->{$field[0]} }}')">
                                                                                            <i
                                                                                                class="bi bi-check-circle me-1"></i>
                                                                                            Select
                                                                                        </span>
                                                                                    </td>
                                                                                    @foreach ($field as $header_field)
                                                                                        @php
                                                                                            $string = $header_field;
                                                                                        @endphp
                                                                                        <td
                                                                                            class="text-sm font-weight-normal">
                                                                                            {{ $modal_d->$string }}
                                                                                        </td>
                                                                                    @endforeach
                                                                                </tr>
                                                                            @endforeach
                                                                        </tbody>
                                                                    @endif
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <script>
                                                    function select_modal_{{ $header->field }}(id) {
                                                        $('input[name="{{ $header->field }}"]').val(id);
                                                        $('#searchModal{{ $header->field }}').modal('hide');
                                                    }

                                                    $(document).ready(function() {
                                                        $('#list_{{ $dmenu }}_{{ $header->field }}_r').DataTable({
                                                            "pageLength": 10,
                                                            "language": {
                                                                "search": "Cari:",
                                                                "lengthMenu": "Tampilkan _MENU_ data per halaman",
                                                                "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                                                                "infoEmpty": "Tidak ada data",
                                                                "infoFiltered": "(difilter dari _MAX_ total data)",
                                                                "paginate": {
                                                                    "first": "Pertama",
                                                                    "last": "Terakhir",
                                                                    "next": "Selanjutnya",
                                                                    "previous": "Sebelumnya"
                                                                },
                                                                "zeroRecords": "Data tidak ditemukan"
                                                            }
                                                        });


                                                        $('#searchModal{{ $header->field }}').on('hidden.bs.modal', function() {

                                                            $(this).find('*').blur();
                                                        });
                                                    });
                                                </script>
                                            @elseif ($header->type == 'enum')
                                                @if ($header->field == 'jenis_pengajuan')
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge bg-primary me-2"
                                                            id="jenisPengajuanBadge">BARU</span>
                                                        <span id="jenisPengajuanText">Pinjaman Baru</span>
                                                    </div>
                                                    <input type="hidden" name="jenis_pengajuan" value="baru">
                                                    <small class="form-text text-muted" id="jenisPengajuanKeterangan">
                                                        Pilih anggota untuk mengecek jenis pengajuan
                                                    </small>
                                                @elseif ($header->field == 'status')
                                                    <input type="hidden" name="{{ $header->field }}" value="0">
                                                @else
                                                    <select class="form-control {{ $header->class }}"
                                                        name="{{ $header->field }}"
                                                        @if ($header->field == 'tenor_pinjaman') id="tenor_pinjaman" @endif
                                                        @if ($header->field == 'periode_pencairan') id="periode_pencairan" @endif
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                        <option value="">-- Pilih {{ $header->alias }} --</option>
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
                                                @endif
                                            @elseif ($header->type == 'currency')
                                                @if (in_array($header->field, ['nominal_pinjaman', 'bunga_pinjaman', 'total_pinjaman', 'nominal_transfer']))
                                                    <input class="form-control" type="text"
                                                        id="{{ $header->field }}_display" value="Rp 0" readonly
                                                        style="background-color: #f8f9fa; font-weight: bold;
                                                        @if ($header->field == 'nominal_pinjaman') color: #0d6efd;
                                                        @elseif ($header->field == 'bunga_pinjaman') color: #fd7e14;
                                                        @elseif ($header->field == 'total_pinjaman') color: #198754;
                                                        @elseif ($header->field == 'nominal_transfer') color: #20c997; @endif">
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        id="{{ $header->field }}" value="0">
                                                    <small class="text-muted">
                                                        @if ($header->field == 'nominal_transfer')
                                                            Yang akan ditransfer ke anggota
                                                        @else
                                                            Dihitung otomatis berdasarkan paket dan tenor
                                                        @endif
                                                    </small>
                                                @else
                                                    <input class="form-control {{ $header->class }}" type="number"
                                                        step="0.01"
                                                        value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                @endif
                                            @elseif ($header->type == 'date')
                                                @if ($header->field == 'tanggal_pengajuan')
                                                    <input class="form-control" type="date"
                                                        value="{{ date('Y-m-d') }}" readonly
                                                        style="background-color: #f8f9fa;">
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ now()->format('Y-m-d H:i:s') }}">
                                                @else
                                                    <input class="form-control {{ $header->class }}" type="date"
                                                        value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                @endif
                                            @elseif ($header->type == 'datetime')
                                                @if ($header->field == 'tanggal_pengajuan')
                                                    <input class="form-control" type="datetime-local"
                                                        value="{{ date('Y-m-d\TH:i') }}" readonly
                                                        style="background-color: #f8f9fa;">
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ now()->format('Y-m-d H:i:s') }}">
                                                @else
                                                    <input class="form-control {{ $header->class }}"
                                                        type="datetime-local"
                                                        value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                @endif
                                            @elseif ($header->type == 'text')
                                                @php
                                                    $textValue = old($header->field) ?? $header->default ?? '';
                                                    if (is_string($textValue) && trim($textValue) === '') {
                                                        $textValue = '';
                                                    }
                                                @endphp
                                                @if ($header->field == 'tujuan_pinjaman')
                                                    <textarea class="form-control {{ $header->class }}" name="{{ $header->field }}" rows="4"
                                                        maxlength="{{ $header->length }}" placeholder="Jelaskan secara detail untuk apa pinjaman ini akan digunakan..."
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>{{ $textValue }}</textarea>
                                                    <small class="text-muted">Maksimal {{ $header->length }}
                                                        karakter</small>
                                                @else
                                                    <textarea class="form-control {{ $header->class }}" name="{{ $header->field }}"
                                                        maxlength="{{ $header->length }}" placeholder="{{ $header->alias }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>{{ $textValue }}</textarea>
                                                @endif
                                            @elseif ($header->type == 'image')
                                                <input class="form-control {{ $header->class }}" type="file"
                                                    name="{{ $header->field }}" accept=".jpg,.jpeg,.png"
                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                @if ($header->validate != '')
                                                    <small
                                                        class="text-muted">{{ str_replace('|', ', ', str_replace(['mimes:', 'max:'], ['Format: ', 'Max: '], $header->validate)) }}</small>
                                                @endif
                                            @elseif ($header->type == 'hidden')
                                                @if ($header->field == 'status')
                                                    <input type="hidden" name="{{ $header->field }}" value="0">
                                                @else
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ $header->default }}">
                                                @endif
                                            @elseif ($header->field == 'status')
                                                <input type="hidden" name="{{ $header->field }}" value="0">
                                            @else
                                                <input class="form-control {{ $header->class }}" type="text"
                                                    value="{{ old($header->field) ? old($header->field) : $header->default }}"
                                                    name="{{ $header->field }}"
                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                            @endif

                                            @error($header->field)
                                                <p class='text-danger text-xs pt-1'> {{ $message }} </p>
                                            @enderror

                                            @if ($header->note != '')
                                                <p class='text-secondary text-xs pt-1 px-1'>
                                                    {{ '*) ' . $header->note }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="jenisPengajuanInfo" class="card mt-4 d-none">
                        <div class="card-header pb-0">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h6 class="mb-0">Informasi Jenis Pengajuan</h6>
                                    <p class="text-sm mb-0 text-muted">Analisis otomatis berdasarkan riwayat pinjaman</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <h6 class="text-sm font-weight-bold mb-1">Hasil Analisis:</h6>
                                    <p class="text-sm mb-0" id="jenisPengajuanKeterangan">
                                        Pilih anggota untuk mengecek jenis pengajuan
                                    </p>
                                </div>
                                <div class="col-md-4 text-end">
                                    <span class="badge bg-primary" id="jenisPengajuanStatus">MENUNGGU</span>
                                </div>
                            </div>

                            <div id="pinjamanAktifInfo" class="d-none">
                                <div class="mt-2">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1 text-warning">Cicilan yang Belum Dibayar</h6>
                                            <small class="text-muted">Pinjaman: <span
                                                    id="nomorPinjamanAktif">-</span></small>
                                        </div>
                                    </div>

                                    <div id="listCicilanBelumBayar">

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="previewCicilan" class="card mt-4 d-none">
                        <div class="card-header pb-0">
                            <div class="d-flex align-items-center">
                                <div>
                                    <h6 class="mb-0">Preview Cicilan</h6>
                                    <p class="text-sm mb-0 text-muted">Simulasi angsuran dengan bunga flat <span
                                            id="previewBungaRate">1.0% per bulan</span></p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card border-primary mb-3">
                                        <div class="card-body text-center py-3">
                                            <h5 class="text-primary mb-1" id="previewAngsuranPokok">Rp 0</h5>
                                            <small class="text-muted">Angsuran Pokok per Bulan</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card border-warning mb-3">
                                        <div class="card-body text-center py-3">
                                            <h5 class="text-warning mb-1" id="previewAngsuranBunga">Rp 0</h5>
                                            <small class="text-muted">Angsuran Bunga per Bulan</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="card border-success">
                                        <div class="card-body text-center py-3">
                                            <h6 class="text-success mb-1" id="previewAngsuranNormal">Rp 0</h6>
                                            <small class="text-muted">Angsuran Bulan 1-<span
                                                    id="previewTenorNormal">0</span></small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border-info">
                                        <div class="card-body text-center py-3">
                                            <h6 class="text-info mb-1" id="previewAngsuranTerakhir">Rp 0</h6>
                                            <small class="text-muted">Angsuran Terakhir</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border-secondary">
                                        <div class="card-body text-center py-3">
                                            <h6 class="text-secondary mb-1" id="previewTotalBunga">Rp 0</h6>
                                            <small class="text-muted">Total Bunga <span id="previewTenor">0
                                                    bulan</span></small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive mt-4 d-none" id="tableCicilanPreview">
                                <table class="table display" id="table_cicilan_preview">
                                    <thead class="thead-light" style="background-color: #00b7bd4f;">
                                        <tr>
                                            <th>Bulan Ke</th>
                                            <th>Saldo Awal</th>
                                            <th>Angsuran Pokok</th>
                                            <th>Angsuran Bunga</th>
                                            <th>Total Angsuran</th>
                                        </tr>
                                    </thead>
                                    <tbody id="cicilanTableBody">
                                        <!-- Data akan diisi oleh JavaScript -->
                                    </tbody>
                                    <tfoot id="cicilanTableFoot">
                                        <!-- Footer akan diisi oleh JavaScript -->
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="status" value="0">
                </form>
            </div>
        </div>
    </div>

    @if (!$isAdmin)
        @include('components.tos-modal')
    @endif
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
