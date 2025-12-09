<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('integration_logs', function (Blueprint $table) {
            // Lưu trữ dữ liệu thô ban đầu
            $table->json('raw_payload')->nullable()->after('data_type');
            // Trạng thái xử lý: 'pending', 'success', 'failed'
            $table->string('status', 20)->default('pending')->after('raw_payload');
            // Thông báo lỗi nếu có
            $table->text('error_message')->nullable()->after('status');
        });
    }

    public function down()
    {
        Schema::table('integration_logs', function (Blueprint $table) {
            $table->dropColumn(['raw_payload', 'status', 'error_message']);
        });
    }
};