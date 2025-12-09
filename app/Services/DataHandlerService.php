<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Str;
use VietnamString\Utf8Ascii;

class DataHandlerService
{
    private $productRef = [];
    private $supplierRef = [];

    /**
     * Tải dữ liệu từ các file CSV tham chiếu vào bộ nhớ.
     */
    public function loadReferenceData(string $dataPath): void
    {
        // Tải sản phẩm
        $productContent = file_get_contents($dataPath . '/sanpham.csv');
        $productLines = explode("\n", trim($productContent));
        $productHeaders = str_getcsv(array_shift($productLines));
        foreach ($productLines as $line) {
            if (empty(trim($line))) continue;
            $row = array_combine($productHeaders, str_getcsv($line));
            $this->productRef[$row['MaSP']] = $row;
        }

        // Tải nhà cung cấp
        $supplierContent = file_get_contents($dataPath . '/nhacungcap.csv');
        $supplierLines = explode("\n", trim($supplierContent));
        $supplierHeaders = str_getcsv(array_shift($supplierLines));
        foreach ($supplierLines as $line) {
            if (empty(trim($line))) continue;
            $row = array_combine($supplierHeaders, str_getcsv($line));
            $this->supplierRef[$row['MaNCC']] = $row;
        }
    }

    /**
     * Xử lý chính: Điều phối xác thực, biến đổi và tạo kết quả.
     */
    public function handle(array $data): array
    {
        // KHỞI TẠO BIẾN KẾT QUẢ VÀ TRUYỀN `data_type` VÀO ĐÓ
        $result = [
            'status' => 'success',
            'data' => $data['payload'],
            'error' => null,
            'data_type' => $data['data_type'], // <-- QUAN TRỌNG: Truyền data_type vào kết quả
        ];

        try {
            // Áp dụng các handler cụ thể cho từng loại dữ liệu
            $result['data'] = match ($result['data_type']) {
                'product_info' => $this->handleProductInfo($data),
                'supplier_info' => $this->handleSupplierInfo($data),
                'inventory_level' => $this->handleInventoryLevel($data),
                'inventory_transaction' => $this->handleInventoryTransaction($data),
                'customer_info' => $this->handleCustomerInfo($data),
                'invoice_info' => $this->handleHoaDonInfo($data),
                'invoice_detail_info' => $this->handleChiTietHoaDonInfo($data),
                default => $result['data'],
            };

            // Thêm một trường chung sau khi xử lý thành công
            $result['data']['processed_at'] = now()->toISOString();

        } catch (Exception $e) {
            // Bắt lỗi và ghi lại thông báo
            $result['status'] = 'failed';
            $result['error'] = $e->getMessage();
        }

        return $result;
    }
    
    /**
     * Tạo một chuỗi tóm tắt dễ đọc từ kết quả xử lý.
     */
    public function createSummary(array $result): string
    {
        if ($result['status'] === 'failed') {
            return "Lỗi: " . $result['error'];
        }

        $payload = $result['data'];
        
        // SỬA LỖI: Truy cập $result['data_type'] thay vì $result['data']['data_type']
        return match ($result['data_type']) {
            'product_info' => "Đã xử lý sản phẩm: " . ($payload['name'] ?? 'N/A'),
            'supplier_info' => "Đã xử lý nhà cung cấp: " . ($payload['name'] ?? 'N/A'),
            'inventory_level' => "Đã cập nhật tồn kho cho sản phẩm ID: " . ($payload['product_id'] ?? 'N/A'),
            'inventory_transaction' => "Đã xử lý giao dịch: " . ($payload['type'] ?? 'N/A') . " " . ($payload['quantity'] ?? 'N/A') . " sản phẩm.",
            'customer_info' => "Đã xử lý khách hàng: " . ($payload['TenKH'] ?? 'N/A'),
            'invoice_info' => "Đã xử lý hóa đơn ID: " . ($payload['MaHD'] ?? 'N/A') . " cho khách hàng ID: " . ($payload['MaKH'] ?? 'N/A'),
            'invoice_detail_info' => "Đã xử lý chi tiết HD: " . ($payload['MaSP'] ?? 'N/A') . " SL: " . ($payload['SoLuong'] ?? 'N/A'),
            default => "Đã xử lý dữ liệu loại: " . $result['data_type'],
        };
    }

    // --- Các phương thức xử lý chính (Validation + Transformation) ---

    private function handleProductInfo(array $data): array
    {
        $payload = $data['payload'];
        // VALIDATION & TRANSFORMATION logic here...
        $payload['price_formatted'] = number_format((float) $payload['price'], 0, ',', '.') . ' VNĐ';
        $payload['brand_slug'] = Str::slug($payload['brand'] ?? '');
        return $payload;
    }

    private function handleSupplierInfo(array $data): array
    {
        $payload = $data['payload'];
        // VALIDATION & TRANSFORMATION logic here...
        $payload['phone_formatted'] = $this->formatPhoneNumber($payload['phone'] ?? null);
        return $payload;
    }

    private function handleInventoryLevel(array $data): array
    {
        $payload = $data['payload'];
        // VALIDATION & TRANSFORMATION logic here...
        $payload['stock_status'] = $this->getStockStatus((int)$payload['quantity']);
        return $payload;
    }

    private function handleInventoryTransaction(array $data): array
    {
        $payload = $data['payload'];
        // VALIDATION & TRANSFORMATION logic here...
        $payload['type_formatted'] = match ($payload['type']) {
            'Nhap' => 'Nhập kho',
            'Xuat' => 'Xuất kho',
            'DieuChinh' => 'Điều chỉnh',
            default => 'Không xác định',
        };
        return $payload;
    }

    private function handleCustomerInfo(array $data): array
    {
        $payload = $data['payload'];
        // VALIDATION & TRANSFORMATION logic here...
        $originalName = $payload['TenKH'] ?? '';
        $payload['TenKH_original'] = $originalName;
        $payload['TenKH'] = Utf8Ascii::toUtf8($originalName);
        $payload['phone_formatted'] = $this->formatPhoneNumber($payload['SDT'] ?? null);
        return $payload;
    }

    private function handleHoaDonInfo(array $data): array
    {
        $payload = $data['payload'];
        // VALIDATION & TRANSFORMATION logic here...
        $payload['TongTien_formatted'] = number_format((float) $payload['TongTien'], 0, ',', '.') . ' VNĐ';
        return $payload;
    }

    private function handleChiTietHoaDonInfo(array $data): array
    {
        $payload = $data['payload'];
        // VALIDATION & TRANSFORMATION logic here...
        $payload['ThanhTien'] = (int)$payload['SoLuong'] * (float)$payload['DonGia'];
        $payload['ThanhTien_formatted'] = number_format($payload['ThanhTien'], 0, ',', '.') . ' VNĐ';
        return $payload;
    }

    // --- Các hàm tiện ích (Utility Functions) ---

    private function formatPhoneNumber(?string $phone): ?string
    {
        if (empty($phone)) return null;
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) === 10 && str_starts_with($phone, '0')) {
            return preg_replace('/(\d{4})(\d{3})(\d{3})/', '$1 $2 $3', $phone);
        }
        return $phone;
    }

    private function getStockStatus(int $quantity): string
    {
        return match (true) {
            $quantity == 0 => 'Hết hàng',
            $quantity > 0 && $quantity <= 10 => 'Sắp hết hàng',
            $quantity > 10 => 'Còn hàng',
            default => 'Không xác định',
        };
    }
    
    // --- Các phương thức xác thực cho CSV (giữ nguyên từ trước) ---
    // ... (validateKhohangCsv, validateNhacungcapCsv, v.v.) ...
    public function validateKhohangCsv(array $row): void { /* ... */ }
    public function validateNhacungcapCsv(array $row): void { /* ... */ }
    public function validateNhapkhoCsv(array $row): void { /* ... */ }
    public function validateSanphamCsv(array $row): void { /* ... */ }
    public function validateFileIntegrity(array $data, string $dataType): void { /* ... */ }
    private function checkUnique(array $data, string $column, string $columnName) { /* ... */ }
    private function checkUniqueInCategory(array $data, string $nameColumn, string $categoryColumn) { /* ... */ }
}