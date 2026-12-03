<?php

namespace App\Services;

use App\Models\EventModel;
use App\Models\EventScheduleModel;

/**
 * Katalog publik: event per kota dan pengelompokan ala aplikasi bioskop.
 *  - now     : tiket sedang dijual, jadwal terdekat <= PRESALE_DAYS hari lagi
 *  - presale : tiket sudah dijual, tetapi acara masih > PRESALE_DAYS hari lagi
 *  - soon    : penjualan tiket belum dibuka
 */
class CatalogService
{
    public const PRESALE_DAYS = 30;

    /** Event published yang punya jadwal mendatang (opsional: di kota tertentu). */
    public function events(?int $cityId = null, ?string $categorySlug = null, ?string $q = null): array
    {
        $db       = db_connect();
        $now      = db_now();
        $today    = $db->escape(date('Y-m-d'));
        $cityCond = $cityId ? ' AND v.city_id = ' . (int) $cityId : '';

        $model = (new EventModel())->withDetails()
            ->select("(SELECT MIN(es.show_date) FROM event_schedules es JOIN venues v ON v.id = es.venue_id
                    WHERE es.event_id = events.id AND es.status = 'active' AND es.deleted_at IS NULL AND es.show_date >= {$today}{$cityCond}) AS next_date,
                (SELECT COUNT(DISTINCT es.venue_id) FROM event_schedules es JOIN venues v ON v.id = es.venue_id
                    WHERE es.event_id = events.id AND es.status = 'active' AND es.deleted_at IS NULL AND es.show_date >= {$today}{$cityCond}) AS venue_count,
                (SELECT COUNT(*) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = 'active' AND tc.deleted_at IS NULL
                    AND tc.sale_start <= {$now} AND tc.sale_end >= {$now} AND (tc.quota - tc.reserved_qty - tc.sold_qty) > 0) AS on_sale_count", false)
            ->where('events.status', 'published')
            ->where("EXISTS (SELECT 1 FROM event_schedules es JOIN venues v ON v.id = es.venue_id
                    WHERE es.event_id = events.id AND es.status = 'active' AND es.deleted_at IS NULL AND es.show_date >= {$today}{$cityCond})", null, false);

        if ($categorySlug) {
            $model->where('event_categories.slug', $categorySlug);
        }
        if ($q !== null && $q !== '') {
            $model->groupStart()->like('events.event_name', $q)->orLike('events.genre', $q)
                ->orLike('events.performers', $q)->orLike('events.description', $q)->groupEnd();
        }

        $rows = $model->orderBy('next_date', 'ASC', false)->findAll();

        foreach ($rows as &$e) {
            $e['bucket'] = $this->bucket($e);
        }

        return $rows;
    }

    public function bucket(array $e): string
    {
        $limit = date('Y-m-d', strtotime('+' . self::PRESALE_DAYS . ' days'));
        if ((int) $e['on_sale_count'] === 0 && $e['sale_start'] && strtotime($e['sale_start']) > time()) {
            return 'soon';
        }
        if ((int) $e['on_sale_count'] > 0 && $e['next_date'] > $limit) {
            return 'presale';
        }

        return 'now';
    }

    /** @return array{now: list<array>, presale: list<array>, soon: list<array>} */
    public function grouped(?int $cityId): array
    {
        $out = ['now' => [], 'presale' => [], 'soon' => []];
        foreach ($this->events($cityId) as $e) {
            $out[$e['bucket']][] = $e;
        }
        // "Sedang dijual" diurutkan berdasarkan popularitas (tiket terjual) seperti peringkat box office.
        usort($out['now'], static fn ($a, $b) => [(int) $b['sold_qty'], (int) $b['is_featured']] <=> [(int) $a['sold_qty'], (int) $a['is_featured']]);

        return $out;
    }

    /**
     * Jadwal mendatang suatu event dikelompokkan: kota -> tanggal -> venue -> hall -> sesi.
     *
     * @return array<int, array{city: array, dates: array<string, array>}>
     */
    public function scheduleTree(int $eventId): array
    {
        $rows = (new EventScheduleModel())->upcoming()->where('event_schedules.event_id', $eventId)
            ->orderBy('event_schedules.show_date')->orderBy('venues.name')->orderBy('event_schedules.start_time')->findAll();
        $tree = [];
        foreach ($rows as $r) {
            $cid = (int) $r['city_id'];
            $tree[$cid]['city'] ??= ['id' => $cid, 'name' => $r['city_name'], 'slug' => $r['city_slug']];
            $hallKey = ($r['hall_type'] ?: 'REGULER') . '|' . ($r['hall_name'] ?: 'Umum');
            $tree[$cid]['dates'][$r['show_date']][$r['venue_id']]['venue'] ??= [
                'id' => $r['venue_id'], 'name' => $r['venue_name'], 'slug' => $r['venue_slug'],
                'address' => $r['venue_address'], 'brand' => $r['venue_brand'],
            ];
            $tree[$cid]['dates'][$r['show_date']][$r['venue_id']]['halls'][$hallKey][] = $r;
        }

        return $tree;
    }

    public static function isBookable(array $schedule): bool
    {
        return (int) $schedule['on_sale_count'] > 0 && (int) $schedule['available_qty'] > 0
            && strtotime($schedule['show_date'] . ' ' . $schedule['start_time']) > time();
    }
}
