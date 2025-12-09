<?php

namespace App\Console\Commands;

use App\Jobs\ProcessDataLogJob;
use App\Services\DataHandlerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class SyncWarehouseDataCommand extends Command
{
    protected $signature = 'warehouse:sync';
    protected $description = 'Đọc và xác thực dữ liệu từ file CSV kho hàng trước khi gửi vào hàng đợi';

    private $dataHandler;

    public function __construct(DataHandlerService $dataHandler)
    {
        parent::__construct();
        $this->dataHandler = $dataHandler;
    }

    public function handle()
    {
        $this->info('Bắt đầu đồng bộ và xác thực dữ liệu từ CSV...');
        $dataPath = base_path('data');

        // 1. Tải dữ liệu tham chiếu để xác thực chéo
        $this->info('Đang tải dữ liệu tham chiếu...');
        $this->dataHandler->loadReferenceData($dataPath);

        // 2. Xử lý và xác thực từng file
        $this->processAndValidateCsv($dataPath . '/sanpham.csv', 'product_info', 'validateSanphamCsv');
        $this->processAndValidateCsv($dataPath . '/nhacungcap.csv', 'supplier_info', 'validateNhacungcapCsv');
        $this->processAndValidateCsv($dataPath . '/khohang.csv', 'inventory_level', 'validateKhohangCsv');
        $this->processAndValidateCsv($dataPath . '/nhapkho.csv', 'inventory_transaction', 'validateNhapkhoCsv');

        $this->info('Hoàn tất việc gửi dữ liệu từ CSV vào hàng đợi.');
        return 0;
    }

    private function processAndValidateCsv($filePath, $dataType, $validatorMethod)
    {
        if (!file_exists($filePath)) {
            $this->error("Không tìm thấy file: {$filePath}");
            return;
        }

        $this->info("Đang xử lý và xác thực file: " . basename($filePath));
        
        $content = file_get_contents($filePath);
        $lines = explode("\n", trim($content));
        $headers = str_getcsv(array_shift($lines));
        $data = [];

        // Đọc toàn bộ dữ liệu vào mảng
        foreach ($lines as $line) {
            if (empty(trim($line))) continue;
            $data[] = array_combine($headers, str_getcsv($line));
        }

        // Thực hiện xác thực toàn bộ file (ví dụ: kiểm tra trùng lặp khóa chính, tên trùng lặp)
        $this->dataHandler->validateFileIntegrity($data, $dataType);

        // Nếu qua được xác thực toàn bộ file, bắt đầu gửi từng dòng vào hàng đợi
        foreach ($data as $index => $row) {
            try {
                // Gọi hàm xác thực cho từng dòng
                $this->dataHandler->{$validatorMethod}($row);

                $payload = [
                    'source' => 'warehouse_csv',
                    'timestamp' => Carbon::now()->toISOString(),
                    'data_type' => $dataType,
                    'payload' => $row,
                ];
                ProcessDataLogJob::dispatch($payload);

            } catch (\Exception $e) {
                $this->error("Lỗi tại dòng " . ($index + 2) . " của file " . basename($filePath) . ": " . $e->getMessage());
                return; 
            }
        }
    }
}