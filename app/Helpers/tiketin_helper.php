<?php

/**
 * Helper umum TIKETIN.
 */

use App\Models\ActivityLogModel;

if (! function_exists('rupiah')) {
    function rupiah($amount): string
    {
        return 'Rp' . number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('auth_user')) {
    /** Data user yang sedang login (dari session) atau null. */
    function auth_user(): ?array
    {
        $user = session('user');

        return is_array($user) ? $user : null;
    }
}

if (! function_exists('auth_id')) {
    function auth_id(): ?int
    {
        $u = auth_user();

        return $u ? (int) $u['id'] : null;
    }
}

if (! function_exists('auth_role')) {
    function auth_role(): ?string
    {
        return auth_user()['role'] ?? null;
    }
}

if (! function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        return in_array(auth_role(), $roles, true);
    }
}

if (! function_exists('dashboard_url')) {
    /** URL dashboard sesuai role. */
    function dashboard_url(?string $role = null): string
    {
        return match ($role ?? auth_role()) {
            'admin', 'organizer' => site_url('admin/dashboard'),
            'officer'            => site_url('officer/dashboard'),
            'customer'           => site_url('customer/dashboard'),
            default              => site_url('/'),
        };
    }
}

if (! function_exists('tgl_indo')) {
    function tgl_indo(?string $date, bool $withDay = false): string
    {
        if (empty($date)) {
            return '-';
        }
        $ts     = strtotime($date);
        $bulan  = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $hari   = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $result = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

        return $withDay ? $hari[(int) date('w', $ts)] . ', ' . $result : $result;
    }
}

if (! function_exists('jam')) {
    function jam(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '-';
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): string
    {
        if ($poster && is_file(FCPATH . 'uploads/posters/' . $poster)) {
            return base_url('uploads/posters/' . $poster);
        }

        return base_url('assets/img/poster-default.svg');
    }
}

if (! function_exists('status_badge')) {
    function status_badge(?string $status): string
    {
        $map = [
            'pending'   => ['warning', 'Pending'],
            'paid'      => ['success', 'Paid'],
            'expired'   => ['secondary', 'Expired'],
            'cancelled' => ['dark', 'Cancelled'],
            'refunded'  => ['info', 'Refunded'],
            'failed'    => ['danger', 'Failed'],
            'valid'     => ['success', 'Valid'],
            'used'      => ['primary', 'Used'],
            'active'    => ['success', 'Aktif'],
            'inactive'  => ['secondary', 'Nonaktif'],
            'draft'     => ['secondary', 'Draft'],
            'published' => ['success', 'Published'],
            'archived'  => ['dark', 'Arsip'],
            'success'   => ['success', 'Berhasil'],
            'rejected'  => ['danger', 'Ditolak'],
        ];
        [$color, $label] = $map[$status] ?? ['light', ucfirst((string) $status)];

        return '<span class="badge text-bg-' . $color . '">' . esc($label) . '</span>';
    }
}

if (! function_exists('log_activity')) {
    /** NFR-015: catat aktivitas penting. */
    function log_activity(string $activity, ?string $description = null, ?int $userId = null): void
    {
        try {
            $request = service('request');
            (new ActivityLogModel())->insert([
                'user_id'     => $userId ?? auth_id(),
                'activity'    => $activity,
                'description' => $description,
                'ip_address'  => method_exists($request, 'getIPAddress') ? $request->getIPAddress() : null,
                'user_agent'  => method_exists($request, 'getUserAgent') ? substr((string) $request->getUserAgent(), 0, 255) : null,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Gagal mencatat activity log: ' . $e->getMessage());
        }
    }
}

if (! function_exists('db_lock')) {
    /** Klausa penguncian baris: " FOR UPDATE" di MySQL/MariaDB, kosong di SQLite (sudah serial). */
    function db_lock(): string
    {
        return db_connect()->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
    }
}

if (! function_exists('current_city')) {
    /** Kota pilihan pengunjung (disimpan di session / cookie), default kota pertama. */
    function current_city(): ?array
    {
        static $cache = false;
        if ($cache !== false) {
            return $cache;
        }
        $model = new \App\Models\CityModel();
        $slug  = session('city') ?: service('request')->getCookie('tk_city');
        $city  = $slug ? $model->where('slug', (string) $slug)->where('status', 'active')->first() : null;
        $city ??= $model->where('status', 'active')->orderBy('sort_order')->orderBy('name')->first();

        return $cache = $city;
    }
}

if (! function_exists('durasi')) {
    function durasi($minutes): string
    {
        $m = (int) $minutes;
        if ($m <= 0) {
            return '';
        }

        return ($m >= 60 ? intdiv($m, 60) . 'j ' : '') . ($m % 60 ? ($m % 60) . 'm' : '');
    }
}

if (! function_exists('hari_tanggal')) {
    /** ['hari' => 'Sab', 'tgl' => '6', 'bln' => 'Des'] untuk strip tanggal. */
    function hari_tanggal(string $date): array
    {
        $ts    = strtotime($date);
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $hari  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $label = $date === date('Y-m-d') ? 'Hari ini' : ($date === date('Y-m-d', strtotime('+1 day')) ? 'Besok' : $hari[(int) date('w', $ts)]);

        return ['hari' => $label, 'tgl' => date('j', $ts), 'bln' => $bulan[(int) date('n', $ts)]];
    }
}

if (! function_exists('age_badge')) {
    function age_badge(?string $rating): string
    {
        if (! $rating) {
            return '';
        }
        $cls = match (strtoupper($rating)) {
            'SU'    => 'age-su',
            '13+'   => 'age-13',
            '17+'   => 'age-17',
            '21+'   => 'age-21',
            default => 'age-su',
        };

        return '<span class="age-badge ' . $cls . '">' . esc(strtoupper($rating)) . '</span>';
    }
}

if (! function_exists('db_now')) {
    /** Waktu sekarang (zona waktu aplikasi) sebagai literal SQL ber-quote – portabel MySQL & SQLite. */
    function db_now(): string
    {
        return "'" . date('Y-m-d H:i:s') . "'";
    }
}

if (! function_exists('promo_url')) {
    function promo_url(?string $image): string
    {
        if ($image && is_file(FCPATH . 'uploads/promos/' . $image)) {
            return base_url('uploads/promos/' . $image);
        }

        return base_url('assets/img/poster-default.svg');
    }
}

if (! function_exists('status_pill')) {
    function status_pill(?string $status): string
    {
        $labels = [
            'pending' => 'Menunggu pembayaran', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan',
            'refunded' => 'Dikembalikan', 'valid' => 'Aktif', 'used' => 'Sudah dipakai', 'failed' => 'Gagal',
        ];

        return '<span class="tk-status-pill st-' . esc((string) $status) . '">' . esc($labels[$status] ?? ucfirst((string) $status)) . '</span>';
    }
}

if (! function_exists('backdrop_url')) {
    /**
     * Foto lebar tanpa teks untuk latar hero ({poster}-wide.jpg). Bila tidak ada,
     * kembali ke poster biasa.
     */
    function backdrop_url(?string $poster): string
    {
        if ($poster) {
            $wide = preg_replace('/\.(jpe?g|png|webp|svg)$/i', '', $poster) . '-wide.jpg';
            if (is_file(FCPATH . 'uploads/posters/' . $wide)) {
                return base_url('uploads/posters/' . $wide);
            }
        }

        return poster_url($poster);
    }
}

if (! function_exists('category_photo_url')) {
    /** Foto kategori (uploads/categories/{slug}.jpg) atau null bila belum ada. */
    function category_photo_url(string $slug): ?string
    {
        $f = 'uploads/categories/' . basename($slug) . '.jpg';

        return is_file(FCPATH . $f) ? base_url($f) : null;
    }
}

if (! function_exists('harga')) {
    /** Harga tiket untuk tampilan publik: 0 ditampilkan "Gratis". */
    function harga($amount): string
    {
        return (float) $amount <= 0 ? 'Gratis' : rupiah($amount);
    }
}
