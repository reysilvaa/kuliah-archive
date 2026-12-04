@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => ''])

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="row mx-0 mb-3">
                    <div class="col-12">
                        <div class="card border-info">
                            <div class="card-body py-2">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <div class="d-flex align-items-center">
                                            <div>
                                                @if ($show_data && $current_periode)
                                                    <p class="text-sm mb-0">
                                                        <i class="fas fa-check-circle text-success me-1"></i>
                                                        Menampilkan data SHU untuk periode: <strong
                                                            class="text-primary">{{ $formatted_periode }}</strong>
                                                    </p>
                                                @elseif(!$show_data)
                                                    <p class="text-sm mb-0 text-muted">
                                                        <i class="fas fa-info-circle text-info me-1"></i>
                                                        Klik tombol <strong>"Generate SHU"</strong> untuk membuat data
                                                        baru atau menampilkan data yang sudah ada.
                                                    </p>
                                                @else
                                                    <p class="text-sm mb-0 text-warning">
                                                        <i class="fas fa-exclamation-triangle text-warning me-1"></i>
                                                        Belum ada data SHU yang ditampilkan. Silakan generate SHU
                                                        terlebih dahulu.
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <button class="btn btn-primary" onclick="showGenerateModal()">
                                            <i class="fas fa-plus me-1"></i>
                                            Generate SHU
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($show_data)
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
                                <div class="table-responsive">
                                    <table class="table display" id="list_{{ $dmenu }}">
                                        <thead class="thead-light" style="background-color: #00b7bd4f;">
                                            <tr>
                                                <th width="110">Action</th>
                                                <th>No</th>
                                                @foreach ($table_header as $header)
                                                    @if ($header->list == '1' && $header->type != 'hidden')
                                                        <th>{{ $header->alias }}</th>
                                                    @endif
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($table_detail as $detail)
                                                @php
                                                    $vcount = $loop->iteration;
                                                    $compositeKey = $detail->periode . '|' . $detail->nik;
                                                    $primary =
                                                        isset($table_primary) && count($table_primary) > 0
                                                            ? $table_primary[0]->field
                                                            : 'periode';
                                                @endphp
                                                <tr
                                                    {{ $detail->isactive == '0' ? 'class=not style=background-color:#ffe9ed;' : '' }}>
                                                    <td class="text-sm font-weight-normal">
                                                        <div class="btn-group">
                                                            <button type="button" class="btn btn-sm btn-primary mb-0 px-3"
                                                                title="View Data"
                                                                onclick="window.location='{{ url($url_menu . '/show' . '/' . encrypt($compositeKey)) }}'">
                                                                <i class="fas fa-eye"></i><span class="font-weight-bold">
                                                                    View</span>
                                                            </button>

                                                            @if ($authorize->edit == '1')
                                                                <button type="button"
                                                                    class="btn btn-sm btn-warning mb-0 px-3"
                                                                    title="Edit Data"
                                                                    onclick="window.location='{{ url($url_menu . '/edit' . '/' . encrypt($compositeKey)) }}'">
                                                                    <i class="fas fa-edit"></i><span
                                                                        class="font-weight-bold">
                                                                        Edit</span>
                                                                </button>
                                                            @endif

                                                            @if ($authorize->delete == '1')
                                                                <button type="button"
                                                                    class="btn btn-sm btn-danger mb-0 px-3"
                                                                    title="Delete Data"
                                                                    onclick="confirmDelete('{{ encrypt($compositeKey) }}')">
                                                                    <i class="fas fa-trash"></i><span
                                                                        class="font-weight-bold">
                                                                        Delete</span>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td>{{ method_exists($table_detail, 'firstItem') ? $table_detail->firstItem() + $loop->index : $vcount }}
                                                    </td>
                                                    @foreach ($table_header as $field)
                                                        @if ($field->list == '1' && $field->type != 'hidden')
                                                            @php
                                                                $string = $field->field;
                                                            @endphp
                                                            @if ($field->type == 'currency')
                                                                <td
                                                                    class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }} text-currency text-end">
                                                                    {{ $format->CurrencyFormat($detail->$string ?? 0, $field->decimals ?? 0, $field->sub ?: 'Rp.') }}
                                                                </td>
                                                            @elseif ($field->type == 'date' || $field->type == 'datetime')
                                                                <td
                                                                    class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                    {{ $format->DateFormat($detail->$string ?? '') }}
                                                                </td>
                                                            @elseif ($field->type == 'enum')
                                                                <td
                                                                    class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                    @if ($field->query != '')
                                                                        @php
                                                                            $data_query = DB::select($field->query);
                                                                        @endphp
                                                                        @foreach ($data_query as $q)
                                                                            <?php $sAsArray = array_values((array) $q); ?>
                                                                            {{ ($detail->$string ?? '') == $sAsArray[0] ? $sAsArray[1] : '' }}
                                                                        @endforeach
                                                                    @else
                                                                        {{ $detail->$string ?? '-' }}
                                                                    @endif
                                                                </td>
                                                            @elseif ($field->type == 'number')
                                                                <td
                                                                    class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }} text-number text-end">
                                                                    {{ $detail->$string ?? '-' }}
                                                                </td>
                                                            @elseif ($field->field == 'isactive')
                                                                <td
                                                                    class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                    <span
                                                                        class="badge badge-sm bg-gradient-{{ ($detail->$string ?? '1') == '1' ? 'success' : 'danger' }}">
                                                                        {{ ($detail->$string ?? '1') == '1' ? 'Aktif' : 'Tidak Aktif' }}
                                                                    </span>
                                                                </td>
                                                            @else
                                                                <td
                                                                    class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                    {{ $detail->$string ?? '-' }}
                                                                </td>
                                                            @endif
                                                        @endif
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @if (method_exists($table_detail, 'links'))
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            Data {{ $table_detail->firstItem() }} - {{ $table_detail->lastItem() }}
                                            dari {{ $table_detail->total() }} data.
                                        </div>
                                        <div>
                                            {{ $table_detail->appends(request()->query())->links('pagination::bootstrap-4') }}
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="row px-4 py-2">
                                <div class="col-lg">
                                    <div class="nav-wrapper" id="noted">
                                        @php
                                            $persenSimpanan = \App\Helpers\Koperasi\Constants\EnumValues::get('shu_simpanan');
                                            $persenBunga = \App\Helpers\Koperasi\Constants\EnumValues::get('shu_bunga');
                                        @endphp
                                        <code>Note : <i aria-hidden="true" style="color: #ffc2cd;"
                                                class="fas fa-circle"></i>
                                            Data not active | 
                                            <i class="fas fa-percentage text-success"></i> Persentase Simpanan: <strong>{{ $persenSimpanan }}%</strong> | 
                                            <i class="fas fa-percentage text-info"></i> Persentase Bunga: <strong>{{ $persenBunga }}%</strong>
                                        </code>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="row mx-1">
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <div class="mb-3">
                                    <i class="fas fa-table fa-3x text-muted"></i>
                                </div>
                                <h5 class="text-muted mb-2">Belum Ada Data Ditampilkan</h5>
                                <p class="text-muted mb-0">
                                    Klik tombol <strong>"Generate SHU"</strong> untuk membuat data baru atau
                                    menampilkan data yang sudah ada.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="modal fade" id="generateModal" tabindex="-1" aria-labelledby="generateModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ URL::to($url_menu) }}" id="generate-form">
                    @csrf
                    <input type="hidden" name="generate_action" value="1">

                    <div class="modal-header">
                        <h5 class="modal-title" id="generateModalLabel">Generate SHU</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="form-control-label">Tahun <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="tahun" min="2020"
                                max="{{ date('Y') + 5 }}" value="{{ date('Y') }}" required>
                            <small class="text-muted">Generate SHU untuk seluruh tahun. Sistem akan menghitung akumulasi
                                simpanan dan bunga sepanjang tahun tersebut</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>
                            Generate SHU
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@if ($jsmenu == '1')
    @if (view()->exists("js.{$dmenu}"))
        @push('addjs')
            <script>
                // Pass data to JavaScript BEFORE KOP403 loads
                @if(session('confirm_regenerate'))
                    window.shuNeedsConfirm = true;
                    window.shuConfirmData = {
                        tahun: '{{ session("tahun") }}',
                        existingCount: {{ session("existing_count") }}
                    };
                @else
                    window.shuNeedsConfirm = false;
                @endif
                
                window.shuShowData = {{ $show_data ? 'true' : 'false' }};
                window.shuDmenu = '{{ $dmenu }}';
            </script>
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
