<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\UserModel;

/**
 * Filter dasar RBAC (FR-006). Subclass menentukan role yang diizinkan.
 * Akun yang dinonaktifkan (FR-007) otomatis dikeluarkan dari sesi.
 */
abstract class RoleFilter implements FilterInterface
{
    /** @var list<string> kosong = semua role yang login */
    protected array $roles = [];

    public function before(RequestInterface $request, $arguments = null)
    {
        helper(['tiketin', 'url']);
        $user = session('user');

        if (! $user) {
            if (strtolower($request->getMethod()) === 'get') {
                $query = $request->getUri()->getQuery();
                session()->set('redirect_after_login', current_url() . ($query !== '' ? '?' . $query : ''));
            }

            return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        // Periksa ulang status akun secara berkala (setiap 5 menit).
        if ((session('user_checked_at') ?? 0) < time() - 300) {
            $fresh = (new UserModel())->find($user['id']);
            if (! $fresh || $fresh['status'] !== 'active') {
                session()->destroy();

                return redirect()->to(site_url('login'))->with('error', 'Akun Anda tidak aktif.');
            }
            session()->set('user_checked_at', time());
        }

        $roles = $arguments ?: $this->roles;
        if ($roles !== [] && ! in_array($user['role'], $roles, true)) {
            return redirect()->to(dashboard_url($user['role']))
                ->with('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
