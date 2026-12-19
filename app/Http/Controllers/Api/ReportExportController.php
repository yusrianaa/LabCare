<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DashboardController;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function pdf(Request $request)
    {
        $report = app(DashboardController::class)->reports($request)->getData(true);
        $rows = $this->flattenReport($report['rekap'] ?? []);

        $html = '<!doctype html><html><head><meta charset="utf-8"><style>'
            . 'body{font-family:sans-serif;color:#172033;font-size:12px}h1{font-size:20px}'
            . 'table{width:100%;border-collapse:collapse}th,td{border:1px solid #d8dee9;padding:7px;text-align:left}'
            . 'th{background:#eef3ff}</style></head><body>'
            . '<h1>Laporan LabCare</h1><table><thead><tr><th>Kategori</th><th>Label</th><th>Jumlah</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr><td>'.e($row[0]).'</td><td>'.e($row[1]).'</td><td>'.e($row[2]).'</td></tr>';
        }
        $html .= '</tbody></table></body></html>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="labcare-laporan.pdf"',
        ]);
    }

    public function xlsx(Request $request): StreamedResponse
    {
        $report = app(DashboardController::class)->reports($request)->getData(true);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan');
        $sheet->fromArray([['Kategori', 'Label', 'Jumlah']], null, 'A1');

        $rowNumber = 2;
        foreach ($this->flattenReport($report['rekap'] ?? []) as $row) {
            $sheet->fromArray([$row], null, "A{$rowNumber}");
            $rowNumber++;
        }
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        foreach (range('A', 'C') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'labcare-laporan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function flattenReport(array $rekap): array
    {
        $rows = [];
        $sections = [
            'penggunaan_laboratorium' => 'Penggunaan per laboratorium',
            'status_penggunaan' => 'Status penggunaan',
            'kondisi_komputer' => 'Kondisi komputer',
            'kerusakan' => 'Kerusakan',
        ];

        foreach ($sections as $key => $label) {
            foreach ($rekap[$key] ?? [] as $item) {
                $itemLabel = $item['nama_laboratorium']
                    ?? $item['status']
                    ?? $item['kondisi']
                    ?? '-';
                $rows[] = [$label, $itemLabel, $item['total'] ?? 0];
            }
        }

        return $rows;
    }
}
