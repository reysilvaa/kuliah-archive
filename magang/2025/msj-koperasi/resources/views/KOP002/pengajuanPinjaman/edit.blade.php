@php
    use App\Models\TrsPinjaman;
    use App\Helpers\Koperasi\Pengajuan\PinjamanRepositories;
@endphp

@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => $title_menu])

    <div class="card shadow-lg mx-4">
        <div class="card-body p-3">
            <div class="row gx-4">
                <div class="col-lg">
                    <div class="nav-wrapper">
                        <button class="btn btn-secondary mb-0" onclick="history.back()">
                            <i class="fas fa-arrow-left me-1"></i>
                            <span class="font-weight-bold">Kembali</span>
                        </button>
                        @php
                            // Gunakan helper method untuk cek permission
                            $canEditForm = $canEdit ?? false;
                        @endphp
                        @if ($canEditForm)
                            <button class="btn btn-warning mb-0"
                                onclick="event.preventDefault(); document.getElementById('{{ $dmenu }}-form').submit();">
                                <i class="fas fa-save me-1"></i>
                                <span class="font-weight-bold">Update Pengajuan</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-md-12">
                <form role="form" method="POST"
                    action="{{ URL::to($url_menu . '/' . encrypt($table_detail->nomor_pinjaman)) }}"
                    id="{{ $dmenu }}-form" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    @include('components.alert')

                    @foreach ($table_primary as $primaryField)
                        <input type="hidden" name="{{ $primaryField->field }}"
                            value="{{ old($primaryField->field, $table_detail->{$primaryField->field} ?? '') }}">
                    @endforeach

                    @php
                        $position2Fields = DB::table('sys_table')
                            ->where(['gmenu' => $gmenuid, 'dmenu' => $dmenu, 'position' => '0'])
                            ->whereNotIn('field', $table_primary->pluck('field')->toArray())
                            ->get();
                    @endphp
                    @foreach ($position2Fields as $field)
                        @if ($field->type != 'hidden')
                            <input type="hidden" name="{{ $field->field }}"
                                value="{{ old($field->field, $table_detail->{$field->field} ?? $field->default) }}">
                        @endif
                    @endforeach

                    @php
                        // Gunakan logika permission yang baru
                        $isDisabled = !($canEdit ?? false);
                        $allowedEditFields = $editableFields ?? [];
                    @endphp
                    @if ($isDisabled)
                        <div class="alert alert-warning">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <div>
                                    <strong>Perhatian!</strong>
                                    Pengajuan ini tidak dapat diedit karena sudah memasuki tahap lanjutan atau Anda tidak memiliki permission.
                                </div>
                            </div>
                        </div>
                    @endif
                    @if ($isAdmin)
                        <div class="card border-warning mb-3">
                            <div class="card-body py-2">
                                <div class="row text-center">
                                    <div class="col-6">
                                        <strong>Paket Saat Ini:</strong><br>
                                        <span class="h5 text-warning">{{ $totalPaket }}</span>
                                    </div>
                                    <div class="col-6">
                                        <strong>Paket Setelah Edit:</strong><br>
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
                                            $fieldValue = old(
                                                $header->field,
                                                $table_detail->{$header->field} ?? $header->default,
                                            );
                                        @endphp
                                        <div class="form-group">
                                            @if ($header->type != 'hidden' && !in_array($header->field, ['status_approval', 'level_approval']))
                                                <label class="form-control-label">
                                                    {{ $header->alias }}
                                                    @if (str_contains($header->validate, 'required'))
                                                        <span class="text-danger">*</span>
                                                    @endif
                                                </label>
                                            @endif

                                            @if ($primary)
                                                <input class="form-control" type="text" value="{{ $fieldValue }}"
                                                    readonly style="background-color: #f8f9fa; font-weight: bold;">
                                                <input type="hidden" name="{{ $header->field }}"
                                                    value="{{ $fieldValue }}">
                                            @elseif ($header->type == 'char' || $header->type == 'string')
                                                <input class="form-control {{ $header->class }}" type="text"
                                                    value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                    maxlength="{{ $header->length }}" readonly
                                                    style="background-color: #f8f9fa;"
                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                            @elseif ($header->type == 'join')
                                                @php
                                                    $joinDisplayValue = '';
                                                    if ($header->query != '' && $fieldValue) {
                                                        try {
                                                            $joinResult = DB::select($header->query . "'" . $fieldValue . "'");
                                                            $joinDisplayValue = $joinResult[0]->nama_lengkap ?? $fieldValue;
                                                        } catch (\Exception $e) {
                                                            $joinDisplayValue = $fieldValue;
                                                        }
                                                    } else {
                                                        $joinDisplayValue = $fieldValue;
                                                    }
                                                @endphp
                                                <input class="form-control" type="text" value="{{ $joinDisplayValue }}"
                                                    readonly style="background-color: #f8f9fa; cursor: text;">
                                                <input type="hidden" name="{{ $header->field }}"
                                                    value="{{ $fieldValue }}">
                                            @elseif ($header->type == 'enum')
                                                @if (in_array($header->field, ['status_approval', 'level_approval']))
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ $fieldValue }}">
                                                @else
                                                    @php
                                                        $displayText = '';
                                                        if ($header->query != '') {
                                                            $data_query = DB::select($header->query);
                                                            foreach ($data_query as $q) {
                                                                $sAsArray = array_values((array) $q);
                                                                if ($sAsArray[0] == $fieldValue) {
                                                                    $displayText = $sAsArray[1];
                                                                    break;
                                                                }
                                                            }
                                                        } elseif ($header->field == 'tenor_pinjaman' && $fieldValue) {
                                                        foreach (\App\Helpers\Koperasi\Constants\EnumValues::get('tenor_options') as $option) {
                                                            if ($option->value == $fieldValue) {
                                                                $displayText = $option->name;
                                                                break;
                                                            }
                                                        }
                                                        $displayText = $displayText ?: $fieldValue . ' Bulan';
                                                    }

                                                        $canEditTenor = !$isDisabled && in_array('tenor_pinjaman', $allowedEditFields ?? []) && $header->field == 'tenor_pinjaman';
                                                    @endphp

                                                    @if ($header->field == 'tenor_pinjaman')
                                                        @if ($canEditTenor)
                                                            @if ($isAdmin)
                                                                <input type="number" class="form-control {{ $header->class }}"
                                                                    name="{{ $header->field }}" min="1"
                                                                    value="{{ old($header->field, $fieldValue) }}"
                                                                    placeholder="Masukkan {{ strtolower($header->alias) }}"
                                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                            @else
                                                                <select class="form-control {{ $header->class }}"
                                                                    name="{{ $header->field }}"
                                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                                    <option value="">-- Pilih {{ $header->alias }} --</option>
                                                                    @foreach (\App\Helpers\Koperasi\Constants\EnumValues::get('tenor_options') as $option)
                                                                        <option value="{{ $option->value }}"
                                                                            {{ (old($header->field, $fieldValue) == $option->value) ? 'selected' : '' }}>
                                                                            {{ $option->name }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            @endif
                                                        @else
                                                            <input class="form-control" type="text"
                                                                value="{{ $displayText }}" readonly
                                                                style="background-color: #f8f9fa; cursor: text;">
                                                            <input type="hidden" name="{{ $header->field }}"
                                                                value="{{ $fieldValue }}">
                                                        @endif
                                                    @else
                                                        <input class="form-control" type="text"
                                                            value="{{ $displayText }}" readonly
                                                            style="background-color: #f8f9fa; cursor: text;">
                                                        <input type="hidden" name="{{ $header->field }}"
                                                            value="{{ $fieldValue }}">
                                                    @endif
                                                @endif
                                            @elseif ($header->type == 'search')
                                                @php
                                                    // Cek apakah field ini bisa diedit berdasarkan permission dan daftar field yang diizinkan
                                                    $isFieldEditable = !$isDisabled && in_array($header->field, $allowedEditFields);
                                                @endphp

                                                @if ($isFieldEditable)
                                                    @php
                                                        $displayText = '';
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
                                                    <div class="input-group">
                                                        <input type="text" id="periode_pencairan_display"
                                                            class="form-control" value="{{ $displayText }}"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}
                                                            readonly>
                                                        <span class="input-group-text bg-primary text-light"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#searchModal{{ $header->field }}"
                                                            style="border-color:#d2d6da;border-left:3px solid #d2d6da;cursor: pointer;">
                                                            <i class="fas fa-search"></i>
                                                        </span>
                                                    </div>
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        id="periode_pencairan" value="{{ $fieldValue }}">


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
                                                                        id="list_{{ $dmenu }}_{{ $header->field }}_edit">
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
                                                                                        <td><button type="button"
                                                                                                class="btn btn-sm btn-primary"
                                                                                                onclick="$('#periode_pencairan').val('{{ $modal_d->{$field[0]} }}'); $('#periode_pencairan_display').val('{{ $modal_d->{$field[1]} }}'); $('#searchModal{{ $header->field }}').modal('hide');">
                                                                                                <i
                                                                                                    class="fas fa-check"></i>
                                                                                                Pilih
                                                                                            </button></td>
                                                                                        @foreach ((array) $modal_d as $dat)
                                                                                            <td>{{ $dat }}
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
                                                        $(document).ready(function() {
                                                            $('#list_{{ $dmenu }}_{{ $header->field }}_edit').DataTable({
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
                                                @else
                                                    @php
                                                        $displayText = '';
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
                                                    <input class="form-control" type="text"
                                                        value="{{ $displayText }}" readonly
                                                        style="background-color: #f8f9fa; cursor: text;">
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ $fieldValue }}">
                                                @endif
                                            @elseif ($header->type == 'date')
                                                <input class="form-control {{ $header->class }}" type="date"
                                                    value="{{ $fieldValue ? date('Y-m-d', strtotime($fieldValue)) : '' }}"
                                                    name="{{ $header->field }}"
                                                    @if ($header->field == 'tanggal_pengajuan') readonly style="background-color: #f8f9fa;" @else readonly style="background-color: #f8f9fa;" @endif
                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                            @elseif ($header->type == 'datetime')
                                                <input class="form-control {{ $header->class }}" type="datetime-local"
                                                    value="{{ $fieldValue ? date('Y-m-d\TH:i', strtotime($fieldValue)) : '' }}"
                                                    name="{{ $header->field }}"
                                                    @if ($header->field == 'tanggal_pengajuan') readonly style="background-color: #f8f9fa;" @else readonly style="background-color: #f8f9fa;" @endif
                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                            @elseif ($header->type == 'number')
                                                @if ($header->field == 'jumlah_paket_dipilih')
                                                    @php
                                                        $maxPaketAnggota = \App\Helpers\Koperasi\Constants\EnumValues::get(
                                                            'max_paket_anggota',
                                                            null,
                                                        );
                                                        $currentValue = old($header->field, $fieldValue);
                                                        $isJumlahPaketEditable = !$isDisabled && in_array('jumlah_paket_dipilih', $allowedEditFields);
                                                    @endphp

                                                    @if (isset($isAdmin) && $isAdmin)
                                                        <input class="form-control {{ $header->class }}" type="number"
                                                            value="{{ $currentValue }}" name="{{ $header->field }}"
                                                            id="jumlah_paket_dipilih" min="1"
                                                            max="{{ $maxPaket ?? 999 }}"
                                                            {{ $isJumlahPaketEditable ? '' : 'readonly' }}
                                                            style="{{ $isJumlahPaketEditable ? '' : 'background-color: #f8f9fa;' }}"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                        <small class="text-muted">Maks: {{ $totalPaket ?? 0 }} paket
                                                            (Admin)</small>
                                                    @else
                                                        <div class="mb-2">
                                                            <div class="row align-items-center g-2 mb-2">
                                                                <div class="col-2 col-sm-1 text-center">
                                                                    <small class="text-muted">1</small>
                                                                </div>
                                                                <div class="col-8 col-sm-10 text-center">
                                                                    <span class="badge bg-secondary px-3 py-2" id="paket_value_display">
                                                                        {{ $currentValue }} Paket
                                                                    </span>
                                                                </div>
                                                                <div class="col-2 col-sm-1 text-center">
                                                                    <small
                                                                        class="text-muted">{{ $maxPaketAnggota }}</small>
                                                                </div>
                                                            </div>
                                                            <input type="range" class="form-range w-100" min="1"
                                                                id="jumlah_paket_dipilih_slider" max="{{ $maxPaketAnggota }}" step="1"
                                                                value="{{ $currentValue }}"
                                                                {{ $isJumlahPaketEditable ? '' : 'disabled' }}
                                                                style="{{ $isJumlahPaketEditable ? '' : 'opacity: 0.6; cursor: not-allowed;' }}">
                                                        </div>
                                                        <input type="hidden" name="{{ $header->field }}"
                                                            id="jumlah_paket_dipilih" value="{{ $currentValue }}">
                                                    @endif
                                                @else
                                                    <input class="form-control {{ $header->class }}" type="number"
                                                        value="{{ old($header->field, $fieldValue) }}"
                                                        name="{{ $header->field }}" readonly
                                                        style="background-color: #f8f9fa;"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                @endif
                                            @elseif ($header->type == 'text')
                                                <textarea class="form-control {{ $header->class }}" name="{{ $header->field }}" maxlength="{{ $header->length }}"
                                                    readonly style="background-color: #f8f9fa;" {{ str_contains($header->validate, 'required') ? 'required' : '' }}>{{ $fieldValue }}</textarea>
                                            @elseif ($header->type == 'hidden')
                                                <input type="hidden" name="{{ $header->field }}"
                                                    value="{{ $fieldValue }}">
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
                                            $fieldValue = old(
                                                $header->field,
                                                $table_detail->{$header->field} ?? $header->default,
                                            );
                                        @endphp
                                        <div class="form-group">
                                            @if ($header->type != 'hidden' && !in_array($header->field, ['status_approval', 'level_approval']))
                                                <label class="form-control-label">
                                                    {{ $header->alias }}
                                                    @if (str_contains($header->validate, 'required'))
                                                        <span class="text-danger">*</span>
                                                    @endif
                                                </label>
                                            @endif

                                            @if ($header->type == 'join')
                                                @php
                                                    $joinDisplayValueR = '';
                                                    if ($header->query != '' && $fieldValue) {
                                                        try {
                                                            $joinResult = DB::select($header->query . "'" . $fieldValue . "'");
                                                            $joinDisplayValueR = $joinResult[0]->nama_lengkap ?? $fieldValue;
                                                        } catch (\Exception $e) {
                                                            $joinDisplayValueR = $fieldValue;
                                                        }
                                                    } else {
                                                        $joinDisplayValueR = $fieldValue;
                                                    }
                                                @endphp
                                                <input class="form-control" type="text" value="{{ $joinDisplayValueR }}"
                                                    readonly style="background-color: #f8f9fa; cursor: text;">
                                                <input type="hidden" name="{{ $header->field }}"
                                                    value="{{ $fieldValue }}">
                                            @elseif ($header->type == 'enum')
                                                @if ($header->field == 'jenis_pengajuan')
                                                    <div class="d-flex align-items-center">
                                                        <span
                                                            class="badge {{ $fieldValue == 'baru' ? 'bg-primary' : 'bg-info' }} me-2">
                                                            {{ strtoupper($fieldValue) }}
                                                        </span>
                                                        <span>{{ $fieldValue == 'baru' ? 'Pinjaman Baru' : 'Top Up Pinjaman' }}</span>
                                                    </div>
                                                    <input type="hidden" name="jenis_pengajuan"
                                                        value="{{ $fieldValue }}">
                                                @elseif (in_array($header->field, ['status_approval', 'level_approval']))
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        value="{{ $fieldValue }}">
                                                @else
                                                    @php
                                                        $displayText = '';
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

                                                        // Cek apakah field tenor_pinjaman dapat diedit
                                                        $canEditTenor = ($canEdit ?? false) && in_array('tenor_pinjaman', $allowedEditFields) && $header->field == 'tenor_pinjaman';
                                                    @endphp

                                                    @if ($canEditTenor)
                                                        <select class="form-control" name="{{ $header->field }}" id="tenor_pinjaman"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                            @if ($header->query != '')
                                                                @foreach (DB::select($header->query) as $option)
                                                                    @php
                                                                        $optionArray = array_values((array) $option);
                                                                    @endphp
                                                                    <option value="{{ $optionArray[0] }}"
                                                                        {{ $optionArray[0] == $fieldValue ? 'selected' : '' }}>
                                                                        {{ $optionArray[1] }}
                                                                    </option>
                                                                @endforeach
                                                            @endif
                                                        </select>
                                                    @else
                                                        <input class="form-control" type="text"
                                                            value="{{ $displayText }}"
                                                            @if ($header->field == 'tenor_pinjaman') id="tenor_pinjaman" @endif
                                                            readonly style="background-color: #f8f9fa; cursor: text;">
                                                        <input type="hidden" name="{{ $header->field }}"
                                                            value="{{ $fieldValue }}">
                                                    @endif
                                                @endif
                                            @elseif ($header->type == 'currency')
                                                @if (in_array($header->field, ['nominal_pinjaman', 'bunga_pinjaman', 'total_pinjaman']))
                                                    <input class="form-control" type="text"
                                                        id="{{ $header->field }}_display"
                                                        value="{{ $format->CurrencyFormat($fieldValue) }}" readonly
                                                        style="background-color: #f8f9fa; font-weight: bold;
                                                        @if ($header->field == 'nominal_pinjaman') color: #0d6efd;
                                                        @elseif ($header->field == 'bunga_pinjaman') color: #fd7e14;
                                                        @elseif ($header->field == 'total_pinjaman') color: #198754; @endif">
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        id="{{ $header->field }}" value="{{ $fieldValue }}">
                                                    <small class="text-muted">Dihitung otomatis berdasarkan paket dan
                                                        tenor</small>
                                                @elseif ($header->field == 'nominal_transfer')
                                                    @php
                                                        $nominalPencairan = \App\Helpers\Koperasi\Pengajuan\CalculationHelper::calculateTransfer(
                                                            $table_detail->nik,
                                                            (float) $table_detail->nominal_pinjaman,
                                                            $table_detail->jenis_pengajuan,
                                                        );
                                                    @endphp
                                                    <input class="form-control" type="text"
                                                        id="nominal_transfer_display"
                                                        value="{{ $format->CurrencyFormat($nominalPencairan['nominal_transfer']) }}"
                                                        readonly
                                                        style="background-color: #f8f9fa; font-weight: bold; color: #20c997;">
                                                    <input type="hidden" name="{{ $header->field }}"
                                                        id="nominal_transfer" value="{{ $nominalPencairan['nominal_transfer'] }}">
                                                    <small class="text-muted">Yang akan ditransfer ke anggota</small>
                                                @else
                                                    <input class="form-control {{ $header->class }}" type="number"
                                                        step="0.01" value="{{ $fieldValue }}"
                                                        name="{{ $header->field }}" readonly
                                                        style="background-color: #f8f9fa;"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                @endif
                                            @elseif ($header->type == 'date')
                                                <input class="form-control {{ $header->class }}" type="date"
                                                    value="{{ $fieldValue ? date('Y-m-d', strtotime($fieldValue)) : '' }}"
                                                    name="{{ $header->field }}"
                                                    readonly style="background-color: #f8f9fa;"
                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                            @elseif ($header->type == 'datetime')
                                                <input class="form-control {{ $header->class }}" type="datetime-local"
                                                    value="{{ $fieldValue ? date('Y-m-d\TH:i', strtotime($fieldValue)) : '' }}"
                                                    name="{{ $header->field }}"
                                                    readonly style="background-color: #f8f9fa;"
                                                    {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                            @elseif ($header->type == 'text')
                                                @if ($header->field == 'tujuan_pinjaman')
                                                    <textarea class="form-control {{ $header->class }}" name="{{ $header->field }}" rows="4"
                                                        maxlength="{{ $header->length }}" placeholder="Jelaskan secara detail untuk apa pinjaman ini akan digunakan..."
                                                        readonly style="background-color: #f8f9fa;" {{ str_contains($header->validate, 'required') ? 'required' : '' }}>{{ $fieldValue }}</textarea>
                                                    <small class="text-muted">Maksimal {{ $header->length }}
                                                        karakter</small>
                                                @else
                                                    <textarea class="form-control {{ $header->class }}" name="{{ $header->field }}"
                                                        maxlength="{{ $header->length }}" readonly style="background-color: #f8f9fa;"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>{{ $fieldValue }}</textarea>
                                                @endif
                                            @elseif ($header->type == 'image')
                                                @if ($fieldValue && $fieldValue != $header->default)
                                                    <div class="mt-2">
                                                        <small class="text-muted">File saat ini:
                                                            {{ basename($fieldValue) }}</small>
                                                    </div>
                                                @else
                                                    <small class="text-muted">Tidak ada file</small>
                                                @endif
                                            @elseif ($header->type == 'hidden')
                                                <input type="hidden" name="{{ $header->field }}"
                                                    value="{{ $fieldValue }}">
                                            @else
                                                <input class="form-control {{ $header->class }}" type="text"
                                                    value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                    {{ $isDisabled ? 'readonly' : '' }}
                                                    style="{{ $isDisabled ? 'background-color: #f8f9fa;' : '' }}"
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

                    <div id="previewCicilan" class="card mt-4">
                        <div class="card-header pb-0">
                            <div class="d-flex align-items-center">
                                <div class="icon icon-shape bg-info shadow text-center border-radius-md me-3">
                                    <i class="fas fa-calculator text-lg opacity-10 text-white"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Preview Cicilan</h6>
                                    <p class="text-sm mb-0 text-muted">Simulasi angsuran dengan bunga flat</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card border-primary mb-3">
                                        <div class="card-body text-center py-3">
                                            <h5 class="text-primary mb-1" id="previewAngsuranPokok">
                                                {{ $format->CurrencyFormat($table_detail->nominal_pinjaman / ($table_detail->tenor_pinjaman ?? 1)) }}
                                            </h5>
                                            <small class="text-muted">Angsuran Pokok per Bulan</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card border-warning mb-3">
                                        <div class="card-body text-center py-3">
                                            <h5 class="text-warning mb-1" id="previewAngsuranBunga">
                                                {{ $format->CurrencyFormat($table_detail->bunga_pinjaman / ($table_detail->tenor_pinjaman ?? 1)) }}
                                            </h5>
                                            <small class="text-muted">Angsuran Bunga per Bulan</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="card border-success">
                                        <div class="card-body text-center py-3">
                                            <h6 class="text-success mb-1" id="previewAngsuranNormal">
                                                {{ $format->CurrencyFormat($table_detail->total_pinjaman / ($table_detail->tenor_pinjaman ?? 1)) }}
                                            </h6>
                                            <small class="text-muted">Angsuran per Bulan</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border-info">
                                        <div class="card-body text-center py-3">
                                            <h6 class="text-info mb-1" id="previewTenor">
                                                {{ $table_detail->tenor_pinjaman }} bulan
                                            </h6>
                                            <small class="text-muted">Jangka Waktu</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border-secondary">
                                        <div class="card-body text-center py-3">
                                            <h6 class="text-secondary mb-1" id="previewTotalBunga">
                                                {{ $format->CurrencyFormat($table_detail->bunga_pinjaman) }}
                                            </h6>
                                            <small class="text-muted">Total Bunga</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="status_approval"
                        value="{{ $table_detail->{TrsPinjaman::FIELD_STATUS} }}">
                    <input type="hidden" name="level_approval"
                        value="{{ $table_detail->{TrsPinjaman::FIELD_STATUS} }}">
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
