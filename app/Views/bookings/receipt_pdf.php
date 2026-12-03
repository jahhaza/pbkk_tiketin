<!doctype html>
<html><head><meta charset="utf-8"><style>
body{font-family:Helvetica,Arial,sans-serif;font-size:12px;color:#0f172a}
.head{background:#123B72;color:#fff;padding:16px}.head h1{margin:0;font-size:22px}
table{width:100%;border-collapse:collapse;margin-top:10px}th,td{padding:6px;border-bottom:1px solid #e2e8f0;text-align:left}
.r{text-align:right}.tot td{font-weight:bold;font-size:14px}.muted{color:#64748b}.box{padding:16px}
.badge{display:inline-block;background:#16a34a;color:#fff;padding:3px 8px;border-radius:4px}
</style></head><body>
<div class="head"><h1>TIKETIN</h1><div>Bukti Transaksi / Invoice</div></div>
<div class="box">
    <table>
        <tr><td><b>Kode Booking</b><br><?= esc($booking['booking_code']) ?></td><td><b>Tanggal Bayar</b><br><?= date('d/m/Y H:i', strtotime($booking['paid_at'] ?? 'now')) ?></td><td class="r"><span class="badge">LUNAS</span></td></tr>
        <tr><td><b>Pemesan</b><br><?= esc($booking['customer_name']) ?><br><?= esc($booking['customer_email']) ?></td><td colspan="2"><b>Acara</b><br><?= esc($booking['event_name']) ?><br><?= tgl_indo($booking['event_date'], true) ?> · <?= esc($booking['venue']) ?></td></tr>
    </table>
    <table>
        <tr><th>Tiket</th><th class="r">Qty</th><th class="r">Harga</th><th class="r">Subtotal</th></tr>
        <?php foreach ($items as $it): ?><tr><td><?= esc($it['ticket_name']) ?></td><td class="r"><?= $it['quantity'] ?></td><td class="r"><?= rupiah($it['unit_price']) ?></td><td class="r"><?= rupiah($it['subtotal']) ?></td></tr><?php endforeach ?>
        <tr><td colspan="3" class="r">Subtotal</td><td class="r"><?= rupiah($booking['subtotal']) ?></td></tr>
        <tr><td colspan="3" class="r">Biaya admin</td><td class="r"><?= rupiah($booking['admin_fee']) ?></td></tr>
        <tr><td colspan="3" class="r">Diskon</td><td class="r">-<?= rupiah($booking['discount']) ?></td></tr>
        <tr class="tot"><td colspan="3" class="r">TOTAL</td><td class="r"><?= rupiah($booking['total_amount']) ?></td></tr>
    </table>
    <?php if ($payment): ?>
        <p class="muted">Metode: <?= esc($methods[$payment['payment_method']] ?? $payment['payment_method']) ?> · Ref: <?= esc($payment['payment_reference']) ?></p>
    <?php endif ?>
    <p class="muted">Dokumen ini dibuat otomatis oleh sistem TIKETIN dan sah tanpa tanda tangan.</p>
</div>
</body></html>
