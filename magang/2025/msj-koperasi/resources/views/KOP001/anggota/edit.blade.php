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
                        @if ($authorize->edit == '1')
                            <button class="btn btn-primary mb-0"
                                onclick="event.preventDefault(); document.getElementById('{{ $dmenu }}-form').submit();">
                                <i class="fas fa-save me-1"></i>
                                <span class="font-weight-bold">Update Data Anggota</span>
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
                <form role="form" method="POST" action="{{ url($url_menu . '/' . encrypt($anggota->nik)) }}"
                    id="{{ $dmenu }}-form" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    @include('components.alert')

                    @php
                        $hasActiveLogin =
                            $anggota->user_id && isset($anggota->user_isactive) && $anggota->user_isactive == '1';
                        $hasInactiveLogin =
                            $anggota->user_id && isset($anggota->user_isactive) && $anggota->user_isactive == '0';
                    @endphp

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="card h-100">
                                <div class="card-header pb-0">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Data Pribadi</h6>
                                            <p class="text-sm mb-0 text-muted">NIK: {{ $anggota->nik }} |
                                                {{ $anggota->nama_lengkap ?? 'N/A' }}</p>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input
                                                class="form-check-input {{ $hasActiveLogin || old('create_user_access') ? 'bg-primary' : '' }}"
                                                type="checkbox" name="create_user_access" id="create_user_access"
                                                value="1"
                                                {{ $hasActiveLogin || old('create_user_access') ? 'checked' : '' }}>
                                            <label class="form-check-label" for="create_user_access" id="toggle_label">
                                                <strong>
                                                    @if ($hasActiveLogin)
                                                        Akses Login Aktif
                                                    @elseif($hasInactiveLogin)
                                                        Akses Login (Tidak Aktif)
                                                    @else
                                                        Buat Akses Login
                                                    @endif
                                                </strong>
                                            </label>
                                        </div>
                                    </div>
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
                                                $anggota->{$header->field} ?? $header->default,
                                            );
                                            $isReadonly = str_contains($header->class ?? '', 'readonly') || $primary;
                                        @endphp
                                        
                                        @if ($header->field != 'user_id')
                                            <div class="form-group">
                                                @if ($header->type != 'hidden')
                                                    <label class="form-control-label">
                                                        {{ $header->alias }}
                                                        @if (str_contains($header->validate, 'required'))
                                                            <span class="text-danger">*</span>
                                                        @endif
                                                    </label>
                                                @endif

                                                
                                                @if ($primary && $generateid)
                                                    <input class="form-control" type="text" value="Auto Generate"
                                                        readonly style="background-color: #f8f9fa; font-style: italic;">
                                                    <input type="hidden" name="{{ $header->field }}" key="true">

                                                @elseif ($primary || $isReadonly)
                                                    <input class="form-control bg-light" type="text"
                                                        name="{{ $header->field }}" value="{{ $fieldValue }}" readonly>
                                                    @if ($primary)
                                                        <small class="text-muted">{{ $header->alias }} tidak dapat
                                                            diubah</small>
                                                    @endif

                                                @elseif ($header->type == 'char' || $header->type == 'string')
                                                    <input class="form-control {{ $header->class }}" type="text"
                                                        value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                        maxlength="{{ $header->length }}"
                                                        @if ($header->field == 'nik') id="nik" @endif
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                    @if ($header->field == 'nik')
                                                        <small class="text-muted">16 digit nomor induk kependudukan</small>
                                                    @endif

                                                @elseif ($header->type == 'search')
                                                    <div class="flex flex-col mb-2 input-group">
                                                        <input type="text" name="{{ $header->field }}"
                                                            class="form-control {{ $header->class }}"
                                                            value="{{ $fieldValue }}"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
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
                                                        <div class="modal-dialog modal-dialog-centered" role="document">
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
                                                                        id="list_{{ $dmenu }}">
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
                                                        function select_modal_{{ $header->field }}(id, name) {
                                                            $('input[name="{{ $header->field }}"]').val(id);
                                                            $('#searchModal{{ $header->field }}').modal('hide');

                                                            @if ($header->field == 'nik')
                                                                if (id && typeof window.handleNikSelection === 'function') {
                                                                    window.handleNikSelection(id);
                                                                }
                                                            @endif
                                                        }
                                                    </script>

                                                @elseif ($header->type == 'number')
                                                    <input class="form-control {{ $header->class }}" type="number"
                                                        value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                        @if (isset($header->length)) max="{{ str_repeat('9', $header->length) }}" @endif
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'currency')
                                                    <input class="form-control {{ $header->class }}" type="number"
                                                        value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                        step="0.01" min="0"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'email')
                                                    <input class="form-control {{ $header->class }}" type="email"
                                                        value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                        maxlength="{{ $header->length }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'password')
                                                    <input class="form-control {{ $header->class }}" type="password"
                                                        name="{{ $header->field }}" maxlength="{{ $header->length }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'enum')
                                                    <select class="form-control {{ $header->class }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                        <option value="">-- Pilih {{ $header->alias }} --</option>
                                                        @if ($header->query != '')
                                                            @php
                                                                $data_query = DB::select($header->query);
                                                            @endphp
                                                            @foreach ($data_query as $q)
                                                                <?php $sAsArray = array_values((array) $q); ?>
                                                                <option value="{{ $sAsArray[0] }}"
                                                                    {{ $fieldValue == $sAsArray[0] ? 'selected' : '' }}>
                                                                    {{ $sAsArray[1] }}
                                                                </option>
                                                            @endforeach
                                                        @endif
                                                    </select>

                                                @elseif ($header->type == 'date')
                                                    <input class="form-control {{ $header->class }}" type="date"
                                                        value="{{ $fieldValue ? date('Y-m-d', strtotime($fieldValue)) : '' }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'datetime')
                                                    <input class="form-control {{ $header->class }}"
                                                        type="datetime-local"
                                                        value="{{ $fieldValue ? date('Y-m-d\TH:i', strtotime($fieldValue)) : '' }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'text')
                                                    <textarea class="form-control {{ $header->class }}" name="{{ $header->field }}" maxlength="{{ $header->length }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>{{ $fieldValue }}</textarea>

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
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="card h-100">
                                <div class="card-header pb-0">
                                    <h6 class="mb-0">Data Pekerjaan & Bank</h6>
                                    <p class="text-sm mb-0 text-muted">Informasi pekerjaan dan rekening bank</p>
                                </div>
                                <div class="card-body">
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
                                                $anggota->{$header->field} ?? $header->default,
                                            );
                                            $isReadonly = str_contains($header->class ?? '', 'readonly') || $primary;
                                        @endphp
                                        
                                        @if ($header->field != 'user_id')
                                            <div class="form-group">
                                                @if ($header->type != 'hidden')
                                                    <label class="form-control-label">
                                                        {{ $header->alias }}
                                                        @if (str_contains($header->validate, 'required'))
                                                            <span class="text-danger">*</span>
                                                        @endif
                                                    </label>
                                                @endif

                                                @if ($primary || $isReadonly)
                                                    <input class="form-control bg-light" type="text"
                                                        name="{{ $header->field }}" value="{{ $fieldValue }}"
                                                        readonly>
                                                    @if ($primary)
                                                        <small class="text-muted">{{ $header->alias }} tidak dapat
                                                            diubah</small>
                                                    @endif

                                                @elseif ($header->type == 'char' || $header->type == 'string')
                                                    <input class="form-control {{ $header->class }}" type="text"
                                                        value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                        maxlength="{{ $header->length }}"
                                                        @if (in_array($header->field, ['no_telp', 'no_rekening'])) id="{{ $header->field }}" @endif
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'number')
                                                    <input class="form-control {{ $header->class }}" type="number"
                                                        value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                        @if (isset($header->length)) max="{{ str_repeat('9', $header->length) }}" @endif
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'currency')
                                                    <input class="form-control {{ $header->class }}" type="number"
                                                        value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                        step="0.01" min="0"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'email')
                                                    <input class="form-control {{ $header->class }}" type="email"
                                                        value="{{ $fieldValue }}" name="{{ $header->field }}"
                                                        maxlength="{{ $header->length }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'password')
                                                    <input class="form-control {{ $header->class }}" type="password"
                                                        name="{{ $header->field }}" maxlength="{{ $header->length }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'enum')
                                                    <select class="form-control {{ $header->class }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                        <option value="">-- Pilih {{ $header->alias }} --</option>
                                                        @if ($header->query != '')
                                                            @php
                                                                $data_query = DB::select($header->query);
                                                            @endphp
                                                            @foreach ($data_query as $q)
                                                                <?php $sAsArray = array_values((array) $q); ?>
                                                                <option value="{{ $sAsArray[0] }}"
                                                                    {{ $fieldValue == $sAsArray[0] ? 'selected' : '' }}>
                                                                    {{ $sAsArray[1] }}
                                                                </option>
                                                            @endforeach
                                                        @endif
                                                    </select>

                                                @elseif ($header->type == 'date')
                                                    @if ($header->field == 'tanggal_bergabung' && $header->default == '')
                                                        <input class="form-control" type="date"
                                                            value="{{ $fieldValue ? date('Y-m-d', strtotime($fieldValue)) : date('Y-m-d') }}"
                                                            name="{{ $header->field }}">
                                                    @else
                                                        <input class="form-control {{ $header->class }}" type="date"
                                                            value="{{ $fieldValue ? date('Y-m-d', strtotime($fieldValue)) : '' }}"
                                                            name="{{ $header->field }}"
                                                            {{ str_contains($header->validate, 'required') ? 'required' : '' }}>
                                                    @endif

                                                @elseif ($header->type == 'datetime')
                                                    <input class="form-control {{ $header->class }}"
                                                        type="datetime-local"
                                                        value="{{ $fieldValue ? date('Y-m-d\TH:i', strtotime($fieldValue)) : '' }}"
                                                        name="{{ $header->field }}"
                                                        {{ str_contains($header->validate, 'required') ? 'required' : '' }}>

                                                @elseif ($header->type == 'text')
                                                    <textarea class="form-control {{ $header->class }}" name="{{ $header->field }}"
                                                        maxlength="{{ $header->length }}" {{ str_contains($header->validate, 'required') ? 'required' : '' }}>{{ $fieldValue }}</textarea>

                                                @elseif ($header->type == 'image')
                                                    <div class="col-sm-auto mb-3">
                                                        <div class="position-relative">
                                                            <div>
                                                                <label for="{{ $header->field }}"
                                                                    style="left: -5px !important;"
                                                                    id="{{ $header->field }}edit"
                                                                    class="btn btn-xxl btn-icon-only bg-gradient-primary position-absolute bottom-0 mb-n2">
                                                                    <i class="fa fa-pen top-0" data-bs-toggle="tooltip"
                                                                        data-bs-placement="top" title=""
                                                                        aria-hidden="true"
                                                                        data-bs-original-title="Edit Image"
                                                                        aria-label="Edit Image"></i>
                                                                    <span class="sr-only">Edit Image</span>
                                                                </label>
                                                                <span
                                                                    class="h-12 w-12 rounded-full overflow-hidden bg-gray-100">
                                                                    <img src="{{ $anggota->{$header->field} && $anggota->{$header->field} !== 'noimage.png' ? asset('storage/' . $anggota->{$header->field}) : asset('storage/noimage.png') }}"
                                                                        id="{{ $header->field }}preview" alt="image"
                                                                        class="w-30 border-radius-lg shadow-sm">
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <input class="form-control" type="file"
                                                        id="{{ $header->field }}" name="{{ $header->field }}"
                                                        style="display: none;" accept="image/jpeg,image/png,image/jpg">
                                                    <p class='text-primary text-xs pt-3 mb-0'>Maksimal Size :
                                                        <b>{{ $header->length }} KB</b>
                                                    </p>
                                                    <p class='text-primary text-xs pt-1'>Format Image : <b>PNG,JPG,JPEG</b>
                                                    </p>
                                                    <script>
                                                        {{ $header->field }}.onchange = evt => {
                                                            const [file] = {{ $header->field }}.files
                                                            if (file) {
                                                                {{ $header->field }}preview.src = URL.createObjectURL(file)
                                                            }
                                                        }

                                                        $('#{{ $header->field }}edit').click(function() {
                                                            $('input[name="{{ $header->field }}"]').click();
                                                        });
                                                    </script>
                                                    @if ($anggota->{$header->field} && $anggota->{$header->field} !== 'noimage.png')
                                                        <p class='text-muted text-xs pt-1'>Kosongkan jika tidak ingin
                                                            mengubah
                                                            foto</p>
                                                    @endif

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
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        
                        <input type="password" name="password" id="password"
                            style="display: none !important; position: absolute; left: -9999px; visibility: hidden;">

                        <div class="card mt-4" id="login_info_card"
                            style="{{ $anggota->user_id ? 'display: block;' : 'display: none;' }}">
                            <div class="card-header pb-0">
                                <h6 class="mb-0">Informasi Akses Login</h6>
                                <p class="text-sm mb-0">Pengaturan otomatis untuk akun login anggota</p>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info mb-3">
                                    <i class="fas fa-info-circle me-2"></i>
                                    @if ($anggota->user_id)
                                        <strong>Informasi:</strong> Anggota ini sudah memiliki akses login. Username =
                                        <strong>{{ $anggota->user_username ?: $anggota->nik }}</strong>, Role =
                                        <strong>anggota</strong>.
                                    @else
                                        <strong>Informasi:</strong> Sistem akan membuat akun login dengan <strong>username =
                                            NIK</strong> dan <strong>role = anggota</strong>.
                                    @endif
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-control-label">
                                                Username (Otomatis dari NIK)
                                                <i class="fas fa-lock text-muted ms-1" title="Tidak bisa diubah"></i>
                                            </label>
                                            <input type="text" class="form-control bg-light"
                                                value="{{ $anggota->user_username ?: $anggota->nik }}" readonly>
                                            <small
                                                class="text-muted">{{ $anggota->user_username ? 'Username dari database' : 'Username akan sama dengan NIK' }}</small>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-control-label">
                                                Role (Otomatis)
                                                <i class="fas fa-lock text-muted ms-1" title="Tidak bisa diubah"></i>
                                            </label>
                                            <input type="text" class="form-control bg-light" value="anggota" readonly>
                                            <small class="text-muted">Semua anggota mendapat role "anggota"</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="form-control-label">
                                                Password @if (!$anggota->user_id)
                                                    <span class="text-danger">*</span>
                                                @endif
                                            </label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="password_visible"
                                                    placeholder="{{ $anggota->user_id ? 'Kosongkan jika tidak ingin mengubah password' : 'Kosongkan untuk menggunakan NIK sebagai password' }}"
                                                    style="border-right: 0;">
                                                <span class="input-group-text bg-transparent"
                                                    style="cursor: pointer; border-left: 0;" id="toggle_password_visible">
                                                    <i class="fas fa-eye" id="password_eye_icon"></i>
                                                </span>
                                            </div>
                                            <small class="text-muted">
                                                @if ($anggota->user_id)
                                                    • <strong>Kosongkan:</strong> Password tidak akan diubah<br>
                                                @else
                                                    • <strong>Kosongkan:</strong> Password akan sama dengan NIK<br>
                                                @endif
                                                • <strong>Isi custom:</strong> Minimal 8 karakter (huruf besar, huruf
                                                kecil, angka, dan simbol)
                                            </small>
                                        </div>
                                    </div>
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

@endsection
