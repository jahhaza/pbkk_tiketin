<?php

namespace App\Controllers;

use App\Models\CityModel;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Services\CatalogService;
use CodeIgniter\Exceptions\PageNotFoundException;

/** FR-016, FR-017, FR-026: daftar (per kota & tab), pencarian/filter, detail + jadwal. */
class EventController extends BaseController
{
    public function index()
    {
        $tab      = (string) $this->request->getGet('tab') ?: 'now';
        $tab      = in_array($tab, ['now', 'presale', 'soon'], true) ? $tab : 'now';
        $category = (string) $this->request->getGet('category');
        $sort     = (string) $this->request->getGet('sort');
        $q        = trim((string) $this->request->getGet('q'));
        $allCity  = $this->request->getGet('city') === 'all';
        $city     = $allCity ? null : current_city();

        $events = (new CatalogService())->events($city ? (int) $city['id'] : null, $category ?: null, $q);
        $counts = ['now' => 0, 'presale' => 0, 'soon' => 0];
        foreach ($events as $e) {
            $counts[$e['bucket']]++;
        }
        $events = array_values(array_filter($events, static fn ($e) => $e['bucket'] === $tab));
        match ($sort) {
            'price'   => usort($events, static fn ($a, $b) => (float) $a['min_price'] <=> (float) $b['min_price']),
            'popular' => usort($events, static fn ($a, $b) => (int) $b['sold_qty'] <=> (int) $a['sold_qty']),
            'name'    => usort($events, static fn ($a, $b) => strcasecmp($a['event_name'], $b['event_name'])),
            default   => null,
        };

        return view('events/index', [
            'title'      => 'Event',
            'events'     => $events,
            'tab'        => $tab,
            'counts'     => $counts,
            'city'       => $city,
            'allCity'    => $allCity,
            'categories' => (new EventCategoryModel())->findAll(),
            'filters'    => compact('category', 'sort', 'q'),
        ]);
    }

    public function show(string $slug)
    {
        $event = (new EventModel())->findPublishedBySlug($slug);
        if (! $event) {
            throw PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }
        $catalog = new CatalogService();
        $tree    = $catalog->scheduleTree((int) $event['id']);

        // Kota aktif: ?city=slug -> kota pilihan pengunjung (bila ada jadwal) -> kota pertama yang punya jadwal.
        $citySlug = (string) $this->request->getGet('city');
        $cityId   = null;
        foreach ($tree as $cid => $node) {
            if ($node['city']['slug'] === $citySlug) {
                $cityId = $cid;
            }
        }
        $pref = current_city();
        if ($cityId === null && $pref && isset($tree[(int) $pref['id']])) {
            $cityId = (int) $pref['id'];
        }
        $cityId ??= array_key_first($tree);

        $dates = $cityId !== null ? array_keys($tree[$cityId]['dates']) : [];
        $date  = (string) $this->request->getGet('date');
        if (! in_array($date, $dates, true)) {
            $date = $dates[0] ?? null;
        }

        // Event lama tanpa jadwal: tampilkan pilihan tiket seperti sebelumnya.
        $legacyTickets = [];
        if ($tree === []) {
            $legacyTickets = array_filter((new TicketCategoryModel())->forEvent((int) $event['id'], true), static fn ($t) => empty($t['schedule_id']));
            foreach ($legacyTickets as &$t) {
                $t['on_sale'] = TicketCategoryModel::isOnSale($t);
            }
        }

        $event['next_date']     = $date;
        $event['on_sale_count'] = 0;
        foreach ($tree as $node) {
            foreach ($node['dates'] as $venues) {
                foreach ($venues as $v) {
                    foreach ($v['halls'] as $sessions) {
                        foreach ($sessions as $s) {
                            $event['on_sale_count'] += (int) $s['on_sale_count'];
                        }
                    }
                }
            }
        }

        return view('events/show', [
            'title'         => $event['event_name'],
            'event'         => $event,
            'tree'          => $tree,
            'cityId'        => $cityId,
            'dates'         => $dates,
            'date'          => $date,
            'legacyTickets' => array_values($legacyTickets),
            'cities'        => (new CityModel())->active(),
            'tab'           => $this->request->getGet('tab') === 'detail' ? 'detail' : 'jadwal',
        ]);
    }
}
