<?php

namespace App\Modules\Category\Export;

use App\Modules\Category\GetForestArea\GetForestAreaCriteria;
use Core\Models\ForestArea;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportFeature extends BaseFeatures
{
    public function handle(ExportRequest $request)
    {
        $relations = ['shifts', 'species', 'forestEvents'];

        $query = ForestArea::query()->with($relations)->select('*');

        (new GetForestAreaCriteria($request->query()))->apply($query);

        $results = $query->get();

        // Tạo một đối tượng Spreadsheet mới
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Thiết lập dữ liệu
        $sheet->setCellValue('A1', 'Id');
        $sheet->setCellValue('B1', 'Tên khu rừng');
        $sheet->setCellValue('C1', 'Địa chỉ');
        $sheet->setCellValue('D1', 'Tuổi đời');
        $sheet->setCellValue('E1', 'Diện tích');
        $sheet->setCellValue('F1', 'Loại rừng');
        $sheet->setCellValue('G1', 'Trạng thái');
        $sheet->setCellValue('H1', 'Ngày tạo');

        // Đổ dữ liệu vào các dòng tiếp theo
        $row = 2;
        foreach ($results as $item) {
            $sheet->setCellValue('A' . $row, $item->id);
            $sheet->setCellValue('B' . $row, $item->name);
            $sheet->setCellValue('C' . $row, $item->address);
            $sheet->setCellValue('D' . $row, $item->age);
            $sheet->setCellValue('E' . $row, $item->acreage);
            $sheet->setCellValue('F' . $row, $item->type);
            $sheet->setCellValue('G' . $row, $this->getStatus($item->status));

            // Chuyển đổi thành giá trị Excel
            $excelDateCreated = Date::stringToExcel($item->created_at);
            $sheet->setCellValue('H' . $row, $excelDateCreated);
            $row++;
        }

        // Định dạng header
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'color' => ['rgb' => '4285F4']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ]
        ];
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->applyFromArray($headerStyle);

        // Định dạng cột ngày
        $sheet->getStyle('G2:G' . $sheet->getHighestRow())
            ->getNumberFormat()
            ->setFormatCode('mm/dd/yyyy');

        // Tính toán độ rộng cột tự động
        foreach (range('A', $sheet->getHighestDataColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(false); // Tắt autosize để tính toán thủ công

            $maxLength = 0;
            $columnCells = $sheet->getColumnIterator($col, $col);

            foreach ($columnCells as $row) {
                foreach ($row->getCellIterator() as $cell) {
                    $cellValue = $cell->getFormattedValue();
                    $cellLength = mb_strlen($cellValue, 'UTF-8');

                    // Tính toán thêm nếu có định dạng đặc biệt
                    $style = $sheet->getStyle($cell->getCoordinate());
                    if ($style->getFont()->getBold()) {
                        $cellLength *= 1.3;
                    }
                    if ($style->getFont()->getSize() > 12) {
                        $cellLength *= $style->getFont()->getSize() / 12;
                    }

                    if ($cellLength > $maxLength) {
                        $maxLength = $cellLength;
                    }
                }
            }

            // Đặt độ rộng cột (tối thiểu 10, tối đa 50)
            $width = min(max($maxLength + 2, 10), 50);
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Tạo thư mục nếu chưa tồn tại
        Storage::disk('public')->makeDirectory('exports');

        // Tạo tên file ngẫu nhiên
        $fileName = 'export_forest_areas_' . time();

        // Lưu file vào storage
        $fullFilename = 'exports/' . $fileName . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $filePath = Storage::disk('public')->path($fullFilename);
        $writer->save($filePath);

        // Trả về đường dẫn file để download
        return response()->json([
            'success'      => true,
            'download_url' => Storage::disk('public')->url($fullFilename),
            'message'      => 'File created success'
        ]);
    }

    private function getType($role)
    {
        return match ($role) {
            'quan_tri_vien' => 'Quản trị viên',
            'tho_cam_hoa' => 'Thợ cắm hoa',
            'quan_ly_page' => 'Quản lý page',
            default => 'Quản trị viên',
        };
    }

    private function getStatus($status)
    {
        return match ($status) {
            'active' => 'Hoạt động',
            'inactive' => 'Không Hoạt động',
            default => 'Hoạt động',
        };
    }
}
