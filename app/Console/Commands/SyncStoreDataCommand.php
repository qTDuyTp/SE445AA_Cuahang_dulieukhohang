<?php

namespace App\Console\Commands;

use App\Jobs\ProcessDataLogJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SyncStoreDataCommand extends Command
{
    /**
     * Chữ ký của lệnh.
     *
     * @var string
     */
    protected $signature = 'store:sync {--type=all : Loại dữ liệu cần đồng bộ (product, supplier, inventory, transaction)}';

    /**
     * Mô tả của lệnh.
     *
     * @var string
     */
    protected $description = 'Đọc dữ liệu từ database cửa hàng và gửi vào hàng đợi';

    /**
     * Thực thi lệnh.
     *
     * @return int
     */
    public function handle()
    {
        $type = $this->option('type');
        $this->info("Bắt đầu đồng bộ dữ liệu từ Database (Loại: {$type})...");

        // 1. Đồng bộ Sản phẩm
        if ($type === 'all' || $type === 'product') {
            $this->info('Đang xử lý Sản phẩm...');
            $products = DB::table('sanpham_tbl')
                ->join('loai_sanpham_tbl', 'sanpham_tbl.MaLoai', '=', 'loai_sanpham_tbl.MaLoai')
                ->select('sanpham_tbl.*', 'loai_sanpham_tbl.TenLoai')
                ->get();
            
            foreach ($products as $product) {
                $payload = [
                    'source' => 'store_sql',
                    'timestamp' => Carbon::now()->toISOString(),
                    'data_type' => 'product_info',
                    'payload' => [
                        'product_id' => $product->MaSP,
                        'name' => $product->TenSP,
                        'category' => $product->TenLoai,
                        'brand' => $product->ThuongHieu,
                        'price' => (float) $product->GiaBan,
                        'supplier_id' => $product->MaNCC,
                    ],
                ];
                // Gửi job vào hàng đợi
                ProcessDataLogJob::dispatch($payload);
            }
        }

        // 2. Đồng bộ Nhà cung cấp
        if ($type === 'all' || $type === 'supplier') {
            $this->info('Đang xử lý Nhà cung cấp...');
            $suppliers = DB::table('nha_cung_cap_tbl')->get();
            foreach ($suppliers as $supplier) {
                $payload = [
                    'source' => 'store_sql',
                    'timestamp' => Carbon::now()->toISOString(),
                    'data_type' => 'supplier_info',
                    'payload' => (array) $supplier,
                ];
                ProcessDataLogJob::dispatch($payload);
            }
        }
        
        // 3. Đồng bộ Tồn kho
        if ($type === 'all' || $type === 'inventory') {
            $this->info('Đang xử lý Tồn kho...');
            $inventory = DB::table('ton_kho_cuahang_tbl')->get();
            foreach ($inventory as $item) {
                $payload = [
                    'source' => 'store_sql',
                    'timestamp' => Carbon::now()->toISOString(),
                    'data_type' => 'inventory_level',
                    'payload' => [
                        'product_id' => $item->MaSP,
                        'quantity' => $item->SoLuongTon,
                        'last_updated' => $item->CapNhatLuc,
                    ],
                ];
                ProcessDataLogJob::dispatch($payload);
            }
        }

        // 4. Đồng bộ Giao dịch kho
        if ($type === 'all' || $type === 'transaction') {
            $this->info('Đang xử lý Giao dịch kho...');
            $transactions = DB::table('giao_dich_kho_tbl')->get();
            foreach ($transactions as $tx) {
                $payload = [
                    'source' => 'store_sql',
                    'timestamp' => Carbon::now()->toISOString(),
                    'data_type' => 'inventory_transaction',
                    'payload' => (array) $tx,
                ];
                ProcessDataLogJob::dispatch($payload);
            }
        }

        $this->info('Hoàn tất việc gửi dữ liệu từ Database vào hàng đợi.');
        return 0;
    }
}