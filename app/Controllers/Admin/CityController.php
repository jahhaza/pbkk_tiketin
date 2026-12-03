<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CityModel;

/** Master kota (dipakai pemilih kota di aplikasi publik). Khusus Super Admin. */
class CityController extends BaseController
{
    public function index()
    {
        return view('admin/cities/index', [
            'title'  => 'Kota',
            'cities' => db_connect()->table('cities')
                ->select("cities.*, (SELECT COUNT(*) FROM venues v WHERE v.city_id = cities.id AND v.deleted_at IS NULL) AS total_venues", false)
                ->orderBy('sort_order')->orderBy('name')->get()->getResultArray(),
        ]);
    }

    public function create()
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload();
        if ((new CityModel())->where('slug', $data['slug'])->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Kota dengan nama tersebut sudah ada.');
        }
        (new CityModel())->insert($data + ['status' => 'active']);
        log_activity('city.create', "Menambah kota {$data['name']}");

        return redirect()->back()->with('success', 'Kota ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload();
        if ((new CityModel())->where('slug', $data['slug'])->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kota dengan nama tersebut sudah ada.');
        }
        (new CityModel())->update($id, $data);

        return redirect()->back()->with('success', 'Kota diperbarui.');
    }

    public function toggle(int $id)
    {
        $model = new CityModel();
        $city  = $model->find($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $model->update($id, ['status' => $city['status'] === 'active' ? 'inactive' : 'active']);

        return redirect()->back()->with('success', 'Status kota diperbarui.');
    }

    public function delete(int $id)
    {
        $used = db_connect()->table('venues')->where('city_id', $id)->where('deleted_at', null)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('error', 'Kota masih memiliki venue. Nonaktifkan saja bila tidak dipakai.');
        }
        (new CityModel())->delete($id);

        return redirect()->back()->with('success', 'Kota dihapus.');
    }

    private function rules(): array
    {
        return [
            'name'       => 'required|max_length[80]',
            'region'     => 'permit_empty|max_length[80]',
            'sort_order' => 'permit_empty|integer',
        ];
    }

    private function payload(): array
    {
        $name = trim((string) $this->request->getPost('name'));

        return [
            'name'       => $name,
            'slug'       => url_title($name, '-', true),
            'region'     => trim((string) $this->request->getPost('region')) ?: null,
            'sort_order' => (int) $this->request->getPost('sort_order'),
        ];
    }
}
