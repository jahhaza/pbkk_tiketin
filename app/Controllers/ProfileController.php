<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\UserModel;

/** Halaman profil: data akun, ubah password, riwayat aktivitas (PRD 9.2). */
class ProfileController extends BaseController
{
    public function index()
    {
        return view(auth_role() === 'customer' ? 'customer/profile' : 'admin/profile', [
            'title'      => 'Profil Saya',
            'account'    => (new UserModel())->find(auth_id()),
            'activities' => (new ActivityLogModel())->where('user_id', auth_id())->orderBy('id', 'DESC')->findAll(15),
        ]);
    }

    public function update()
    {
        if (! $this->validate([
            'name'  => 'required|min_length[3]|max_length[100]',
            'phone' => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = ['name' => trim((string) $this->request->getPost('name')), 'phone' => $this->request->getPost('phone') ?: null];
        (new UserModel())->update(auth_id(), $data);
        session()->set('user', array_merge(auth_user(), $data));
        log_activity('profile.update', 'Memperbarui profil');

        return redirect()->back()->with('success', 'Profil diperbarui.');
    }

    public function password()
    {
        if (! $this->validate([
            'current_password' => 'required',
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        $users = new UserModel();
        $user  = $users->find(auth_id());
        if (! password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->with('error', 'Password lama salah.');
        }
        $users->update(auth_id(), ['password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        log_activity('profile.password', 'Mengubah password');

        return redirect()->back()->with('success', 'Password berhasil diubah.');
    }
}
