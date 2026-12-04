@if (isset($report_data) && (is_countable($report_data) ? count($report_data) > 0 : !empty($report_data)))
    @php

        $allData =
            $report_data instanceof \Illuminate\Pagination\LengthAwarePaginator
                ? collect($report_data->items())
                : collect($report_data);

        $totalSimpanan = isset($report_totals['total_simpanan'])
            ? $report_totals['total_simpanan']
            : $allData->sum('simpanan_total');
        $totalBunga = isset($report_totals['total_bunga'])
            ? $report_totals['total_bunga']
            : $allData->sum('bunga_total');
        $totalHasilSimpanan = isset($report_totals['total_hasil_simpanan'])
            ? $report_totals['total_hasil_simpanan']
            : $allData->sum('hasil_persen_simpanan');
        $totalHasilBunga = isset($report_totals['total_hasil_bunga'])
            ? $report_totals['total_hasil_bunga']
            : $allData->sum('hasil_persen_bunga');
        $totalShu = isset($report_totals['total_shu']) ? $report_totals['total_shu'] : $allData->sum('total_shu');
        $totalCount = isset($report_totals['total_count']) ? $report_totals['total_count'] : $allData->count();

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

                            if ($fieldName == 'nama_lengkap') {
                                $totalValue = number_format($totalCount, 0, ',', '.') . ' Anggota';
                            } elseif ($fieldName == 'simpanan_total') {
                                $totalValue = $format->CurrencyFormat($totalSimpanan);
                            } elseif ($fieldName == 'bunga_total') {
                                $totalValue = $format->CurrencyFormat($totalBunga);
                            } elseif ($fieldName == 'hasil_persen_simpanan') {
                                $totalValue = $format->CurrencyFormat($totalHasilSimpanan);
                            } elseif ($fieldName == 'hasil_persen_bunga') {
                                $totalValue = $format->CurrencyFormat($totalHasilBunga);
                            } elseif ($fieldName == 'total_shu') {
                                $totalValue = $format->CurrencyFormat($totalShu);
                            } else {
                                $totalValue = '-';
                            }
                        @endphp
                        <th
                            class="text-sm font-weight-bold {{ in_array($fieldName, ['simpanan_total', 'bunga_total', 'hasil_persen_simpanan', 'hasil_persen_bunga', 'total_shu']) ? 'text-end' : '' }} text-dark">
                            {{ $totalValue }}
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
