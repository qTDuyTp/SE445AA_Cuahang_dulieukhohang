<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Hệ Thống Tích Hợp</title>
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        /* Tạo style cho khung hiển thị JSON */
        .payload-json {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 10px;
            font-size: 0.875em;
            white-space: pre-wrap; /* Giữ định dạng JSON */
            max-height: 300px;
            overflow-y: auto;
        }

        /* Tùy chỉnh cho nút phân trang */
        .pagination .page-link {
            color: #0d6efd; /* Màu xanh Bootstrap */
            border-color: #dee2e6;
            padding: 0.5rem 0.75rem;
            margin: 0 2px; /* Thêm khoảng cách giữa các nút */
            border-radius: 0.375rem; /* Bo tròn góc */
        }

        .pagination .page-item.active .page-link {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .pagination .page-item.disabled .page-link {
            color: #6c757d;
            background-color: #fff;
            border-color: #dee2e6;
        }
        
        /* Tùy chỉnh cho badge trạng thái */
        .badge[data-bs-toggle="tooltip"] {
            cursor: help;
        }
    </style>
</head>
<body>
<div class="container mt-5">
    <h1 class="mb-4 text-center">
        <i class="bi bi-activity"></i> Log Hệ Thống Tích Hợp
    </h1>

    @if($logs->count() > 0)
        <table class="table table-striped table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th style="width: 150px;">Thời gian</th>
                    <th style="width: 120px;">Nguồn</th>
                    <th>Loại dữ liệu</th>
                    <th>Trạng thái</th>
                    <th>Tóm tắt</th>
                    <th>Dữ liệu</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d-m-Y H:i:s') }}</td>
                        <td>
                            <span class="badge bg-{{ $log->source === 'store_sql' ? 'primary' : 'success' }}">
                                <i class="bi bi-{{ $log->source === 'store_sql' ? 'database-fill' : 'file-earmark-text' }}"></i>
                                {{ $log->source }}
                            </span>
                        </td>
                        <td>{{ $log->data_type }}</td>
                        <td>
                            @if($log->status === 'success')
                                <span class="badge bg-success">
                                    <i class="bi bi-check-circle-fill"></i> Thành công
                                </span>
                            @else
                                <span class="badge bg-danger" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $log->error_message }}">
                                    <i class="bi bi-x-circle-fill"></i> Thất bại
                                </span>
                            @endif
                        </td>
                        <td>
                            <small class="text-muted">{{ $log->summary }}</small>
                        </td>
                        <td>
                            <details>
                                <summary style="cursor: pointer; font-weight: bold;">
                                    <i class="bi bi-eye-fill"></i> Xem chi tiết
                                </summary>
                                <div class="mt-3">
                                    <h6>Dữ liệu gốc (Trước khi transform):</h6>
                                    <div class="payload-json">{{ json_encode($log->raw_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</div>
                                    
                                    @if($log->status === 'success')
                                        <h6 class="mt-3 text-success">
                                            <i class="bi bi-check2-square"></i> Dữ liệu đã xử lý (Sau khi transform):
                                        </h6>
                                        <div class="payload-json">{{ json_encode($log->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</div>
                                    @else
                                        <h6 class="mt-3 text-danger">
                                            <i class="bi bi-exclamation-triangle-fill"></i> Lỗi:
                                        </h6>
                                        <div class="alert alert-danger">{{ $log->error_message }}</div>
                                    @endif
                                </div>
                            </details>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Hiển thị các nút phân trang tùy chỉnh -->
        <div class="d-flex justify-content-center mt-4">
            {{ $logs->links('vendor.pagination.bootstrap-5') }}
        </div>
    @else
        <div class="alert alert-info text-center" role="alert">
            <h4><i class="bi bi-info-circle-fill"></i> Chưa có bản ghi log nào.</h4>
            <p>Hãy chạy các lệnh đồng bộ để tạo log.</p>
            <div>
                <code>php artisan store:sync</code> và <code>php artisan warehouse:sync</code>
            </div>
        </div>
    @endif
</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Kích hoạt tooltip của Bootstrap
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })
</script>
</body>
</html>