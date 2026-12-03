<?php

namespace App\Models;

use CodeIgniter\Model;

class PromotionModel extends Model
{
    protected $table          = 'promotions';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'title', 'slug', 'subtitle', 'description', 'terms', 'image', 'promo_code', 'discount_type',
        'discount_value', 'max_discount', 'min_purchase', 'quota', 'used_count', 'per_user_limit',
        'event_id', 'start_at', 'end_at', 'status',
    ];

    /** Promo yang sedang berjalan (ditampilkan ke publik). */
    public function running()
    {
        $now = date('Y-m-d H:i:s');

        return $this->where('status', 'active')->where('start_at <=', $now)->where('end_at >=', $now);
    }

    public function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        helper('url');
        $base = url_title($title, '-', true) ?: 'promo';
        $slug = $base;
        for ($i = 2; ; $i++) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
        }
    }
}
