<?php

use CodeIgniter\Router\RouteCollection;

/**
 * TIKETIN Routes (PRD bagian 10).
 *
 * @var RouteCollection $routes
 */

// ---------------------------------------------------------------
// Public
// ---------------------------------------------------------------
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');
$routes->get('cara-beli', 'HomeController::howToBuy');
$routes->get('syarat-ketentuan', 'HomeController::terms');
$routes->get('kredit-foto', 'HomeController::photoCredits');
$routes->get('city/(:segment)', 'HomeController::setCity/$1');
$routes->get('search', 'SearchController::index');
$routes->get('venues', 'VenueController::index');
$routes->get('venues/(:segment)', 'VenueController::show/$1');
$routes->get('promo', 'PromoController::index');
$routes->get('promo/(:segment)', 'PromoController::show/$1');

// ---------------------------------------------------------------
// Authentication
// ---------------------------------------------------------------
$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('auth/login', 'AuthController::processLogin');
    $routes->get('register', 'AuthController::register');
    $routes->post('auth/register', 'AuthController::processRegister');
    $routes->get('forgot-password', 'AuthController::forgot');
    $routes->post('auth/forgot-password', 'AuthController::processForgot');
    $routes->get('reset-password/(:segment)', 'AuthController::reset/$1');
    $routes->post('auth/reset-password', 'AuthController::processReset');
});
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

// Profil (semua role yang login)
$routes->group('profile', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ProfileController::index');
    $routes->post('update', 'ProfileController::update');
    $routes->post('password', 'ProfileController::password');
});

// ---------------------------------------------------------------
// Customer
// ---------------------------------------------------------------
$routes->group('customer', ['filter' => 'customer'], static function ($routes) {
    $routes->get('dashboard', 'CustomerController::index');

    $routes->get('checkout/(:segment)', 'BookingController::checkout/$1');
    $routes->get('schedules/(:num)', 'BookingController::schedule/$1');
    $routes->post('schedules/(:num)', 'BookingController::storeSchedule/$1');
    $routes->post('bookings/(:segment)/promo', 'BookingController::applyPromo/$1');
    $routes->post('bookings/(:segment)/promo/remove', 'BookingController::removePromo/$1');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->get('bookings/(:segment)/receipt', 'BookingController::receipt/$1');

    $routes->post('payments', 'PaymentController::store');

    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)', 'ETicketController::show/$1');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::pdf/$1');
});

// Simulator payment gateway (driver "sandbox") - halaman "bank/e-wallet" tiruan.
$routes->group('payment/sandbox', ['filter' => 'auth'], static function ($routes) {
    $routes->get('(:segment)', 'PaymentController::sandbox/$1');
    $routes->post('(:segment)/complete', 'PaymentController::sandboxComplete/$1');
});

// Webhook payment gateway - tanpa sesi login, WAJIB verifikasi signature.
$routes->post('webhooks/payment', 'PaymentController::webhook');
$routes->post('webhooks/midtrans', 'PaymentController::midtrans');

// ---------------------------------------------------------------
// Management Portal (Super Admin & Event Organizer)
// ---------------------------------------------------------------
$routes->group('admin', ['filter' => 'manager', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');

    // Events
    $routes->get('events', 'EventController::index');
    $routes->get('events/new', 'EventController::new');
    $routes->post('events', 'EventController::create');
    $routes->get('events/(:num)', 'EventController::show/$1');
    $routes->get('events/(:num)/edit', 'EventController::edit/$1');
    $routes->put('events/(:num)', 'EventController::update/$1');
    $routes->post('events/(:num)/update', 'EventController::update/$1');
    $routes->delete('events/(:num)', 'EventController::delete/$1');
    $routes->post('events/(:num)/delete', 'EventController::delete/$1');
    $routes->post('events/(:num)/status', 'EventController::status/$1');
    $routes->post('events/(:num)/officers', 'EventController::assignOfficer/$1');
    $routes->post('events/(:num)/officers/(:num)/remove', 'EventController::removeOfficer/$1/$2');

    // Ticket categories (nested di event)
    $routes->get('events/(:num)/tickets/new', 'TicketCategoryController::new/$1');
    $routes->post('events/(:num)/tickets', 'TicketCategoryController::create/$1');
    $routes->get('tickets/(:num)/edit', 'TicketCategoryController::edit/$1');
    $routes->post('tickets/(:num)/update', 'TicketCategoryController::update/$1');
    $routes->post('tickets/(:num)/toggle', 'TicketCategoryController::toggle/$1');
    $routes->post('tickets/(:num)/delete', 'TicketCategoryController::delete/$1');

    // Jadwal (venue + hall + tanggal + jam) per event
    $routes->get('events/(:num)/schedules/new', 'ScheduleController::new/$1');
    $routes->post('events/(:num)/schedules', 'ScheduleController::create/$1');
    $routes->post('schedules/(:num)/status', 'ScheduleController::status/$1');
    $routes->post('schedules/(:num)/delete', 'ScheduleController::delete/$1');

    // Transaksi
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->get('payments', 'PaymentController::index');
    $routes->post('payments/(:num)/verify', 'PaymentController::verify/$1');
    $routes->post('payments/(:num)/reject', 'PaymentController::reject/$1');
    $routes->get('etickets', 'ETicketController::index');
    $routes->post('etickets/(:num)/resend', 'ETicketController::resend/$1');
    $routes->get('checkins', 'CheckInController::index');

    // Laporan
    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/export', 'ReportController::export');

    // Khusus Super Admin
    $routes->group('', ['filter' => 'admin', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
        $routes->get('users', 'UserController::index');
        $routes->get('users/new', 'UserController::new');
        $routes->post('users', 'UserController::create');
        $routes->get('users/(:num)/edit', 'UserController::edit/$1');
        $routes->post('users/(:num)/update', 'UserController::update/$1');
        $routes->post('users/(:num)/toggle', 'UserController::toggle/$1');
        $routes->post('users/(:num)/delete', 'UserController::delete/$1');

        $routes->get('categories', 'EventCategoryController::index');
        $routes->post('categories', 'EventCategoryController::create');
        $routes->post('categories/(:num)/update', 'EventCategoryController::update/$1');
        $routes->post('categories/(:num)/delete', 'EventCategoryController::delete/$1');

        $routes->get('logs', 'ActivityLogController::index');

        // Kota, venue & hall (denah kursi)
        $routes->get('cities', 'CityController::index');
        $routes->post('cities', 'CityController::create');
        $routes->post('cities/(:num)/update', 'CityController::update/$1');
        $routes->post('cities/(:num)/toggle', 'CityController::toggle/$1');
        $routes->post('cities/(:num)/delete', 'CityController::delete/$1');
        $routes->get('venues', 'VenueController::index');
        $routes->get('venues/new', 'VenueController::new');
        $routes->post('venues', 'VenueController::create');
        $routes->get('venues/(:num)/edit', 'VenueController::edit/$1');
        $routes->post('venues/(:num)/update', 'VenueController::update/$1');
        $routes->post('venues/(:num)/delete', 'VenueController::delete/$1');
        $routes->post('venues/(:num)/halls', 'VenueController::createHall/$1');
        $routes->post('halls/preview', 'VenueController::previewHall');
        $routes->post('halls/(:num)/update', 'VenueController::updateHall/$1');
        $routes->post('halls/(:num)/delete', 'VenueController::deleteHall/$1');

        // Promo & voucher
        $routes->get('promotions', 'PromotionController::index');
        $routes->get('promotions/new', 'PromotionController::new');
        $routes->post('promotions', 'PromotionController::create');
        $routes->get('promotions/(:num)/edit', 'PromotionController::edit/$1');
        $routes->post('promotions/(:num)/update', 'PromotionController::update/$1');
        $routes->post('promotions/(:num)/toggle', 'PromotionController::toggle/$1');
        $routes->post('promotions/(:num)/delete', 'PromotionController::delete/$1');
    });
});

// ---------------------------------------------------------------
// Ticket Officer - QR validation / check-in
// ---------------------------------------------------------------
$routes->group('officer', ['filter' => 'officer', 'namespace' => 'App\Controllers\Officer'], static function ($routes) {
    $routes->get('dashboard', 'ValidationController::dashboard');
    $routes->get('scan', 'ValidationController::index');
    $routes->post('validate', 'ValidationController::validateTicket');
    $routes->get('history', 'ValidationController::history');
});

// Redirect dashboard sesuai role
$routes->get('dashboard', 'DashboardRedirectController::index', ['filter' => 'auth']);
