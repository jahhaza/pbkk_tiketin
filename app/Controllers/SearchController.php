<?php

namespace App\Controllers;

use App\Models\VenueModel;
use App\Services\CatalogService;

class SearchController extends BaseController
{
    public function index()
    {
        $q      = trim((string) $this->request->getGet('q'));
        $events = $venues = [];
        if (mb_strlen($q) >= 2) {
            $events = (new CatalogService())->events(null, null, $q);
            $venues = (new VenueModel())->withCity()->where('venues.status', 'active')
                ->groupStart()->like('venues.name', $q)->orLike('cities.name', $q)->orLike('venues.address', $q)->groupEnd()
                ->orderBy('venues.name')->findAll(20);
        }

        return view('search/index', ['title' => 'Cari', 'q' => $q, 'events' => $events, 'venues' => $venues]);
    }
}
