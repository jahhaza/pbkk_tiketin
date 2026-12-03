<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;

/** FR-001 s.d. FR-004: registrasi, login, logout, lupa & reset password. */
class AuthController extends BaseController
{
    public function login()
    {
        return view('auth/login', ['title' => 'Masuk']);
    }

    public function processLogin()
    {
        if (! $this->validate([
            'email'    => 'required|valid_email',
            'password' => 'required',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Pembatasan percobaan login sederhana (per IP) untuk mencegah brute force.
        $throttler = service('throttler');
        if ($throttler->check(md5('login-' . $this->request->getIPAddress()), 10, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan login. Coba lagi 1 menit lagi.');
        }

        $users = new UserModel();
        $user  = $users->findByEmail((string) $this->request->getPost('email'));

        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            log_activity('auth.login_failed', 'Login gagal untuk ' . $this->request->getPost('email'), $user['id'] ?? null);

            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Hubungi admin.');
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $users->update($user['id'], ['password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        }
        $users->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        $redirect = session('redirect_after_login');
        session()->regenerate(true);
        session()->set([
            'user' => [
                'id'    => (int) $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'role'  => $user['role_name'],
            ],
            'user_checked_at' => time(),
        ]);
        session()->remove('redirect_after_login');
        log_activity('auth.login', 'Login berhasil', (int) $user['id']);

        return redirect()->to($redirect ?: ($user['role_name'] === 'customer' ? site_url('/') : dashboard_url($user['role_name'])))->with('success', 'Selamat datang, ' . $user['name'] . '!');
    }

    public function register()
    {
        return view('auth/register', ['title' => 'Daftar Akun']);
    }

    public function processRegister()
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[100]',
            'email'            => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'            => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ];
        $messages = ['email' => ['is_unique' => 'Email sudah terdaftar.']];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = (new UserModel())->insert([
            'role_id'  => (new RoleModel())->idByName('customer'),
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => $this->request->getPost('phone') ?: null,
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);
        log_activity('auth.register', 'Registrasi akun customer baru', (int) $id);

        return redirect()->to(site_url('login'))->with('success', 'Registrasi berhasil. Silakan masuk.');
    }

    public function logout()
    {
        log_activity('auth.logout', 'Logout');
        session()->destroy();

        return redirect()->to(site_url('login'))->with('success', 'Anda telah keluar.');
    }

    public function forgot()
    {
        return view('auth/forgot', ['title' => 'Lupa Password']);
    }

    public function processForgot()
    {
        if (! $this->validate(['email' => 'required|valid_email'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $users = new UserModel();
        $user  = $users->findByEmail((string) $this->request->getPost('email'));
        $msg   = 'Jika email terdaftar, tautan reset password telah dikirim.';

        if ($user && $user['status'] === 'active') {
            $token = bin2hex(random_bytes(32));
            $users->update($user['id'], [
                'reset_token'   => hash('sha256', $token),
                'reset_expires' => date('Y-m-d H:i:s', time() + 3600),
            ]);
            $link  = site_url('reset-password/' . $token);
            $email = service('email');
            $email->setTo($user['email']);
            $email->setSubject('Reset Password TIKETIN');
            $email->setMessage(view('emails/reset_password', ['user' => $user, 'link' => $link]));
            if (! @$email->send()) {
                log_message('info', 'Reset link (email belum dikonfigurasi): ' . $link);
                if (ENVIRONMENT === 'development') {
                    $msg .= ' [Mode development] Tautan: ' . $link;
                }
            }
        }

        return redirect()->to(site_url('login'))->with('success', $msg);
    }

    public function reset(string $token)
    {
        $user = $this->userByResetToken($token);
        if (! $user) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Tautan reset tidak valid atau kedaluwarsa.');
        }

        return view('auth/reset', ['title' => 'Reset Password', 'token' => $token]);
    }

    public function processReset()
    {
        $token = (string) $this->request->getPost('token');
        $user  = $this->userByResetToken($token);
        if (! $user) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Tautan reset tidak valid atau kedaluwarsa.');
        }
        if (! $this->validate([
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        (new UserModel())->update($user['id'], [
            'password'      => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'reset_token'   => null,
            'reset_expires' => null,
        ]);
        log_activity('auth.reset_password', 'Password direset', (int) $user['id']);

        return redirect()->to(site_url('login'))->with('success', 'Password berhasil diubah. Silakan masuk.');
    }

    private function userByResetToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return (new UserModel())->where('reset_token', hash('sha256', $token))
            ->where('reset_expires >=', date('Y-m-d H:i:s'))->first();
    }
}
