<?php

namespace Config;

/**
 * Registrar TIKETIN.
 *
 * Menambahkan alias filter dan mengaktifkan CSRF global tanpa harus
 * menimpa file app/Config/Filters.php bawaan CodeIgniter 4.
 * (Lihat README bagian "Konfigurasi Filter" jika ingin menambahkan manual.)
 */
class Registrar
{
    public static function Filters(): array
    {
        return [
            'aliases' => [
                'csrf'      => \CodeIgniter\Filters\CSRF::class,
                'toolbar'   => \CodeIgniter\Filters\DebugToolbar::class,
                'honeypot'  => \CodeIgniter\Filters\Honeypot::class,
                'secureheaders' => \CodeIgniter\Filters\SecureHeaders::class,
                'auth'      => \App\Filters\AuthFilter::class,
                'guest'     => \App\Filters\GuestFilter::class,
                'admin'     => \App\Filters\AdminFilter::class,
                'manager'   => \App\Filters\ManagerFilter::class,
                'officer'   => \App\Filters\OfficerFilter::class,
                'customer'  => \App\Filters\CustomerFilter::class,
            ],
            'globals' => [
                'before' => [
                    // NFR-004: CSRF Protection. Webhook dikecualikan (diverifikasi via signature).
                    'csrf' => ['except' => ['webhooks/*']],
                ],
                'after' => [
                    'secureheaders',
                ],
            ],
        ];
    }
}
