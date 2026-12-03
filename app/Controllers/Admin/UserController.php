<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** FR-005, FR-007: kelola akun pengguna & role (khusus Super Admin). */
class UserController extends BaseController
{
    public function index()
    {
        $role  = (string) $this->request->getGet('role');
        $model = (new UserModel())->withRole();
        if ($role !== '') {
            $model->where('roles.role_name', $role);
        }

        return view('admin/users/index', [
            'title' => 'Data Pengguna',
            'users' => $model->orderBy('users.id', 'DESC')->findAll(),
            'roles' => (new RoleModel())->findAll(),
            'role'  => $role,
        ]);
    }

    public function new()
    {
        return view('admin/users/form', ['title' => 'Tambah Pengguna', 'account' => null, 'roles' => (new RoleModel())->findAll()]);
    }

    public function create()
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data             = $this->payload();
        $data['password'] = password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT);
        (new UserModel())->insert($data);
        log_activity('user.create', "Membuat akun {$data['email']}");

        return redirect()->to(site_url('admin/users'))->with('success', 'Pengguna ditambahkan.');
    }

    public function edit(int $id)
    {
        return view('admin/users/form', ['title' => 'Edit Pengguna', 'account' => $this->findUser($id), 'roles' => (new RoleModel())->findAll()]);
    }

    public function update(int $id)
    {
        $this->findUser($id);
        if (! $this->validate($this->rules($id))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload();
        if ($this->request->getPost('password')) {
            $data['password'] = password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT);
        }
        if ($id === auth_id()) {
            unset($data['role_id'], $data['status']); // cegah admin mengunci dirinya sendiri
        }
        (new UserModel())->update($id, $data);
        log_activity('user.update', "Mengubah akun {$data['email']}");

        return redirect()->to(site_url('admin/users'))->with('success', 'Pengguna diperbarui.');
    }

    public function toggle(int $id)
    {
        $user = $this->findUser($id);
        if ($id === auth_id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $status = $user['status'] === 'active' ? 'inactive' : 'active';
        (new UserModel())->update($id, ['status' => $status]);
        log_activity('user.toggle', "Akun {$user['email']} menjadi {$status}");

        return redirect()->back()->with('success', 'Status akun diperbarui.');
    }

    public function delete(int $id)
    {
        $user = $this->findUser($id);
        if ($id === auth_id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }
        (new UserModel())->delete($id); // soft delete, histori transaksi tetap aman
        log_activity('user.delete', "Menghapus akun {$user['email']}");

        return redirect()->back()->with('success', 'Pengguna dihapus.');
    }

    private function findUser(int $id): array
    {
        $user = (new UserModel())->withRole()->where('users.id', $id)->first();
        if (! $user) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $user;
    }

    private function rules(?int $id = null): array
    {
        return [
            'name'     => 'required|min_length[3]|max_length[100]',
            'email'    => 'required|valid_email|is_unique[users.email,id,' . ($id ?? 0) . ']',
            'phone'    => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'role_id'  => 'required|is_not_unique[roles.id]',
            'status'   => 'required|in_list[active,inactive]',
            'password' => $id ? 'permit_empty|min_length[8]' : 'required|min_length[8]',
        ];
    }

    private function payload(): array
    {
        return [
            'name'    => trim((string) $this->request->getPost('name')),
            'email'   => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'   => $this->request->getPost('phone') ?: null,
            'role_id' => (int) $this->request->getPost('role_id'),
            'status'  => (string) $this->request->getPost('status'),
        ];
    }
}
