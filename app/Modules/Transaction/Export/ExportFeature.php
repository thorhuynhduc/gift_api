<?php

namespace App\Modules\Transaction\Export;

use App\Modules\Transaction\Get\GetCriteria;
use App\Modules\Transaction\Get\GetRequest;
use Core\Models\Transaction;
use Core\Services\BaseFeatures;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportFeature extends BaseFeatures
{
    public function handle(GetRequest $request): JsonResponse
    {
        $query = Transaction::query()->select('transactions.*');
        (new GetCriteria($request->query()))->apply($query);
        $results = $query->orderBy('occurred_at')->orderBy('id')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Thu chi');

        $headers = ['Ngày', 'Loại', 'Danh mục', 'Ghi chú', 'Thu (₫)', 'Chi (₫)', 'Người tạo'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue([$i + 1, 1], $h);
        }

        $row = 2;
        $totalIncome = 0;
        $totalExpense = 0;
        foreach ($results as $item) {
            $isIncome = $item->type === 'income';
            $income  = $isIncome ? (int)$item->amount : 0;
            $expense = $isIncome ? 0 : (int)$item->amount;
            $totalIncome  += $income;
            $totalExpense += $expense;

            $sheet->setCellValue([1, $row], $item->occurred_at?->format('d/m/Y'));
            $sheet->setCellValue([2, $row], $isIncome ? 'Thu' : 'Chi');
            $sheet->setCellValue([3, $row], $item->category);
            $sheet->setCellValue([4, $row], $item->note);
            $sheet->setCellValue([5, $row], $income ?: '');
            $sheet->setCellValue([6, $row], $expense ?: '');
            $sheet->setCellValue([7, $row], $item->created_by);
            $row++;
        }

        // Dòng tổng
        $sheet->setCellValue([4, $row], 'Tổng cộng');
        $sheet->setCellValue([5, $row], $totalIncome);
        $sheet->setCellValue([6, $row], $totalExpense);
        $sheet->setCellValue([4, $row + 1], 'Còn lại');
        $sheet->setCellValue([5, $row + 1], $totalIncome - $totalExpense);

        // Style header
        $sheet->getStyle('A1:G1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '34A853']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("D{$row}:F" . ($row + 1))->getFont()->setBold(true);
        $sheet->getStyle('E2:F' . ($row + 1))->getNumberFormat()->setFormatCode('#,##0');

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        Storage::disk('public')->makeDirectory('exports');
        $fullFilename = 'exports/thu_chi_' . time() . '.xlsx';
        (new Xlsx($spreadsheet))->save(Storage::disk('public')->path($fullFilename));

        return response()->json([
            'success'      => true,
            'download_url' => Storage::disk('public')->url($fullFilename),
            'message'      => 'File created success',
        ]);
    }
}
