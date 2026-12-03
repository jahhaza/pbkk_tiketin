<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * FR-034: batalkan booking kedaluwarsa & lepaskan stok.
 * Jadwalkan via cron setiap menit:
 *   * * * * * cd /path/tiketin && php spark bookings:expire >> /dev/null 2>&1
 */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'bookings:expire';
    protected $description = 'Mengubah booking pending yang lewat batas waktu menjadi Expired dan mengembalikan stok.';

    public function run(array $params)
    {
        helper('tiketin');
        $count = (new BookingService())->expireOverdue();
        CLI::write("{$count} booking kedaluwarsa diproses.", 'green');
    }
}
