<?php

use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use App\Services\TicketService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Unit test PRD 12.1: penghitungan stok & harga, kode unik tiket.
 * Jalankan: vendor/bin/phpunit tests/unit
 *
 * @internal
 */
final class BookingCalculationTest extends CIUnitTestCase
{
    public function testTotalSesuaiContohPrd(): void
    {
        // PRD 11.1: VIP Rp250.000 x 2 + admin Rp5.000 - diskon 0 = Rp505.000
        $r = BookingService::calculateTotal([['price' => 250000, 'quantity' => 2]], 5000, 0);
        $this->assertSame(500000.0, $r['subtotal']);
        $this->assertSame(505000.0, $r['total']);
    }

    public function testTotalBeberapaKategoriDanDiskon(): void
    {
        $r = BookingService::calculateTotal([
            ['price' => '150000.00', 'quantity' => 1],
            ['price' => 75000, 'quantity' => 3],
        ], 5000, 10000);
        $this->assertSame(375000.0, $r['subtotal']);
        $this->assertSame(370000.0, $r['total']);
    }

    public function testTotalTidakPernahNegatif(): void
    {
        $this->assertSame(0.0, BookingService::calculateTotal([['price' => 1000, 'quantity' => 1]], 0, 5000)['total']);
    }

    public function testStokTersedia(): void
    {
        // Available = Quota - Reserved - Sold
        $this->assertSame(70, BookingService::available(100, 10, 20));
        $this->assertSame(0, BookingService::available(100, 50, 60));
    }

    public function testPeriodePenjualan(): void
    {
        $now = strtotime('2026-12-03 12:00:00');
        $t   = ['status' => 'active', 'sale_start' => '2026-12-01 00:00:00', 'sale_end' => '2026-12-10 23:59:59'];
        $this->assertTrue(TicketCategoryModel::isOnSale($t, $now));
        $this->assertFalse(TicketCategoryModel::isOnSale(['status' => 'inactive'] + $t, $now));
        $this->assertFalse(TicketCategoryModel::isOnSale(['sale_start' => '2026-12-05 00:00:00'] + $t, $now));
    }

    public function testKodeDanTokenUnik(): void
    {
        $this->assertMatchesRegularExpression('/^TKT-\d{6}-[A-F0-9]{6}$/', BookingService::generateCode());
        $this->assertMatchesRegularExpression('/^TIX-[A-F0-9]{10}$/', TicketService::generateTicketCode());

        $tokens = [];
        for ($i = 0; $i < 1000; $i++) {
            $tokens[] = TicketService::generateQrToken();
        }
        $this->assertCount(1000, array_unique($tokens));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{48}$/', $tokens[0]);
    }
}
