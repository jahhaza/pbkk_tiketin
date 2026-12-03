<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\EventCategoryModel;
use App\Models\PromotionModel;
use App\Models\VenueModel;
use App\Services\CatalogService;

class HomeController extends BaseController
{
    public function index()
    {
        $city    = current_city();
        $catalog = new CatalogService();
        $groups  = $catalog->grouped($city ? (int) $city['id'] : null);
        $empty   = ! $groups['now'] && ! $groups['presale'] && ! $groups['soon'];
        if ($empty) {
            $groups = $catalog->grouped(null);
        }
        $featured = array_values(array_filter(array_merge($groups['now'], $groups['presale']), static fn ($e) => (int) $e['is_featured'] === 1));

        $pending = null;
        if (auth_role() === 'customer') {
            $pending = (new BookingModel())->withEvent()->where('bookings.user_id', auth_id())->where('bookings.status', 'pending')
                ->where('bookings.expired_at >', date('Y-m-d H:i:s'))->orderBy('bookings.id', 'DESC')->first();
        }

        return view('home/index', [
            'title'      => 'Pesan Tiket Event, Teater, Konser & Film',
            'city'       => $city,
            'cityEmpty'  => $empty,
            'groups'     => $groups,
            'banners'    => array_slice($featured, 0, 5),
            'promos'     => (new PromotionModel())->running()->orderBy('end_at')->findAll(6),
            'categories' => (new EventCategoryModel())->orderBy('id')->findAll(),
            'venues'     => $city ? (new VenueModel())->where('city_id', $city['id'])->where('status', 'active')->orderBy('name')->findAll(6) : [],
            'pending'    => $pending,
        ]);
    }

    public function howToBuy()
    {
        return view('home/how_to_buy', ['title' => 'Cara Beli Tiket']);
    }

    public function terms()
    {
        return view('home/terms', ['title' => 'Syarat & Ketentuan']);
    }

    /** Atribusi foto berlisensi bebas (Wikimedia Commons) yang dipakai data contoh. */
    public function photoCredits()
    {
        $file    = FCPATH . 'uploads/photos/credits.json';
        $credits = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        ksort($credits);

        return view('home/credits', ['title' => 'Kredit Foto', 'credits' => $credits]);
    }

    /** Simpan pilihan kota (session + cookie 1 tahun) lalu kembali ke halaman asal. */
    public function setCity(string $slug)
    {
        $city = (new \App\Models\CityModel())->where('slug', $slug)->where('status', 'active')->first();
        $back = (string) $this->request->getGet('back');
        // Hanya izinkan redirect ke situs sendiri (cegah open redirect).
        if ($back === '' || ! str_starts_with($back, rtrim(base_url(), '/'))) {
            $back = site_url('/');
        }
        if (! $city) {
            return redirect()->to($back);
        }
        session()->set('city', $city['slug']);

        return redirect()->to($back)->setCookie('tk_city', $city['slug'], YEAR, '', '/', '', null, true, 'Lax');
    }
}
