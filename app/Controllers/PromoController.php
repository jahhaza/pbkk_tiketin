<?php

namespace App\Controllers;

use App\Models\PromotionModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class PromoController extends BaseController
{
    public function index()
    {
        return view('promo/index', [
            'title'  => 'Promo',
            'promos' => (new PromotionModel())->running()->orderBy('end_at')->findAll(),
        ]);
    }

    public function show(string $slug)
    {
        $promo = (new PromotionModel())->where('slug', $slug)->where('status', 'active')->first();
        if (! $promo) {
            throw PageNotFoundException::forPageNotFound('Promo tidak ditemukan.');
        }
        $event = $promo['event_id'] ? (new \App\Models\EventModel())->find($promo['event_id']) : null;

        return view('promo/show', ['title' => $promo['title'], 'promo' => $promo, 'event' => $event]);
    }
}
