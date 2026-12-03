<?php

use App\Services\PromoService;
use App\Services\SeatMapService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Denah kursi (spesifikasi teks -> JSON) dan perhitungan diskon promo.
 *
 * @internal
 */
final class SeatMapAndPromoTest extends CIUnitTestCase
{
    public function testSpesifikasiDenahMenghasilkanBarisZonaDanKapasitas(): void
    {
        $map = SeatMapService::fromSpec("A-B | VIP | 10 | 5\nC-F | REG | 12 | 3,9 | 1\n# komentar diabaikan");

        $this->assertCount(6, $map['rows']);
        $this->assertSame(['VIP', 'REG'], array_keys($map['zones']));
        $this->assertSame([5], $map['rows'][0]['gaps']);
        $this->assertSame([1], $map['rows'][2]['blocked']);
        // 2 x 10 VIP + 4 x (12 - 1 diblokir) REG
        $this->assertSame(64, SeatMapService::capacity($map));
        $this->assertSame(['VIP' => 20, 'REG' => 44], SeatMapService::zoneCounts($map));

        $seats = SeatMapService::seats($map);
        $this->assertArrayHasKey('A1', $seats);
        $this->assertArrayNotHasKey('C1', $seats, 'Kursi diblokir tidak boleh dijual');
        $this->assertSame('REG', $seats['F12']);
    }

    public function testToSpecBolakBalik(): void
    {
        $spec = "A-B | VIP | 10 | 5\nC-F | REG | 12 | 3,9 | 1";
        $map  = SeatMapService::fromSpec($spec);
        $this->assertSame($map['rows'], SeatMapService::fromSpec(SeatMapService::toSpec($map))['rows']);
    }

    public function testBarisGandaDitolak(): void
    {
        $this->expectException(RuntimeException::class);
        SeatMapService::fromSpec("A-C | VIP | 10\nC | REG | 10");
    }

    public function testFormatTidakValidDitolak(): void
    {
        $this->expectException(RuntimeException::class);
        SeatMapService::fromSpec('A | VIP');
    }

    public function testDiskonPersenDenganBatasMaksimal(): void
    {
        $promo = ['discount_type' => 'percent', 'discount_value' => 20, 'max_discount' => 50000, 'min_purchase' => 0];
        $this->assertSame(20000.0, PromoService::discountFor($promo, 100000));
        $this->assertSame(50000.0, PromoService::discountFor($promo, 1000000));
    }

    public function testDiskonNominalDanMinimalTransaksi(): void
    {
        $promo = ['discount_type' => 'fixed', 'discount_value' => 25000, 'max_discount' => null, 'min_purchase' => 150000];
        $this->assertSame(0.0, PromoService::discountFor($promo, 100000));
        $this->assertSame(25000.0, PromoService::discountFor($promo, 150000));
    }

    public function testDiskonTidakMelebihiSubtotal(): void
    {
        $promo = ['discount_type' => 'fixed', 'discount_value' => 80000, 'max_discount' => null, 'min_purchase' => 0];
        $this->assertSame(50000.0, PromoService::discountFor($promo, 50000));
    }
}
