<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\PosterArt;
use App\Models\EventModel;
use App\Models\PromotionModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Promo & kode voucher (halaman Promo + kode diskon di checkout). Khusus Super Admin. */
class PromotionController extends BaseController
{
    public function index()
    {
        return view('admin/promotions/index', [
            'title'  => 'Promo & Voucher',
            'promos' => (new PromotionModel())->select('promotions.*, events.event_name')
                ->join('events', 'events.id = promotions.event_id', 'left')
                ->orderBy('promotions.end_at', 'DESC')->findAll(),
        ]);
    }

    public function new()
    {
        return view('admin/promotions/form', ['title' => 'Tambah Promo', 'promo' => null, 'events' => $this->events()]);
    }

    public function create()
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $model = new PromotionModel();
        $data  = $this->payload();
        if ($data['promo_code'] && $model->where('promo_code', $data['promo_code'])->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Kode promo sudah dipakai promo lain.');
        }
        $data['slug']       = $model->uniqueSlug($data['title']);
        $data['used_count'] = 0;
        $data['image']      = $this->handleImage() ?? $this->generateBanner($data);
        $model->insert($data);
        log_activity('promo.create', "Membuat promo {$data['title']}");

        return redirect()->to(site_url('admin/promotions'))->with('success', 'Promo tersimpan.');
    }

    public function edit(int $id)
    {
        return view('admin/promotions/form', ['title' => 'Edit Promo', 'promo' => $this->findPromo($id), 'events' => $this->events()]);
    }

    public function update(int $id)
    {
        $promo = $this->findPromo($id);
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $model = new PromotionModel();
        $data  = $this->payload();
        if ($data['promo_code'] && $model->where('promo_code', $data['promo_code'])->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Kode promo sudah dipakai promo lain.');
        }
        $data['slug'] = $model->uniqueSlug($data['title'], $id);
        if ($img = $this->handleImage()) {
            $data['image'] = $img;
        } elseif ($this->request->getPost('regen_banner')) {
            $data['image'] = $this->generateBanner($data + ['id' => $id]);
        }
        $model->update($id, $data);
        log_activity('promo.update', "Mengubah promo {$data['title']}");

        return redirect()->to(site_url('admin/promotions'))->with('success', 'Promo diperbarui.');
    }

    public function toggle(int $id)
    {
        $p = $this->findPromo($id);
        (new PromotionModel())->update($id, ['status' => $p['status'] === 'active' ? 'inactive' : 'active']);

        return redirect()->back()->with('success', 'Status promo diperbarui.');
    }

    public function delete(int $id)
    {
        $p = $this->findPromo($id);
        (new PromotionModel())->delete($id);
        log_activity('promo.delete', "Menghapus promo {$p['title']}");

        return redirect()->back()->with('success', 'Promo dihapus.');
    }

    // ------------------------------------------------------------------

    private function findPromo(int $id): array
    {
        return (new PromotionModel())->find($id) ?? throw PageNotFoundException::forPageNotFound();
    }

    private function events(): array
    {
        return (new EventModel())->select('id, event_name')->whereIn('status', ['published', 'pending', 'draft'])->orderBy('event_name')->findAll();
    }

    private function rules(): array
    {
        return [
            'title'          => 'required|max_length[150]',
            'subtitle'       => 'permit_empty|max_length[200]',
            'description'    => 'permit_empty|max_length[5000]',
            'terms'          => 'permit_empty|max_length[5000]',
            'promo_code'     => 'permit_empty|alpha_numeric|max_length[30]',
            'discount_type'  => 'required|in_list[percent,fixed]',
            'discount_value' => 'required|decimal|greater_than[0]',
            'max_discount'   => 'permit_empty|decimal',
            'min_purchase'   => 'permit_empty|decimal',
            'quota'          => 'permit_empty|is_natural',
            'per_user_limit' => 'permit_empty|is_natural',
            'event_id'       => 'permit_empty|is_not_unique[events.id]',
            'start_at'       => 'required',
            'end_at'         => 'required',
            'status'         => 'required|in_list[active,inactive]',
            'image'          => 'permit_empty|is_image[image]|max_size[image,2048]|mime_in[image,image/jpeg,image/png,image/webp]',
        ];
    }

    private function payload(): array
    {
        $p     = fn (string $k) => trim((string) $this->request->getPost($k));
        $type  = $p('discount_type');
        $value = (float) $p('discount_value');
        $start = date('Y-m-d H:i:s', strtotime($p('start_at')));
        $end   = date('Y-m-d H:i:s', strtotime($p('end_at')));
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }

        return [
            'title'          => $p('title'),
            'subtitle'       => $p('subtitle') ?: null,
            'description'    => $p('description') ?: null,
            'terms'          => $p('terms') ?: null,
            'promo_code'     => strtoupper($p('promo_code')) ?: null,
            'discount_type'  => $type,
            'discount_value' => $type === 'percent' ? min(100, $value) : $value,
            'max_discount'   => $p('max_discount') !== '' ? (float) $p('max_discount') : null,
            'min_purchase'   => (float) $p('min_purchase'),
            'quota'          => $p('quota') !== '' ? (int) $p('quota') : null,
            'per_user_limit' => (int) $p('per_user_limit'), // 0 = tanpa batas
            'event_id'       => $p('event_id') !== '' ? (int) $p('event_id') : null,
            'start_at'       => $start,
            'end_at'         => $end,
            'status'         => $p('status'),
        ];
    }

    private function handleImage(): ?string
    {
        $file = $this->request->getFile('image');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $name = $file->getRandomName();
        $file->move(FCPATH . 'uploads/promos', $name);

        return $name;
    }

    /** Banner otomatis bila admin tidak mengunggah gambar. */
    private function generateBanner(array $d): string
    {
        @mkdir(FCPATH . 'uploads/promos', 0775, true);
        $name = 'promo-' . bin2hex(random_bytes(6)) . '.svg';
        file_put_contents(FCPATH . 'uploads/promos/' . $name, PosterArt::banner($d['title'], (string) ($d['subtitle'] ?? ''), (string) ($d['promo_code'] ?? ''), random_int(0, 50)));

        return $name;
    }
}
