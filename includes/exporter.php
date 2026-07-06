<?php
/**
 * Export helpers: XLSX (PhpSpreadsheet) + PDF (mPDF) with Thai support.
 *
 * Usage:
 *   $columns = [
 *     ['key' => 'hn',      'label' => 'HN',       'align' => 'left'],
 *     ['key' => 'amount',  'label' => 'จำนวนเงิน', 'align' => 'right', 'format' => 'money'],
 *     ['key' => 'vstdate', 'label' => 'วันที่',    'align' => 'left',  'format' => 'date'],
 *   ];
 *   ck_export_xlsx('opd_report', $columns, $rows, [
 *     'title'    => 'OPD Report',
 *     'subtitle' => '01/06/2569 – 03/07/2569',
 *   ]);
 *
 * Column formats: 'text' (default), 'money', 'number', 'date'
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/functions.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Border;

use Mpdf\Mpdf;

if (!function_exists('ck_export_xlsx')) {

    function ck_prepare_export(): void {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(600);
        while (ob_get_level() > 0) ob_end_clean();
    }

    function ck_export_xlsx(string $filename, array $columns, array $rows, array $meta = []): void {
        ck_prepare_export();

        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle(mb_substr($meta['title'] ?? 'Data', 0, 31));

        $nCols = count($columns);
        $lastCol = Coordinate::stringFromColumnIndex($nCols);
        $row = 1;

        if (!empty($meta['title'])) {
            $sh->setCellValue("A{$row}", $meta['title']);
            $sh->mergeCells("A{$row}:{$lastCol}{$row}");
            $sh->getStyle("A{$row}")->getFont()->setBold(true)->setSize(14);
            $row++;
        }
        if (!empty($meta['subtitle'])) {
            $sh->setCellValue("A{$row}", $meta['subtitle']);
            $sh->mergeCells("A{$row}:{$lastCol}{$row}");
            $sh->getStyle("A{$row}")->getFont()->setItalic(true)->setSize(10);
            $sh->getStyle("A{$row}")->getFont()->getColor()->setRGB('64748B');
            $row++;
        }
        $row++;

        $headerRow = $row;
        foreach ($columns as $i => $col) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            $sh->setCellValue("{$letter}{$row}", $col['label']);
        }
        $hdrStyle = $sh->getStyle("A{$row}:{$lastCol}{$row}");
        $hdrStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $hdrStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1D4ED8');
        $hdrStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sh->getRowDimension($row)->setRowHeight(24);
        $row++;

        $sh->freezePane("A{$row}");

        $firstDataRow = $row;
        foreach ($rows as $r) {
            foreach ($columns as $i => $col) {
                $letter = Coordinate::stringFromColumnIndex($i + 1);
                $v = $r[$col['key']] ?? null;
                if ($v === null || $v === '') {
                    continue;
                }
                $fmt = $col['format'] ?? 'text';
                switch ($fmt) {
                    case 'money':
                    case 'number':
                        $sh->setCellValueExplicit("{$letter}{$row}", $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                        break;
                    case 'date':
                        $sh->setCellValue("{$letter}{$row}", $v);
                        break;
                    default:
                        $sh->setCellValueExplicit("{$letter}{$row}", (string)$v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
            $row++;
        }
        $lastDataRow = $row - 1;

        foreach ($columns as $i => $col) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            $range  = "{$letter}{$firstDataRow}:{$letter}{$lastDataRow}";
            $style  = $sh->getStyle($range);

            $align = $col['align'] ?? 'left';
            $map   = ['left' => Alignment::HORIZONTAL_LEFT, 'right' => Alignment::HORIZONTAL_RIGHT, 'center' => Alignment::HORIZONTAL_CENTER];
            $style->getAlignment()->setHorizontal($map[$align] ?? Alignment::HORIZONTAL_LEFT);

            $fmt = $col['format'] ?? 'text';
            if ($fmt === 'money')  $style->getNumberFormat()->setFormatCode('#,##0.00');
            if ($fmt === 'number') $style->getNumberFormat()->setFormatCode('#,##0');

            $sh->getColumnDimension($letter)->setAutoSize(true);
        }

        if ($lastDataRow >= $firstDataRow) {
            $sh->getStyle("A{$headerRow}:{$lastCol}{$lastDataRow}")
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setRGB('CBD5E1');
        }

        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $filename) . '_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Cache-Control: max-age=0');

        (new Xlsx($ss))->save('php://output');
        exit;
    }

    function ck_export_pdf(string $filename, array $columns, array $rows, array $meta = []): void {
        ck_prepare_export();

        $APP = ck_app_config();
        $landscape = $meta['landscape'] ?? true;

        $tmpDir = __DIR__ . '/../export/_mpdf_tmp';
        if (!is_dir($tmpDir)) @mkdir($tmpDir, 0755, true);

        $mpdf = new Mpdf([
            'mode'              => 'utf-8',
            'format'            => $landscape ? 'A4-L' : 'A4',
            'default_font'      => 'sun',
            'default_font_size' => 9,
            'margin_left'       => 12,
            'margin_right'      => 12,
            'margin_top'        => 32,
            'margin_bottom'     => 18,
            'margin_header'     => 8,
            'margin_footer'     => 8,
            'autoLangToFont'    => true,
            'autoScriptToLang'  => true,
            'tempDir'           => $tmpDir,
        ]);
        $mpdf->SetTitle($meta['title'] ?? $APP['app_name']);
        $mpdf->SetAuthor($APP['app_name']);

        $logoPath = realpath(__DIR__ . '/../' . ($APP['logo_path'] ?? ''));
        $logoHtml = ($logoPath && file_exists($logoPath))
            ? '<img src="' . $logoPath . '" style="width:36px; height:36px; object-fit:contain" />'
            : '<div style="width:36px; height:36px; background:#1D4ED8; color:#fff; text-align:center; line-height:36px; border-radius:6px">CK</div>';

        $title    = $meta['title']    ?? '';
        $subtitle = $meta['subtitle'] ?? '';
        $printedAt = 'พิมพ์ ' . date('d/m/Y H:i');

        $header = '<table width="100%" style="border-bottom:1px solid #cbd5e1; padding-bottom:4px">
          <tr>
            <td width="40" valign="middle">' . $logoHtml . '</td>
            <td valign="middle" style="padding-left:8px">
              <b style="font-size:11px">' . ck_e($APP['hospital_name_th']) . '</b><br>
              <span style="font-size:9px; color:#64748b">' . ck_e($APP['hospital_name_en']) . '</span>
            </td>
            <td valign="middle" align="center" style="font-size:12px"><b>' . ck_e($title) . '</b><br>
              <span style="font-size:9px; color:#64748b">' . ck_e($subtitle) . '</span>
            </td>
            <td valign="middle" align="right" style="font-size:9px; color:#64748b">' . ck_e($printedAt) . '</td>
          </tr>
        </table>';
        $mpdf->SetHTMLHeader($header);

        $footer = '<table width="100%" style="border-top:1px solid #cbd5e1; padding-top:2px; font-size:8px; color:#64748b">
          <tr>
            <td>' . ck_e($APP['app_name']) . '</td>
            <td align="right">หน้า {PAGENO} / {nbpg}</td>
          </tr></table>';
        $mpdf->SetHTMLFooter($footer);

        $body  = '<style>
          table.data { width:100%; border-collapse:collapse; font-size:8.5px; }
          table.data th { background:#1D4ED8; color:#fff; padding:4px 6px; font-weight:600; border:.5px solid #1D4ED8; }
          table.data td { padding:3px 6px; border:.5px solid #e2e8f0; }
          table.data tr.alt td { background:#f8fafc; }
        </style>
        <table class="data" autosize="1"><thead><tr>';
        foreach ($columns as $col) {
            $align = $col['align'] ?? 'left';
            $body .= '<th style="text-align:' . $align . '">' . ck_e($col['label']) . '</th>';
        }
        $body .= '</tr></thead><tbody>';

        $alt = false;
        foreach ($rows as $r) {
            $body .= '<tr' . ($alt ? ' class="alt"' : '') . '>';
            foreach ($columns as $col) {
                $v = $r[$col['key']] ?? '';
                $align = $col['align'] ?? 'left';
                $fmt = $col['format'] ?? 'text';
                if ($fmt === 'money' && $v !== '' && $v !== null) {
                    $v = number_format((float)$v, 2);
                } elseif ($fmt === 'number' && $v !== '' && $v !== null) {
                    $v = number_format((float)$v);
                }
                $body .= '<td style="text-align:' . $align . '">' . ck_e((string)$v) . '</td>';
            }
            $body .= '</tr>';
            $alt = !$alt;
        }
        $body .= '</tbody></table>';

        if (empty($rows)) {
            $body .= '<p style="text-align:center; color:#94a3b8; padding:20px">ไม่มีข้อมูล</p>';
        }

        $mpdf->WriteHTML($body);

        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $filename) . '_' . date('Ymd_His') . '.pdf';
        $mpdf->Output($safeName, \Mpdf\Output\Destination::DOWNLOAD);
        exit;
    }

    function ck_thai_date_range(string $from, string $to): string {
        return ck_thai_date($from) . ' – ' . ck_thai_date($to);
    }
}
