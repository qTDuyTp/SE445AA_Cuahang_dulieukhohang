<?php

namespace App\Jobs;

use App\Models\IntegrationLog;
use App\Services\DataHandlerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessDataLogJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Dữ liệu thô nhận từ producer (lệnh sync).
     *
     * @var array
     */
    protected $rawData;

    /**
     * Tạo một instance job mới.
     *
     * @param array $rawData Mảng chứa 'source', 'data_type', và 'payload'
     * @return void
     */
    public function __construct(array $rawData)
    {
        $this->rawData = $rawData;
    }

    /**
     * Thực thi job.
     * Laravel sẽ tự động inject (tiêm) instance của DataHandlerService vào đây.
     *
     * @param DataHandlerService $dataHandler
     * @return void
     */
    public function handle(DataHandlerService $dataHandler)
    {
        // BƯỚC 1: Gọi service để xử lý dữ liệu (áp dụng rule, transform, và tạo kết quả)
        $result = $dataHandler->handle($this->rawData);

        // BƯỚC 2: Gọi service để tạo chuỗi tóm tắt từ kết quả xử lý
        $summary = $dataHandler->createSummary($result);

        // BƯỚC 3: Xác định dữ liệu cuối cùng sẽ lưu vào cột 'payload'
        // - Nếu xử lý thành công, lưu dữ liệu đã được biến đổi.
        // - Nếu xử lý thất bại, lưu lại dữ liệu gốc để dễ dàng gỡ lỗi.
        $finalPayload = $result['status'] === 'success' ? $result['data'] : $this->rawData['payload'];

        // BƯỚC 4: Lưu tất cả thông tin vào database
        IntegrationLog::create([
            'source' => $this->rawData['source'],
            'data_type' => $this->rawData['data_type'],
            'raw_payload' => $this->rawData['payload'],       // Luôn lưu dữ liệu gốc
            'payload' => $finalPayload,                        // Lưu dữ liệu đã xử lý hoặc gốc nếu lỗi
            'status' => $result['status'],                     // Lưu trạng thái ('success' hoặc 'failed')
            'error_message' => $result['error'],               // Lưu thông báo lỗi (nếu có)
            'summary' => $summary,                            // Lưu chuỗi tóm tắt
        ]);
    }
}