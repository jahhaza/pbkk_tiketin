<?php

namespace App\Controllers;

use App\Models\CityModel;
use App\Models\EventScheduleModel;
use App\Models\VenueModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Daftar & detail venue (padanan menu "Bioskop" pada aplikasi bioskop). */
class VenueController extends BaseController
{
    public function index()
    {
        $citySlug = (string) $this->request->getGet('city');
        $city     = $citySlug !== '' ? (new CityModel())->where('slug', $citySlug)->first() : current_city();

        $venues = (new VenueModel())->withCity()->where('venues.status', 'active');
        if ($city) {
            $venues->where('venues.city_id', $city['id']);
        }
        $list = $venues->orderBy('venues.name')->findAll();

        // Jumlah event mendatang per venue
        $counts = [];
        if ($list) {
            $rows = EventScheduleModel::scopeUpcoming(db_connect()->table('event_schedules')
                ->select('venue_id, COUNT(DISTINCT event_id) AS n')->where('status', 'active')->where('deleted_at', null)
                ->whereIn('venue_id', array_column($list, 'id')))->groupBy('venue_id')->get()->getResultArray();
            $counts = array_column($rows, 'n', 'venue_id');
        }

        return view('venues/index', [
            'title'  => 'Venue',
            'city'   => $city,
            'cities' => (new CityModel())->active(),
            'venues' => $list,
            'counts' => $counts,
        ]);
    }

    public function show(string $slug)
    {
        $venue = (new VenueModel())->withCity()->where('venues.slug', $slug)->where('venues.status', 'active')->first();
        if (! $venue) {
            throw PageNotFoundException::forPageNotFound('Venue tidak ditemukan.');
        }

        $rows = (new EventScheduleModel())->upcoming()
            ->select('events.event_name, events.slug AS event_slug, events.poster, events.age_rating, events.duration_minutes, events.genre')
            ->join('events', 'events.id = event_schedules.event_id')
            ->where('events.status', 'published')->where('events.deleted_at', null)
            ->where('event_schedules.venue_id', $venue['id'])
            ->orderBy('event_schedules.show_date')->orderBy('events.event_name')->orderBy('event_schedules.start_time')->findAll();

        $dates = array_values(array_unique(array_column($rows, 'show_date')));
        $date  = (string) $this->request->getGet('date');
        if (! in_array($date, $dates, true)) {
            $date = $dates[0] ?? date('Y-m-d');
        }
        $events = [];
        foreach ($rows as $r) {
            if ($r['show_date'] !== $date) {
                continue;
            }
            $events[$r['event_id']]['event'] ??= $r;
            $events[$r['event_id']]['halls'][($r['hall_type'] ?: 'REGULER') . '|' . ($r['hall_name'] ?: 'Umum')][] = $r;
        }

        return view('venues/show', [
            'title'  => $venue['name'],
            'venue'  => $venue,
            'dates'  => $dates,
            'date'   => $date,
            'events' => $events,
        ]);
    }
}
