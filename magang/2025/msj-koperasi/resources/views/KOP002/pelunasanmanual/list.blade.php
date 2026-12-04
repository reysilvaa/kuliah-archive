@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => ''])

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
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
                            <!-- <div class="col-lg-6">
                                <div class="nav-wrapper">
                                    @if (isset($authorize) && $authorize->add == '1')
                                        <a href="{{ url($url_menu . '/add') }}" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus"></i>&nbsp;&nbsp;Tambah Data
                                        </a>
                                    @endif
                                </div>
                            </div> -->
                            <div class="col-lg-6 text-end">
                            </div>
                        </div>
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
                                        @foreach ($list as $item)
                                            @php
                                                $vcount = $loop->iteration;
                                                $primary =
                                                    isset($table_primary) && count($table_primary) > 0
                                                        ? $table_primary[0]->field
                                                        : 'nomor_pinjaman';
                                                
                                                // Determine row background color based on pelunasan status
                                                $rowStyle = '';
                                                if (isset($item->status_pelunasan)) {
                                                    if ($item->status_pelunasan == 'approve') {
                                                        $rowStyle = 'background-color:#d4edda;'; // Green for approved
                                                    } elseif ($item->status_pelunasan == 'rejected') {
                                                        $rowStyle = 'background-color:#f8d7da;'; // Red for rejected
                                                    }
                                                    // Pending remains default (white)
                                                } elseif (isset($item->isactive) && $item->isactive == '0') {
                                                    $rowStyle = 'background-color:#ffe9ed;'; // Inactive fallback
                                                }
                                            @endphp
                                            <tr style="{{ $rowStyle }}">
                                                <td class="text-sm font-weight-normal">
                                                    <div class="btn-group">
                                                        <button class="btn btn-primary btn-sm mb-0 px-3" type="button"
                                                            title="View Data"
                                                            onclick="window.location='{{ url($url_menu . '/show/' . encrypt($item->{$primary})) }}'">
                                                            <i class="fas fa-eye"> </i><span class="font-weight-bold"> Detail
                                                        </button>
                                                    </div>
                                                </td>
                                                <td>{{ method_exists($list, 'firstItem') ? $list->firstItem() + $loop->index : $vcount }}
                                                </td>
                                                @foreach ($table_header as $field)
                                                    @if ($field->list == '1' && $field->type != 'hidden')
                                                        @php
                                                            $string = $field->field;
                                                        @endphp
                                                        @if ($field->type == 'currency')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }} text-currency text-end">
                                                                {{ $format->CurrencyFormat($item->$string ?? 0, $field->decimals ?? 0, $field->sub ?: 'Rp.') }}
                                                            </td>
                                                        @elseif ($field->type == 'date' || $field->type == 'datetime')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                {{ $format->DateFormat($item->$string ?? '') }}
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
                                                                        {{ ($item->$string ?? '') == $sAsArray[0] ? $sAsArray[1] : '' }}
                                                                    @endforeach
                                                                @else
                                                                    {{ $item->$string ?? '-' }}
                                                                @endif
                                                            </td>
                                                        @elseif ($field->type == 'number')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }} text-number text-end">
                                                                {{ $item->$string ?? '-' }}
                                                            </td>
                                                        @elseif ($field->field == 'isactive')
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                <span
                                                                    class="badge badge-sm bg-gradient-{{ ($item->$string ?? '1') == '1' ? 'success' : 'danger' }}">
                                                                    {{ ($item->$string ?? '1') == '1' ? 'Aktif' : 'Tidak Aktif' }}
                                                                </span>
                                                            </td>
                                                        @else
                                                            <td
                                                                class="text-sm font-weight-{{ $field->primary == '1' ? 'bold text-dark' : 'normal' }}">
                                                                {{ $item->$string ?? '-' }}
                                                            </td>
                                                        @endif
                                                    @endif
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if (method_exists($list, 'firstItem'))
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        Data {{ $list->firstItem() }} - {{ $list->lastItem() }}
                                        dari {{ $list->total() }} data.
                                    </div>
                                    <div>
                                        {{ $list->appends(request()->query())->links('pagination::bootstrap-4') }}
                                    </div>
                                </div>
                            @else
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        Total {{ $list->count() }} data.
                                    </div>
                                </div>
                            @endif
                        </div>
                        <div class="row px-4 py-2">
                            <div class="col-lg">
                                <div class="nav-wrapper" id="noted">
                                    <code>
                                        Note :
                                        <i aria-hidden="true" style="color: #28a745;" class="fas fa-circle"></i> Pelunasan Disetujui &nbsp;&nbsp;
                                        <i aria-hidden="true" style="color: #dc3545;" class="fas fa-circle"></i> Pelunasan Ditolak
                                    </code>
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
                @include('js.' . $dmenu);
            @endpush
        @else
            @push('addjs')
                <script>
                    Swal.error('JS Not Found!!', 'Please Create File JS');
                </script>
            @endpush
        @endif
    @endif
@endsection
