<?php

namespace App\Http\Controllers;

use App\Models\IntegrationLog;
use Illuminate\Http\Request;

class LogController extends Controller
{
    /**
     * Hiển thị danh sách các bản ghi log.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Lấy tất cả log, sắp xếp theo thời gian tạo mới nhất, và phân trang (20 bản ghi mỗi trang)
        $logs = IntegrationLog::latest()->paginate(20);

        // Trả dữ liệu sang view 'logs.index'
        return view('logs.index', compact('logs'));
    }
}