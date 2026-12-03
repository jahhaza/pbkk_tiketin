<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\PromotionModel;
use RuntimeException;

/**
 * Promo & kode voucher.
 * Total = (Harga x Qty) + Admin Fee - Discount (PRD 11.2); diskon dihitung dari subtotal tiket.
 */
class PromoService
{
    /** Hitung diskon untuk subtotal tertentu (fungsi murni). */
    public static function discountFor(array $promo, float $subtotal): float
    {
        if ($subtotal < (float) $promo['min_purchase']) {
            return 0.0;
        }
        $value = (float) $promo['discount_value'];
        $disc  = $promo['discount_type'] === 'percent' ? $subtotal * $value / 100 : $value;
        if (! empty($promo['max_discount']) && (float) $promo['max_discount'] > 0) {
            $disc = min($disc, (float) $promo['max_discount']);
        }

        return round(min($disc, $subtotal), 2);
    }

    /** Validasi kode promo untuk booking pending milik user. */
    public function validate(string $code, array $booking, int $userId): array
    {
        $code  = strtoupper(trim($code));
        $promo = $code === '' ? null : (new PromotionModel())->running()->where('promo_code', $code)->first();
        if (! $promo) {
            throw new RuntimeException('Kode promo tidak ditemukan atau sudah tidak berlaku.');
        }
        if (! empty($promo['event_id']) && (int) $promo['event_id'] !== (int) $booking['event_id']) {
            throw new RuntimeException('Kode promo tidak berlaku untuk event ini.');
        }
        if ((float) $booking['subtotal'] < (float) $promo['min_purchase']) {
            throw new RuntimeException('Minimal transaksi untuk promo ini ' . rupiah($promo['min_purchase']) . '.');
        }

        $bookings = new BookingModel();
        if ($promo['quota'] !== null && (int) $promo['quota'] > 0) {
            $used = $bookings->where('promotion_id', $promo['id'])->whereIn('status', ['pending', 'paid'])
                ->where('id !=', $booking['id'])->countAllResults();
            if ($used >= (int) $promo['quota']) {
                throw new RuntimeException('Kuota promo sudah habis.');
            }
        }
        if ((int) $promo['per_user_limit'] > 0) {
            $mine = $bookings->where('promotion_id', $promo['id'])->where('user_id', $userId)
                ->whereIn('status', ['pending', 'paid'])->where('id !=', $booking['id'])->countAllResults();
            if ($mine >= (int) $promo['per_user_limit']) {
                throw new RuntimeException('Kamu sudah memakai promo ini sebelumnya.');
            }
        }

        $discount = self::discountFor($promo, (float) $booking['subtotal']);
        if ($discount <= 0) {
            throw new RuntimeException('Promo tidak memberikan potongan untuk transaksi ini.');
        }

        return ['promo' => $promo, 'discount' => $discount];
    }

    public function apply(array $booking, string $code, int $userId): array
    {
        if ($booking['status'] !== 'pending') {
            throw new RuntimeException('Promo hanya dapat dipakai untuk pesanan yang belum dibayar.');
        }
        $result = $this->validate($code, $booking, $userId);
        (new BookingService())->applyDiscount((int) $booking['id'], $result['discount'], (int) $result['promo']['id'], $result['promo']['promo_code']);
        log_activity('promo.apply', "Promo {$result['promo']['promo_code']} dipakai pada {$booking['booking_code']} (-" . rupiah($result['discount']) . ')', $userId);

        return $result;
    }

    public function remove(array $booking): void
    {
        if ($booking['status'] === 'pending') {
            (new BookingService())->applyDiscount((int) $booking['id'], 0, null, null);
        }
    }
}
