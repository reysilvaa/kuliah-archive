@if (isset($report_data) && (is_countable($report_data) ? count($report_data) > 0 : !empty($report_data)))
    @php

        $allData =
            $report_data instanceof \Illuminate\Pagination\LengthAwarePaginator
                ? collect($report_data->items())
                : collect($report_data);

        $totalNominal = isset($report_totals['total_nominal'])
            ? $report_totals['total_nominal']
            : $allData->sum('nominal');
        $totalDebit = isset($report_totals['total_debit'])
            ? $report_totals['total_debit']
            : $allData->where('type', 'debit')->sum('nominal');
        $totalKredit = isset($report_totals['total_kredit'])
            ? $report_totals['total_kredit']
            : $allData->where('type', 'kredit')->sum('nominal');
        $totalCount = isset($report_totals['total_count']) ? $report_totals['total_count'] : $allData->count();
        $saldo = $totalDebit - $totalKredit;

        $currentPageData =
            $report_data instanceof \Illuminate\Pagination\LengthAwarePaginator ? $report_data->items() : $report_data;
        $currentPage =
            $report_data instanceof \Illuminate\Pagination\LengthAwarePaginator ? $report_data->currentPage() : 1;
        $perPage =
            $report_data instanceof \Illuminate\Pagination\LengthAwarePaginator
                ? $report_data->perPage()
                : count($currentPageData);
        $startIndex = ($currentPage - 1) * $perPage;
    @endphp

    <div class="table-responsive">
        <table class="table display" id="list_{{ $dmenu }}">
            <thead class="thead-light" style="background-color: #00b7bd4f;">
                <tr>
                    <th>No</th>
                    @foreach ($table_header as $header)
                        <th>{{ $header->alias }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($currentPageData as $index => $item)
                    <tr>
                        <td class="text-sm font-weight-bold">{{ $startIndex + $index + 1 }}</td>
                        @foreach ($table_header as $field)
                            @php
                                $fieldName = $field->field;
                                $value = is_array($item) ? $item[$fieldName] ?? null : $item->$fieldName ?? null;
                            @endphp
                            @if ($field->type == 'currency')
                                <td class="text-sm font-weight-bold text-info text-end text-currency">
                                    {{ $format->CurrencyFormat($value ?? 0, $field->decimals ?? 0, $field->sub ?: 'Rp.') }}
                                </td>
                            @elseif ($field->type == 'date')
                                <td class="text-sm">
                                    {{ $value ? date('d/m/Y', strtotime($value)) : '-' }}
                                </td>
                            @elseif ($field->type == 'datetime')
                                <td class="text-sm">
                                    {{ $value ? date('d/m/Y H:i', strtotime($value)) : '-' }}
                                </td>
                            @elseif ($field->type == 'number')
                                <td class="text-sm text-center">
                                    {{ number_format($value ?? 0, $field->decimals ?? 0) }}
                                </td>
                            @else
                                <td class="text-sm">{{ $value ?? '-' }}</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot style="background-color: #f8f9fa; border-top: 2px solid #dee2e6;">
                <tr>
                    <th class="text-sm font-weight-bold text-dark">Total</th>
                    @foreach ($table_header as $field)
                        @php
                            $fieldName = $field->field;
                            $totalValue = null;

                            if ($fieldName == 'type') {
                                $totalValue = number_format($totalCount, 0, ',', '.') . ' Transaksi';
                            } elseif ($fieldName == 'nominal') {
                                $totalValue = $format->CurrencyFormat($totalNominal);
                            } elseif ($fieldName == 'keterangan') {
                                $totalValue =
                                    'Debit: ' .
                                    $format->CurrencyFormat($totalDebit) .
                                    ' | Kredit: ' .
                                    $format->CurrencyFormat($totalKredit);
                            } elseif ($fieldName == 'created_at_formatted') {
                                $totalValue = 'Saldo: ' . $format->CurrencyFormat($saldo);
                            } else {
                                $totalValue = '-';
                            }
                        @endphp
                        <th
                            class="text-sm font-weight-bold {{ in_array($fieldName, ['nominal']) ? 'text-end' : '' }} text-dark">
                            {!! $totalValue !!}
                        </th>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="mt-3">
        @if (method_exists($report_data, 'firstItem'))
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    Data {{ $report_data->firstItem() }} - {{ $report_data->lastItem() }}
                    dari {{ $report_data->total() }} data.
                </div>
                <div>
                    {{ $report_data->appends(request()->query())->links('pagination::bootstrap-4') }}
                </div>
            </div>
        @else
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    Total {{ is_countable($report_data) ? count($report_data) : 0 }} data.
                </div>
            </div>
        @endif
    </div>
@else
    @push('js')
        <script>
            $(document).ready(function() {
                Swal.error('Belum Ada Data Laporan!', 'Tidak ada data yang ditemukan.').then(() => {
                    window.location.href = '{{ URL::to($url_menu_dashboard) }}';
                });
            });
        </script>
    @endpush
@endif

@if (isset($applied_filters) && !empty($applied_filters))
    <div class="mt-4">
        <h6 class="text-sm font-weight-bold mb-2">Filter yang Diterapkan:</h6>
        <div class="row">
            @foreach ($applied_filters as $key => $value)
                <div class="col-md-6 mb-2">
                    <span class="badge badge-secondary">
                        {{ ucfirst(str_replace('_', ' ', $key)) }}: {{ $value }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>
@endif
