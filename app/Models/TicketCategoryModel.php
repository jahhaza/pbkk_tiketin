<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table          = 'ticket_categories';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'event_id', 'ticket_name', 'description', 'price', 'quota', 'reserved_qty', 'sold_qty',
        'max_per_order', 'sale_start', 'sale_end', 'status', 'schedule_id', 'zone',
    ];

    /** Kategori tiket suatu event + kolom available (Quota - Reserved - Sold). */
    public function forEvent(int $eventId, bool $activeOnly = false): array
    {
        $q = $this->select('ticket_categories.*, (quota - reserved_qty - sold_qty) AS available', false)
            ->where('event_id', $eventId)->orderBy('price', 'ASC');
        if ($activeOnly) {
            $q->where('status', 'active');
        }

        return $q->findAll();
    }

    /** Kategori tiket suatu jadwal (sesi). */
    public function forSchedule(int $scheduleId, bool $activeOnly = true): array
    {
        $q = $this->select('ticket_categories.*, (quota - reserved_qty - sold_qty) AS available', false)
            ->where('schedule_id', $scheduleId)->orderBy('price', 'DESC');
        if ($activeOnly) {
            $q->where('status', 'active');
        }

        return $q->findAll();
    }

    /** Apakah kategori tiket sedang dalam periode penjualan. */
    public static function isOnSale(array $t, ?int $now = null): bool
    {
        $now ??= time();

        return $t['status'] === 'active'
            && strtotime($t['sale_start']) <= $now
            && strtotime($t['sale_end']) >= $now;
    }
}
