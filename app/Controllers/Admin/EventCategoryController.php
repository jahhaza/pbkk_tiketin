<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventCategoryModel;

class EventCategoryController extends BaseController
{
    public function index()
    {
        $db = db_connect();

        return view('admin/categories/index', [
            'title'      => 'Kategori Acara',
            'categories' => $db->table('event_categories')
                ->select('event_categories.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = event_categories.id AND e.deleted_at IS NULL) AS total_events', false)
                ->where('event_categories.deleted_at', null)->orderBy('event_categories.id')->get()->getResultArray(),
        ]);
    }

    public function create()
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        (new EventCategoryModel())->insert($this->payload());

        return redirect()->back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->validate($this->rules($id))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        (new EventCategoryModel())->update($id, $this->payload());

        return redirect()->back()->with('success', 'Kategori diperbarui.');
    }

    public function delete(int $id)
    {
        $used = db_connect()->table('events')->where('category_id', $id)->where('deleted_at', null)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('error', 'Kategori masih digunakan oleh acara.');
        }
        (new EventCategoryModel())->delete($id);

        return redirect()->back()->with('success', 'Kategori dihapus.');
    }

    private function rules(?int $id = null): array
    {
        return [
            'category_name' => 'required|max_length[100]',
            'icon'          => 'permit_empty|alpha_dash|max_length[50]',
            'description'   => 'permit_empty|max_length[255]',
        ];
    }

    private function payload(): array
    {
        $name = trim((string) $this->request->getPost('category_name'));

        return [
            'category_name' => $name,
            'slug'          => url_title($name, '-', true),
            'icon'          => $this->request->getPost('icon') ?: 'tag',
            'description'   => $this->request->getPost('description') ?: null,
        ];
    }
}
