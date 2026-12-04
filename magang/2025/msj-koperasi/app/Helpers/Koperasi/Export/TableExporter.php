<?php

namespace App\Helpers\Koperasi\Export;

use App\Helpers\Format_Helper;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TableExporter
{
    protected Format_Helper $format;

    public function __construct()
    {
        $this->format = new Format_Helper;
    }

    public function exportToExcel(array $tableHeaders, $tableDetails, string $title, array $totals = []): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($title, 0, 31));

        $column = 'A';
        $row = 1;

        $sheet->setCellValue('A'.$row, $title);
        $headerEndColumn = chr(ord('A') + count($tableHeaders));
        $sheet->mergeCells('A'.$row.':'.$headerEndColumn.$row);
        $sheet->getStyle('A'.$row)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 16,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '00b7bd'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(30);
        $row++;

        $sheet->setCellValue('A'.$row, 'Dicetak pada: '.date('d/m/Y H:i:s'));
        $sheet->mergeCells('A'.$row.':'.$headerEndColumn.$row);
        $sheet->getStyle('A'.$row)->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '666666']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        ]);
        $row++;

        $row++;
        $headerRow = $row;

        $sheet->setCellValue('A'.$row, 'No');
        $sheet->getColumnDimension('A')->setWidth(8);
        $column = 'B';

        foreach ($tableHeaders as $header) {
            $sheet->setCellValue($column.$row, $header->alias);
            $sheet->getColumnDimension($column)->setAutoSize(true);
            $column++;
        }

        $sheet->getStyle('A'.$headerRow.':'.$headerEndColumn.$headerRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '00b7bd'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['rgb' => '008f94'],
                ],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(25);

        $row++;
        $no = 1;
        $dataStartRow = $row;

        foreach ($tableDetails as $detail) {
            $isEvenRow = ($no % 2 == 0);

            $sheet->setCellValue('A'.$row, $no++);
            $column = 'B';

            foreach ($tableHeaders as $field) {
                $value = $this->formatCellValue($detail, $field);
                $sheet->setCellValue($column.$row, $value);

                if ($column == 'A') {
                    $sheet->getStyle($column.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $column++;
            }

            $fillColor = 'FFFFFF';
            if (isset($detail->isactive) && $detail->isactive == '0') {
                $fillColor = 'ffe9ed';
            } elseif ($isEvenRow) {
                $fillColor = 'f8f9fa';
            }

            $sheet->getStyle('A'.$row.':'.$headerEndColumn.$row)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $fillColor],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        $lastRow = $row - 1;

        $sheet->getStyle('A'.$headerRow.':'.$headerEndColumn.$lastRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC'],
                ],
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['rgb' => '00b7bd'],
                ],
            ],
        ]);

        $row++;

        if (! empty($totals)) {
            $sheet->setCellValue('A'.$row, 'Total');
            $column = 'B';
            $totalLabelColumns = [];

            foreach ($tableHeaders as $index => $field) {
                $fieldName = $field->field ?? '';
                $totalValue = '';

                switch ($fieldName) {
                    case 'periode':
                    case 'periode_formatted':
                    case 'tanggal_formatted':
                    case 'tanggal_pengajuan':
                    case 'nik':
                    case 'nama_lengkap':
                    case 'angsuran_ke':
                    case 'keterangan':
                    case 'type':
                    case 'bukti_foto':
                    case 'user_create':
                    case 'created_at_formatted':
                    case 'tanggal_transfer':
                        $totalValue = '';
                        $totalLabelColumns[] = $column;
                        break;
                    case 'nama_anggota':
                        $totalValue = ($totals['total_count'] ?? 0).' Anggota';
                        break;
                    case 'jumlah_paket':
                        $totalValue = number_format($totals['total_paket'] ?? 0, 0, ',', '.');
                        break;
                    case 'nominal_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_nominal_pinjaman'] ?? 0);
                        break;
                    case 'bunga_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_bunga_pinjaman'] ?? 0);
                        break;
                    case 'total_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_pinjaman'] ?? 0);
                        break;
                    case 'simpanan_total':
                        $totalValue = $this->format->CurrencyFormat($totals['total_simpanan'] ?? 0);
                        break;
                    case 'bunga_total':
                        $totalValue = $this->format->CurrencyFormat($totals['total_bunga'] ?? 0);
                        break;
                    case 'hasil_persen_simpanan':
                        $totalValue = $this->format->CurrencyFormat($totals['total_hasil_simpanan'] ?? 0);
                        break;
                    case 'hasil_persen_bunga':
                        $totalValue = $this->format->CurrencyFormat($totals['total_hasil_bunga'] ?? 0);
                        break;
                    case 'total_shu':
                        $totalValue = $this->format->CurrencyFormat($totals['total_shu'] ?? 0);
                        break;
                    case 'simpanan':
                        $totalValue = $this->format->CurrencyFormat($totals['total_simpanan'] ?? 0);
                        break;
                    case 'cicilan_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_cicilan'] ?? 0);
                        break;
                    case 'total_potongan':
                        $totalValue = $this->format->CurrencyFormat($totals['total_potongan'] ?? 0);
                        break;
                    case 'nominal':
                        $totalValue = $this->format->CurrencyFormat($totals['total_nominal'] ?? 0);
                        break;
                    case 'jumlah_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_nominal_pinjaman'] ?? 0);
                        break;
                    case 'total_angsuran':
                        $totalValue = $this->format->CurrencyFormat($totals['total_angsuran'] ?? 0);
                        break;
                    case 'sisa_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_sisa_pinjaman'] ?? 0);
                        break;
                    default:
                        $totalValue = '';
                        break;
                }

                $sheet->setCellValue($column.$row, $totalValue);
                $column++;
            }

            if (! empty($totalLabelColumns)) {
                $lastLabelColumn = end($totalLabelColumns);
                $sheet->mergeCells('A'.$row.':'.$lastLabelColumn.$row);
            }

            $sheet->getStyle('A'.$row.':'.$headerEndColumn.$row)->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '000000']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'f8f9fa'],
                ],
                'borders' => [
                    'top' => [
                        'borderStyle' => Border::BORDER_MEDIUM,
                        'color' => ['rgb' => 'dee2e6'],
                    ],
                ],
            ]);

            $row++;
        }

        $sheet->setCellValue('A'.$row, 'Total Data: '.($no - 1).' records');
        $sheet->mergeCells('A'.$row.':'.$headerEndColumn.$row);
        $sheet->getStyle('A'.$row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '00b7bd']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        ]);

        foreach (range('A', $headerEndColumn) as $col) {
            if ($col != 'A') {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $sheet->freezePane('A'.($headerRow + 1));

        $writer = new Xlsx($spreadsheet);
        $fileName = $title.'_'.date('YmdHis').'.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportToPdf(array $tableHeaders, $tableDetails, string $title, array $totals = []): \Illuminate\Http\Response
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 10,
        ]);

        $html = $this->generatePdfHtml($tableHeaders, $tableDetails, $title, $totals);

        $mpdf->WriteHTML($html);

        $fileName = $this->sanitizeFileName($title).'_'.date('YmdHis').'.pdf';

        return response($mpdf->Output($fileName, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    public function generatePrintView(array $tableHeaders, $tableDetails, string $title, array $totals = []): string
    {
        return $this->generatePdfHtml($tableHeaders, $tableDetails, $title, $totals);
    }

    protected function generatePdfHtml(array $tableHeaders, $tableDetails, string $title, array $totals = []): string
    {
        $totalData = count($tableDetails);

        $html = '
        <style>
            @page {
                margin: 15mm;
            }
            body { 
                font-family: "Helvetica", "Arial", sans-serif; 
                font-size: 9px;
                color: #333;
            }
            .header-container {
                background: linear-gradient(135deg, #00b7bd 0%, #008f94 100%);
                color: white;
                padding: 15px;
                margin-bottom: 15px;
                border-radius: 5px;
                text-align: center;
            }
            h2 { 
                margin: 0;
                font-size: 18px;
                font-weight: bold;
                letter-spacing: 0.5px;
            }
            .subtitle {
                font-size: 10px;
                margin-top: 5px;
                opacity: 0.9;
            }
            table { 
                width: 100%; 
                border-collapse: collapse;
                margin-top: 10px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            thead tr {
                background: linear-gradient(135deg, #00b7bd 0%, #00a5ab 100%);
            }
            th { 
                background-color: #00b7bd;
                color: white;
                padding: 10px 8px;
                text-align: center;
                border: 1px solid #008f94;
                font-weight: bold;
                font-size: 10px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            td { 
                padding: 8px 6px;
                border: 1px solid #dee2e6;
                font-size: 9px;
            }
            tbody tr:nth-child(even) {
                background-color: #f8f9fa;
            }
            tbody tr:nth-child(odd) {
                background-color: #ffffff;
            }
            tbody tr:hover {
                background-color: #e9ecef;
            }
            .text-center { 
                text-align: center;
                font-weight: 600;
            }
            .text-right {
                text-align: right;
            }
            .inactive-row { 
                background-color: #ffe9ed !important;
            }
            .footer-info {
                margin-top: 20px;
                padding-top: 10px;
                border-top: 2px solid #00b7bd;
                font-size: 8px;
                color: #666;
            }
            .footer-info strong {
                color: #00b7bd;
            }
            .total-records {
                background-color: #e7f9fa;
                padding: 10px;
                margin-top: 10px;
                border-left: 4px solid #00b7bd;
                font-weight: bold;
                color: #00b7bd;
            }
            .badge { 
                padding: 3px 8px;
                border-radius: 3px;
                font-size: 8px;
                font-weight: bold;
            }
            .badge-success { 
                background-color: #28a745;
                color: white;
            }
            .badge-danger { 
                background-color: #dc3545;
                color: white;
            }
            .badge-warning { 
                background-color: #ffc107;
                color: #333;
            }
            .badge-secondary { 
                background-color: #6c757d;
                color: white;
            }
        </style>
        
        <div class="header-container">
            <h2>'.$title.'</h2>
            <div class="subtitle">Laporan Koperasi MSJ</div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th style="width: 40px;">No</th>';

        foreach ($tableHeaders as $header) {
            $html .= '<th>'.$header->alias.'</th>';
        }

        $html .= '</tr></thead><tbody>';

        $no = 1;
        foreach ($tableDetails as $detail) {
            $isInactive = (isset($detail->isactive) && $detail->isactive == '0');
            $rowClass = $isInactive ? 'inactive-row' : '';

            $html .= '<tr class="'.$rowClass.'">';
            $html .= '<td class="text-center">'.$no++.'</td>';

            foreach ($tableHeaders as $field) {
                $value = $this->formatCellValue($detail, $field);
                $align = ($field->type == 'currency' || $field->type == 'number') ? 'text-right' : '';
                $html .= '<td class="'.$align.'">'.$value.'</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody>';

        if (! empty($totals)) {
            $html .= '<tfoot style="background-color: #f8f9fa; border-top: 2px solid #dee2e6;">';
            $html .= '<tr>';

            $labelColumnCount = 0;
            $totalCells = [];

            foreach ($tableHeaders as $index => $field) {
                $fieldName = $field->field ?? '';
                $totalValue = '';

                switch ($fieldName) {
                    case 'periode':
                    case 'periode_formatted':
                    case 'tanggal_formatted':
                    case 'tanggal_pengajuan':
                    case 'nik':
                    case 'nama_lengkap':
                    case 'angsuran_ke':
                    case 'keterangan':
                    case 'type':
                    case 'bukti_foto':
                    case 'user_create':
                    case 'created_at_formatted':
                    case 'tanggal_transfer':
                        $labelColumnCount++;
                        $totalCells[] = '';
                        break;
                    case 'nama_anggota':
                        $totalValue = ($totals['total_count'] ?? 0).' Anggota';
                        $totalCells[] = $totalValue;
                        break;
                    case 'jumlah_paket':
                        $totalValue = number_format($totals['total_paket'] ?? 0, 0, ',', '.');
                        $totalCells[] = $totalValue;
                        break;
                    case 'nominal_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_nominal_pinjaman'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'bunga_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_bunga_pinjaman'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'total_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_pinjaman'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'simpanan_total':
                        $totalValue = $this->format->CurrencyFormat($totals['total_simpanan'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'bunga_total':
                        $totalValue = $this->format->CurrencyFormat($totals['total_bunga'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'hasil_persen_simpanan':
                        $totalValue = $this->format->CurrencyFormat($totals['total_hasil_simpanan'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'hasil_persen_bunga':
                        $totalValue = $this->format->CurrencyFormat($totals['total_hasil_bunga'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'total_shu':
                        $totalValue = $this->format->CurrencyFormat($totals['total_shu'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'simpanan':
                        $totalValue = $this->format->CurrencyFormat($totals['total_simpanan'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'cicilan_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_cicilan'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'total_potongan':
                        $totalValue = $this->format->CurrencyFormat($totals['total_potongan'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'nominal':
                        $totalValue = $this->format->CurrencyFormat($totals['total_nominal'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'jumlah_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_nominal_pinjaman'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'total_angsuran':
                        $totalValue = $this->format->CurrencyFormat($totals['total_angsuran'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    case 'sisa_pinjaman':
                        $totalValue = $this->format->CurrencyFormat($totals['total_sisa_pinjaman'] ?? 0);
                        $totalCells[] = $totalValue;
                        break;
                    default:
                        $totalCells[] = '';
                        break;
                }
            }

            $totalColspan = $labelColumnCount + 1; 
            $html .= '<th colspan="'.$totalColspan.'" style="font-weight: bold; text-align: center; padding: 8px;">Total</th>';

            for ($i = $labelColumnCount; $i < count($totalCells); $i++) {
                $html .= '<th style="font-weight: bold; text-align: center; padding: 8px;">'.htmlspecialchars($totalCells[$i]).'</th>';
            }

            $html .= '</tr>';
            $html .= '</tfoot>';
        }

        $html .= '</table>';

        $html .= '<div class="total-records">';
        $html .= '<strong>Total Data:</strong> '.$totalData.' records';
        $html .= '</div>';

        $html .= '<div class="footer-info">';
        $html .= '<strong>Dicetak pada:</strong> '.date('d/m/Y H:i:s').' | ';
        $html .= '<strong>Sistem Informasi Koperasi MSJ</strong>';
        $html .= '</div>';

        return $html;
    }

    private function sanitizeFileName(string $title): string
    {
        $fileName = preg_replace('/[^a-zA-Z0-9\s]/', '', $title);
        $fileName = str_replace(' ', '_', $fileName);

        return $fileName;
    }

    protected function formatCellValue($detail, $field): string
    {
        $fieldName = $field->field;

        if (! isset($detail->$fieldName)) {
            return '-';
        }

        if ($field->field == 'user_id') {
            if ($detail->user_id) {
                if (isset($detail->user_isactive) && $detail->user_isactive == '1') {
                    return 'AKTIF ('.($detail->user_username ?: $detail->nik).')';
                } elseif (isset($detail->user_isactive) && $detail->user_isactive == '0') {
                    return 'NONAKTIF ('.($detail->user_username ?: $detail->nik).')';
                } else {
                    return 'ERROR';
                }
            } else {
                return 'BELUM ADA';
            }
        }

        if ($field->field == 'isactive') {
            return $detail->isactive == '1' ? 'Aktif' : 'Tidak Aktif';
        }

        if ($field->field == 'type' && isset($detail->type)) {
            $type = strtolower($detail->type);
            switch ($type) {
                case 'debit':
                    return 'Debit';
                case 'kredit':
                    return 'Kredit';
                default:
                    return ucfirst($detail->type);
            }
        }

        if ($field->field == 'status_approval' && isset($detail->status_approval)) {
            $status = strtolower($detail->status_approval);
            switch ($status) {
                case 'approve':
                    return 'Disetujui';
                case 'rejected':
                    return 'Ditolak';
                case 'pending':
                    return 'Menunggu';
                default:
                    return ucfirst($detail->status_approval);
            }
        }

        if ($field->type == 'enum' && $field->query != '') {
            $data_query = DB::select($field->query);
            foreach ($data_query as $q) {
                $sAsArray = array_values((array) $q);
                if ($sAsArray[0] == $detail->$fieldName) {
                    return $sAsArray[1];
                }
            }

            return $detail->$fieldName;
        }

        if ($field->type == 'join' && $field->query != '') {
            $query = $field->query."'".$detail->$fieldName."'";
            $data_query = DB::select($query);
            if (! empty($data_query)) {
                $sAsArray = array_values((array) $data_query[0]);

                return $sAsArray[0] ?? '-';
            }

            return '-';
        }

        if ($field->type == 'currency') {
            return $this->format->CurrencyFormat($detail->$fieldName, $field->decimals, $field->sub);
        }

        if ($field->type == 'date') {
            return $detail->$fieldName ? $this->format->DateFormat($detail->$fieldName, 'd/m/Y') : '-';
        }

        if ($field->type == 'file' || $field->type == 'image') {
            return $detail->$fieldName ? 'Ada' : '-';
        }

        return $detail->$fieldName ?: '-';
    }
}
