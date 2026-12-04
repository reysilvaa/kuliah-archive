@extends('layouts.app', ['class' => 'g-sidenav-show bg-gray-100'])

@section('content')
    @include('layouts.navbars.auth.topnav', ['title' => ''])

    <div class="container-fluid py-4">
        @php
            $hasFilterApplied = request('type') || request('use_date_range') || request('start_date') || request('end_date');

            if ($hasFilterApplied && request('use_date_range') && $start_date && $end_date) {
                $periodLabel = date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date));
            } elseif ($hasFilterApplied && !request('use_date_range')) {
                $periodLabel = 'Semua Periode';
            } else {
                $periodLabel = 'Bulan ' . \Carbon\Carbon::now()->translatedFormat('F Y');
            }
        @endphp

        <div class="row mb-4">
            <div class="col-xl-3 col-lg-3 col-md-6 col-sm-12 mb-xl-0 mb-4">
                <div class="card h-100">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-4 text-start">
                                <div class="icon icon-shape bg-success shadow text-center border-radius-md">
                                    <i class="fas fa-arrow-up text-lg opacity-10"></i>
                                </div>
                            </div>
                            <div class="col-8">
                                <div class="numbers text-end">
                                    <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Debit</p>
                                    <h5 class="font-weight-bolder mb-0">
                                        {{ $format->CurrencyFormat($stats['debit_bulan_ini'] ?? 0) }}
                                    </h5>
                                    <p class="text-xs text-secondary mb-0">{{ $periodLabel }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-lg-3 col-md-6 col-sm-12 mb-xl-0 mb-4">
                <div class="card h-100">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-4 text-start">
                                <div class="icon icon-shape bg-danger shadow text-center border-radius-md">
                                    <i class="fas fa-arrow-down text-lg opacity-10"></i>
                                </div>
                            </div>
                            <div class="col-8">
                                <div class="numbers text-end">
                                    <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Kredit</p>
                                    <h5 class="font-weight-bolder mb-0">
                                        {{ $format->CurrencyFormat($stats['kredit_bulan_ini'] ?? 0) }}
                                    </h5>
                                    <p class="text-xs text-secondary mb-0">{{ $periodLabel }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-lg-3 col-md-6 col-sm-12 mb-xl-0 mb-4">
                <div class="card h-100">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-4 text-start">
                                <div class="icon icon-shape bg-info shadow text-center border-radius-md">
                                    <i class="fas fa-balance-scale text-lg opacity-10"></i>
                                </div>
                            </div>
                            <div class="col-8">
                                <div class="numbers text-end">
                                    <p class="text-sm mb-0 text-capitalize font-weight-bold">Saldo Saat Ini</p>
                                    <h5 class="font-weight-bolder mb-0">
                                        {{ $format->CurrencyFormat($stats['saldo_saat_ini'] ?? 0) }}
                                    </h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-lg-3 col-md-6 col-sm-12">
                <div class="card h-100">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-4 text-start">
                                <div class="icon icon-shape bg-warning shadow text-center border-radius-md">
                                    <i class="fas fa-box text-lg opacity-10"></i>
                                </div>
                            </div>
                            <div class="col-8">
                                <div class="numbers text-end">
                                    <p class="text-sm mb-0 text-capitalize font-weight-bold">Paket Tersedia</p>
                                    <h5 class="font-weight-bolder mb-0">{{ $stats['paket_tersedia'] ?? 0 }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="container-fluid">
            <div class="row">
                <div class="col-md-14">
                    <div class="row mx-1">
                        <div class="card">
                            <div class="row">
                                <div class="col">
                                </div>
                            </div>
                            <hr class="horizontal dark mt-0">
                            <div class="row px-4 py-2">
                                <div class="col-lg-6">
                                    <div class="nav-wrapper">
                                        @if ($authorize->add == '1')
                                            <a href="{{ url($url_menu . '/add') }}" class="btn btn-primary btn-sm">
                                                <i class="fas fa-plus"></i>&nbsp;&nbsp;Tambah Data
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="d-flex justify-content-end gap-2">
                                        {{-- Filter Button --}}
                                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#filterModal">
                                            <i class="fas fa-filter"></i> Filter Data
                                        </button>

                                        {{-- Reset Filter Button --}}
                                        @if(request('type') || request('use_date_range') || request('start_date') || request('end_date'))
                                            <a href="{{ url($url_menu) }}" class="btn btn-secondary btn-sm">
                                                <i class="fas fa-times"></i> Reset
                                            </a>
                                        @endif
                                    </div>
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
                                                <tr>
                                                    <td class="text-sm font-weight-normal">
                                                        <div class="btn-group">
                                                            <button class="btn btn-primary btn-sm mb-0 px-3" type="button"
                                                                title="Lihat Detail"
                                                                onclick="window.location='{{ url($url_menu . '/show/' . encrypt($item->{$table_primary[0]->field})) }}'">
                                                                <i class="fas fa-eye"> </i><span class="font-weight-bold">
                                                                    Detail</span>
                                                            </button>

                                                            <button type="button"
                                                                class="btn btn-sm btn-primary mb-0 px-3 dropdown-toggle dropdown-toggle-split"
                                                                data-bs-toggle="dropdown" aria-expanded="false">
                                                                <span class="visually-hidden">Toggle Dropdown</span>
                                                            </button>
                                                            <ul class="dropdown-menu">
                                                                @if ($authorize->edit == '1')
                                                                    <li>
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-warning mx-2 mb-0 w-90"
                                                                            onclick="window.location='{{ url($url_menu . '/edit/' . encrypt($item->{$table_primary[0]->field})) }}'">
                                                                            <i class="fas fa-edit"></i><span
                                                                                class="font-weight-bold"> Edit</span>
                                                                        </button>
                                                                    </li>
                                                                @endif
                                                                @if ($authorize->delete == '1')
                                                                    <li>
                                                                        <hr class="dropdown-divider">
                                                                    </li>
                                                                    <li>
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-danger mx-2 mb-0 w-90"
                                                                            onclick="confirmDeleteDebitKredit('{{ encrypt($item->{$table_primary[0]->field}) }}', '{{ date('d/m/Y', strtotime($item->tanggal)) }}', '{{ $item->type }}', {{ $item->nominal }})">
                                                                            <i class="fas fa-trash"></i><span
                                                                                class="font-weight-bold"> Hapus</span>
                                                                        </button>
                                                                    </li>
                                                                @endif
                                                            </ul>
                                                        </div>
                                                    </td>
                                                    <td>{{ $list->firstItem() + $loop->index }}</td>
                                                    @foreach ($table_header as $header)
                                                        @if ($header->list == '1' && $header->type != 'hidden')
                                                            <td
                                                                class="text-sm font-weight-normal
                                                                                {{ $header->type == 'currency' ? 'text-end text-currency' : '' }}">
                                                                @if ($header->type == 'date')
                                                                    {{ $item->{$header->field} ? date('d/m/Y', strtotime($item->{$header->field})) : '-' }}
                                                                @elseif ($header->type == 'currency')
                                                                    {{ $format->CurrencyFormat($item->{$header->field}) }}
                                                                @elseif ($header->type == 'enum' && $header->field == 'type')
                                                                    @php
                                                                        $type_config = match ($item->{$header->field}) {
                                                                            'debit' => [
                                                                                'class' =>
                                                                                    'badge bg-success text-white',
                                                                                'icon' => 'fas fa-arrow-up',
                                                                            ],
                                                                            'kredit' => [
                                                                                'class' => 'badge bg-danger text-white',
                                                                                'icon' => 'fas fa-arrow-down',
                                                                            ],
                                                                            default => [
                                                                                'class' =>
                                                                                    'badge bg-secondary text-white',
                                                                                'icon' => 'fas fa-question',
                                                                            ],
                                                                        };
                                                                    @endphp
                                                                    <span class="{{ $type_config['class'] }}">
                                                                        <i class="{{ $type_config['icon'] }} me-1"></i>
                                                                        {{ ucfirst($item->{$header->field}) }}
                                                                    </span>
                                                                @elseif ($header->field == 'isactive')
                                                                    @php
                                                                        $status_config = match (
                                                                        $item->{$header->field}
                                                                        ) {
                                                                            '1' => [
                                                                                'class' =>
                                                                                    'badge bg-success text-white',
                                                                                'icon' => 'fas fa-check-circle',
                                                                            ],
                                                                            '0' => [
                                                                                'class' =>
                                                                                    'badge bg-secondary text-white',
                                                                                'icon' => 'fas fa-times-circle',
                                                                            ],
                                                                            default => [
                                                                                'class' =>
                                                                                    'badge bg-secondary text-white',
                                                                                'icon' => 'fas fa-question',
                                                                            ],
                                                                        };
                                                                    @endphp
                                                                    <span class="{{ $status_config['class'] }}">
                                                                        <i class="{{ $status_config['icon'] }} me-1"></i>
                                                                        {{ $item->{$header->field} == '1' ? 'Aktif' : 'Non-Aktif' }}
                                                                    </span>
                                                                @elseif ($header->type == 'text')
                                                                    {{ Str::limit($item->{$header->field}, 30) }}
                                                                @else
                                                                    {{ $item->{$header->field} }}
                                                                @endif
                                                            </td>
                                                        @endif
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            Data {{ $list->firstItem() }} - {{ $list->lastItem() }}
                                            dari {{ $list->total() }} data.
                                        </div>
                                        <div>
                                            {{ $list->appends(request()->query())->links('pagination::bootstrap-4') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row px-4 py-2">
                                <div class="col-lg">
                                    <div class="nav-wrapper" id="noted"><code>Note: Data transaksi debit dan kredit
                                                koperasi dengan filter tipe transaksi dan rentang tanggal</code>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Modal --}}
    <div class="modal fade" id="filterModal" tabindex="-1" aria-labelledby="filterModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="filterModalLabel">
                        <i class="fas fa-filter me-2"></i>Filter Data Transaksi
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="GET" action="{{ url($url_menu) }}" id="filterForm">
                    <div class="modal-body">
                        <div class="row">
                            {{-- Type Filter --}}
                            <div class="col-md-12 mb-3">
                                <label for="type" class="form-label">
                                    <i class="fas fa-tags me-1"></i>Tipe Transaksi
                                </label>
                                <select name="type" id="type" class="form-select">
                                    <option value="">-- Pilih Tipe Transaksi --</option>
                                    @foreach ($type_options as $value => $label)
                                        <option value="{{ $value }}" {{ $selected_type == $value ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Date Range Checkbox --}}
                            <div class="col-md-12 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="use_date_range"
                                        id="use_date_range" value="1" {{ request('use_date_range') || ($start_date && $end_date) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="use_date_range">
                                        <i class="fas fa-calendar-check me-1"></i>Gunakan Rentang Tanggal
                                    </label>
                                </div>
                            </div>

                            {{-- Date Range (hidden by default, shown when checkbox is checked) --}}
                            <div class="col-md-6 mb-3" id="date_range_container"
                                style="display: {{ request('use_date_range') || ($start_date && $end_date) ? 'block' : 'none' }};">
                                <label for="start_date" class="form-label">
                                    <i class="fas fa-calendar-alt me-1"></i>Tanggal Mulai
                                </label>
                                <input type="date" name="start_date" id="start_date" class="form-control"
                                    value="{{ $start_date }}">
                            </div>

                            <div class="col-md-6 mb-3" id="date_range_container_end"
                                style="display: {{ request('use_date_range') || ($start_date && $end_date) ? 'block' : 'none' }};">
                                <label for="end_date" class="form-label">
                                    <i class="fas fa-calendar-alt me-1"></i>Tanggal Akhir
                                </label>
                                <input type="date" name="end_date" id="end_date" class="form-control"
                                    value="{{ $end_date }}">
                            </div>

                            {{-- Current Filter Info --}}
                            @if(request('type') || request('use_date_range') || request('start_date') || request('end_date'))
                                <div class="col-md-12">
                                    <div class="alert alert-info">
                                        <strong><i class="fas fa-info-circle me-1"></i>Filter Aktif:</strong>
                                        <ul class="mb-0 mt-2">
                                            @if(request('type'))
                                                <li>Tipe: <strong>{{ $type_options[request('type')] ?? 'Unknown' }}</strong></li>
                                            @endif
                                            @if(request('use_date_range') && request('start_date') && request('end_date'))
                                                <li>Rentang Tanggal:
                                                    <strong>{{ date('d/m/Y', strtotime(request('start_date'))) }}</strong> s/d
                                                    <strong>{{ date('d/m/Y', strtotime(request('end_date'))) }}</strong></li>
                                            @elseif(request('type') && !request('use_date_range'))
                                                <li>Rentang Tanggal: <strong>Semua Periode</strong></li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Batal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i>Terapkan Filter
                        </button>
                    </div>

                    @if (request('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    @endif
                </form>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        // Toggle date range fields visibility based on checkbox
        $(document).ready(function () {
            // Handle checkbox change
            $('#use_date_range').on('change', function () {
                if ($(this).is(':checked')) {
                    $('#date_range_container').show();
                    $('#date_range_container_end').show();
                } else {
                    $('#date_range_container').hide();
                    $('#date_range_container_end').hide();
                    // Clear date inputs when unchecked
                    $('#start_date').val('');
                    $('#end_date').val('');
                }
            });
        });

        let columnAbjad = '';
        $(document).ready(function () {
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

        $('#list_{{ $dmenu }}').DataTable({
            "language": {
                "search": "Cari :",
                "lengthMenu": "Tampilkan _MENU_ baris",
                "zeroRecords": "Maaf - Data tidak ada",
                "info": "Data _START_ - _END_ dari _TOTAL_",
                "infoEmpty": "Tidak ada data",
                "infoFiltered": "(pencarian dari _MAX_ data)"
            },
            paging: false,
            info: false,
            searching: true,
            responsive: true,
            dom: '<"row d-flex justify-content-between align-items-center"<"col-lg-12 d-flex justify-content-between align-items-center"Bf>>rtip',
            columnDefs: [{
                orderable: false,
                targets: [0, 1]
            }],
            order: [
                [3, 'desc']
            ],
            buttons: @include('components.export.datatable-buttons')
        });

        $('.dt-button').addClass('btn btn-secondary');
        $('.dt-button').removeClass('dt-button');



        window.debitKreditUtils = {
            showSuccessMessage: window.showSuccessMessage,
            showErrorMessage: window.showErrorMessage,
            showWarningMessage: window.showWarningMessage
        };

    </script>
@endpush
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