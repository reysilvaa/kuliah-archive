@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => ''])

    <div class="container-fluid py-4">
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Generate Periode Pencairan</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ url($url_menu) }}" id="form-generate-periode">
                                @csrf
                                <div class="mb-3">
                                    <label for="tahun" class="form-label">Tahun</label>
                                    <input type="number" class="form-control @error('tahun') is-invalid @enderror"
                                        id="tahun" name="tahun" value="{{ old('tahun', date('Y')) }}" required
                                        onkeypress="return event.keyCode !== 13;">
                                    @error('tahun')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">
                                        Akan membuat 12 periode (Januari - Desember) untuk tahun yang dipilih
                                    </small>
                                </div>
                                <button type="submit" class="btn btn-primary" id="generate-btn">
                                    <i class="fas fa-plus me-2"></i>Generate Periode
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="row mx-1">
                        <div class="card">
                            <div class="row">
                                <div class="card-header col-md-auto">
                                    <h5 class="mb-0">{{ $title_menu }}</h5>
                                </div>
                                <div class="col">
                                    <div class="px-4 pt-2">
                                    </div>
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
                                                    <th>{{ $header->alias }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($table_detail as $detail)
                                                @php
                                                    $primary = '';
                                                    foreach ($table_primary as $p) {
                                                        $primary == ''
                                                            ? ($primary = $detail->{$p->field})
                                                            : ($primary = $primary . ':' . $detail->{$p->field});
                                                    }
                                                    $vcount = $loop->iteration;
                                                @endphp
                                                <tr class="{{ $detail->isactive == '0' ? 'not even' : '' }}"
                                                    style="{{ $detail->isactive == '0' ? 'background-color:#ffe9ed;' : '' }}">
                                                    <td class="text-sm font-weight-normal sorting_1">
                                                        <div class="btn-group">
                                                            <button class="btn btn-primary btn-sm mb-0 px-3" type="button"
                                                                title="View Data"
                                                                onclick="window.location='{{ url($url_menu . '/show/' . encrypt($primary)) }}'">
                                                                <i class="fas fa-eye" aria-hidden="true"> </i><span
                                                                    class="font-weight-bold"> View</span>
                                                            </button>

                                                            @if ($authorize->edit == '1' || $authorize->delete == '1')
                                                                <button type="button"
                                                                    class="btn btn-sm btn-primary mb-0 px-3 dropdown-toggle dropdown-toggle-split"
                                                                    data-bs-toggle="dropdown" aria-expanded="false">
                                                                    <span class="visually-hidden">Toggle Dropdown</span>
                                                                </button>
                                                                <ul class="dropdown-menu">
                                                                    
                                                                    @if ($authorize->edit == '1' && $detail->isactive == 1)
                                                                        <li>
                                                                            <hr class="dropdown-divider">
                                                                        </li>
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-warning mx-2 mb-0 w-90"
                                                                            title="Edit Data"
                                                                            onclick="window.location='{{ url($url_menu . '/edit/' . encrypt($primary)) }}'">
                                                                            <i class="fas fa-edit"></i><span
                                                                                class="font-weight-bold"> Edit</span>
                                                                        </button>
                                                                    @endif

                                                                    
                                                                    @if ($authorize->delete == '1')
                                                                        <form
                                                                            action="{{ url($url_menu . '/' . encrypt($primary)) }}"
                                                                            method="POST" style="display: inline">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <li>
                                                                                <hr class="dropdown-divider">
                                                                            </li>
                                                                            <button type="submit"
                                                                                class="btn btn-sm btn-{{ $detail->isactive == '0' ? 'success' : 'danger' }} mx-2 mb-0 w-90"
                                                                                title="{{ $detail->isactive == '0' ? 'Buka' : 'Tutup' }} Data"
                                                                                onclick="return deleteData(event, '{{ $detail->id }}','{{ $detail->isactive == '0' ? 'Aktifkan' : 'Non Aktifkan' }}')">
                                                                                <i class="fas fa-random"
                                                                                    aria-hidden="true"></i><span
                                                                                    class="font-weight-bold">
                                                                                    {{ $detail->isactive == '0' ? 'Buka' : 'Tutup' }}</span>
                                                                            </button>
                                                                        </form>
                                                                    @endif
                                                                    <li>
                                                                        <hr class="dropdown-divider">
                                                                    </li>
                                                                </ul>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td>{{ $loop->iteration }}</td>
                                                    @foreach ($table_header as $field)
                                                        @php
                                                            $string = $field->field;
                                                        @endphp
                                                        @if ($field->field == 'periode_pencairan')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                <span class="badge bg-primary text-white">
                                                                    {{ $detail->periode_pencairan }}
                                                                </span>
                                                                @if (isset($detail->formatted_periode))
                                                                    <br>
                                                                    <small
                                                                        class="text-muted">{{ $detail->formatted_periode }}</small>
                                                                @endif
                                                            </td>
                                                        @elseif ($field->field == 'isactive')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                <span
                                                                    class="badge badge-sm bg-{{ $detail->isactive == '1' ? 'success' : 'danger' }}">
                                                                    {{ $detail->isactive == '1' ? 'Buka' : 'Tutup' }}
                                                                </span>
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
                                                                        {{ $detail->$string == $sAsArray[0] ? $sAsArray[1] : '' }}
                                                                    @endforeach
                                                                @endif
                                                            </td>
                                                        @elseif ($field->type == 'date')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                {{ $detail->$string ? $format->DateFormat($detail->$string, 'd/m/Y') : '-' }}
                                                            </td>
                                                        @elseif ($field->type == 'number')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }} text-number text-end">
                                                                {{ $detail->$string }}
                                                            </td>
                                                        @else
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                {{ $detail->$string ?: '-' }}
                                                            </td>
                                                        @endif
                                                    @endforeach
                                                </tr>
                                            @endforeach

                                            @if ($table_detail->isEmpty())
                                                <tr>
                                                    <td colspan="{{ $table_header->where('list', '1')->count() + 2 }}"
                                                        class="text-center py-4">
                                                        <div class="d-flex flex-column align-items-center">
                                                            <i class="fas fa-calendar-times fa-3x text-secondary mb-3"></i>
                                                            <h6 class="text-secondary">Belum ada periode pencairan</h6>
                                                            <p class="text-xs text-secondary mb-0">Gunakan form di atas
                                                                untuk generate periode</p>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="row px-4 py-2">
                                <div class="col-lg">
                                    <div class="nav-wrapper" id="noted">
                                        <code>Note : <i aria-hidden="true" style="color: #ffc2cd;"
                                                class="fas fa-circle"></i> Data not active</code>
                                    </div>
                                </div>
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

@push('js')
    <script>
        let columnAbjad = '';

        
        if (!$.fn.DataTable.isDataTable('#list_{{ $dmenu }}')) {
            $('#list_{{ $dmenu }}').DataTable({
            paging: true,
            pageLength: 12,
            lengthChange: false,
            info: true,
            searching: true,
            responsive: true,
            language: {
                search: "Cari:",
                zeroRecords: "Maaf - Data tidak ada",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Tidak ada data",
                infoFiltered: "(pencarian dari _MAX_ data)",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                }
            },
            dom: '<"row"<"col-sm-12 col-md-6"B><"col-sm-12 col-md-6"f>>rtip',
            buttons: @include('components.export.datatable-buttons')
            });
        }

        $(document).ready(function() {
            let numColumns = $('#list_{{ $dmenu }}').DataTable().columns().count();
            let columnNames = '';
            for (let index = 0; index < numColumns; index++) {
                columnNames = $('#list_{{ $dmenu }}').DataTable().columns(index).header()[0].textContent;
                if (columnNames == 'Status' || columnNames == 'status') {
                    columnAbjad = String.fromCharCode(65 + index);
                }
            }
            
            if ($('*').hasClass('not')) {
                $('#noted').html(`<code>Note : <i aria-hidden="true" style="color: #ffc2cd;"
                class="fas fa-circle"></i> Data not active </code>`)
            }
        });

        
        $('.dt-button').addClass('btn btn-secondary');
        $('.dt-button').removeClass('dt-button');
        
    </script>
@endpush
