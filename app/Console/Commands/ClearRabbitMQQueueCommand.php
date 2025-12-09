<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Queue\QueueManager;

class ClearRabbitMQQueueCommand extends Command
{
    /**
     * Chữ ký của lệnh.
     *
     * @var string
     */
    protected $signature = 'rabbitmq:clear {--queue=data_integration_queue : Tên hàng đợi cần xóa}';

    /**
     * Mô tả của lệnh.
     *
     * @var string
     */
    protected $description = 'Xóa tất cả các job trong một hàng đợi RabbitMQ cụ thể.';

    /**
     * Thực thi lệnh.
     *
     * @param QueueManager $manager
     * @return int
     */
    public function handle(QueueManager $manager)
    {
        $queueName = $this->option('queue');
        $this->info("Đang cố gắng xóa hàng đợi [{$queueName}]...");

        try {
            // Lấy kết nối RabbitMQ
            $connection = $manager->connection('rabbitmq');
            $channel = $connection->getChannel();
            
            // Đảm bảo queue tồn tại trước khi purge
            $channel->queue_declare($queueName, true, false, false, false);
            
            // Purge (xóa) các job trong queue
            $channel->queue_purge($queueName);
            
            $this->info("Hàng đợi [{$queueName}] đã được xóa thành công.");
            return 0; // Trả về 0 để báo thành công
        } catch (\Exception $e) {
            $this->error("Không thể xóa hàng đợi: " . $e->getMessage());
            return 1; // Trả về 1 để báo lỗi
        }
    }
}