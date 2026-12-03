<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster',
        'event_date', 'start_time', 'end_time', 'venue', 'city', 'address', 'status', 'is_featured',
        'duration_minutes', 'age_rating', 'genre', 'trailer_url', 'performers',
    ];

    /** Query dasar event + kategori + organizer + harga termurah + sisa tiket. */
    public function withDetails()
    {
        return $this->select("events.*, event_categories.category_name, event_categories.slug AS category_slug, event_categories.icon AS category_icon,
                users.name AS organizer_name,
                (SELECT MIN(tc.price) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS min_price,
                (SELECT COALESCE(SUM(tc.quota - tc.reserved_qty - tc.sold_qty),0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS available_qty,
                (SELECT COALESCE(SUM(tc.sold_qty),0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS sold_qty,
                (SELECT MIN(tc.sale_start) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS sale_start,
                (SELECT MAX(tc.sale_end) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = 'active' AND tc.deleted_at IS NULL) AS sale_end", false)
            ->join('event_categories', 'event_categories.id = events.category_id', 'left')
            ->join('users', 'users.id = events.organizer_id', 'left');
    }

    /** Event yang tampil ke publik: published & belum lewat. */
    public function published()
    {
        return $this->withDetails()
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'));
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->withDetails()->where('events.status', 'published')
            ->where('events.slug', $slug)->first();
    }

    /**
     * Samakan tanggal/jam/venue utama event dengan jadwal aktif terdekat
     * (dipakai di kartu event, laporan, dan e-ticket lama).
     */
    public function syncFromSchedules(int $eventId): void
    {
        $base = static fn () => (new EventScheduleModel())->withDetails()->where('event_schedules.event_id', $eventId)
            ->where('event_schedules.status', 'active');
        $next = EventScheduleModel::scopeUpcoming($base())->orderBy('event_schedules.show_date')->orderBy('event_schedules.start_time')->first()
            ?? $base()->orderBy('event_schedules.show_date', 'DESC')->first();
        if (! $next) {
            return;
        }
        $this->update($eventId, [
            'event_date' => $next['show_date'],
            'start_time' => $next['start_time'],
            'end_time'   => $next['end_time'],
            'venue'      => $next['venue_name'],
            'city'       => $next['city_name'],
            'address'    => $next['venue_address'],
        ]);
    }

    /** Buat slug unik dari nama event. */
    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        helper('url');
        $base = url_title($name, '-', true) ?: 'event';
        $slug = $base;
        $i    = 2;
        while (true) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
