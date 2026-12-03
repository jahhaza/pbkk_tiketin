<?php

namespace App\Models;

use CodeIgniter\Model;

class EventScheduleModel extends Model
{
    protected $table          = 'event_schedules';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'event_id', 'venue_id', 'hall_id', 'show_date', 'start_time', 'end_time', 'seating', 'status',
    ];

    /** Jadwal + venue + kota + hall + ringkasan harga/sisa kursi. */
    public function withDetails()
    {
        $now = db_now();

        return $this->select("event_schedules.*, venues.name AS venue_name, venues.slug AS venue_slug, venues.address AS venue_address,
                venues.brand AS venue_brand, cities.id AS city_id, cities.name AS city_name, cities.slug AS city_slug,
                venue_halls.name AS hall_name, venue_halls.hall_type,
                (SELECT MIN(tc.price) FROM ticket_categories tc WHERE tc.schedule_id = event_schedules.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS min_price,
                (SELECT MAX(tc.price) FROM ticket_categories tc WHERE tc.schedule_id = event_schedules.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS max_price,
                (SELECT COALESCE(SUM(tc.quota - tc.reserved_qty - tc.sold_qty),0) FROM ticket_categories tc WHERE tc.schedule_id = event_schedules.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS available_qty,
                (SELECT COUNT(*) FROM ticket_categories tc WHERE tc.schedule_id = event_schedules.id AND tc.status = 'active' AND tc.deleted_at IS NULL
                    AND tc.sale_start <= {$now} AND tc.sale_end >= {$now}) AS on_sale_count,
                (SELECT MIN(tc.sale_start) FROM ticket_categories tc WHERE tc.schedule_id = event_schedules.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS sale_start", false)
            ->join('venues', 'venues.id = event_schedules.venue_id')
            ->join('cities', 'cities.id = venues.city_id')
            ->join('venue_halls', 'venue_halls.id = event_schedules.hall_id', 'left');
    }

    /** Jadwal aktif yang belum lewat. */
    public function upcoming()
    {
        return self::scopeUpcoming($this->withDetails()->where('event_schedules.status', 'active'));
    }

    /** Filter portabel (MySQL & SQLite): tanggal > hari ini, atau hari ini & jam belum lewat. */
    public static function scopeUpcoming($builder, string $table = 'event_schedules')
    {
        return $builder->groupStart()
            ->where("{$table}.show_date >", date('Y-m-d'))
            ->orGroupStart()
                ->where("{$table}.show_date", date('Y-m-d'))
                ->where("{$table}.start_time >=", date('H:i:s'))
            ->groupEnd()
        ->groupEnd();
    }

    public function forEvent(int $eventId): array
    {
        return $this->withDetails()->where('event_schedules.event_id', $eventId)
            ->orderBy('event_schedules.show_date')->orderBy('event_schedules.start_time')->findAll();
    }
}
