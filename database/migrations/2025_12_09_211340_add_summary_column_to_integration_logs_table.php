<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('integration_logs', function (Blueprint $table) {
            // Thêm cột summary để lưu trữ chuỗi tóm tắt
            $table->text('summary')->nullable()->after('status');
        });
    }

    public function down()
    {
        Schema::table('integration_logs', function (Blueprint $table) {
            $table->dropColumn('summary');
        });
    }
};