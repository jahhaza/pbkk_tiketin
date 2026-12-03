<!doctype html>
<html><head><meta charset="utf-8"><style>
@page { margin: 28px; }
body{font-family:Helvetica,Arial,sans-serif;color:#0f172a;font-size:12px}
.ticket{border:2px solid #123B72;border-radius:12px;overflow:hidden;page-break-after:always}
.ticket:last-child{page-break-after:auto}
.head{background:#123B72;color:#fff;padding:18px}
.head h1{margin:4px 0;font-size:22px}.brand{font-weight:bold;letter-spacing:1px;color:#F59E0B}
table{width:100%;border-collapse:collapse}td{vertical-align:top;padding:6px 10px}
.label{color:#64748b;font-size:10px;text-transform:uppercase}.val{font-size:13px;font-weight:bold}
.qr{text-align:center;padding:16px}.qr img{width:190px;height:190px}
.foot{background:#F1F5F9;padding:10px 18px;font-size:10px;color:#475569}
.status{display:inline-block;padding:3px 10px;border-radius:4px;background:#16a34a;color:#fff;font-size:11px}
</style></head><body>
<?php foreach ($tickets as $t): ?>
<div class="ticket">
    <div class="head">
        <span class="brand">TIKETIN</span> &nbsp;·&nbsp; E-TICKET
        <h1><?= esc($t['event_name']) ?></h1>
        <?= tgl_indo($t['event_date'], true) ?> · <?= jam($t['start_time']) ?><?= $t['end_time'] ? ' – ' . jam($t['end_time']) : '' ?> WIB
    </div>
    <table>
        <tr>
            <td style="width:58%">
                <table>
                    <tr><td><div class="label">No. Tiket</div><div class="val"><?= esc($t['ticket_code']) ?></div></td><td><div class="label">No. Booking</div><div class="val"><?= esc($t['booking_code']) ?></div></td></tr>
                    <tr><td colspan="2"><div class="label">Nama Peserta</div><div class="val"><?= esc($t['attendee_name']) ?></div></td></tr>
                    <?php if (! empty($t['seat_label']) || ! empty($t['hall_name'])): ?><tr><td><div class="label">Hall</div><div class="val"><?= esc($t['hall_name'] ?? '-') ?></div></td><td><div class="label">Kursi</div><div class="val" style="font-size:18px"><?= esc($t['seat_label'] ?? 'Bebas') ?></div></td></tr><?php endif ?>
                    <tr><td><div class="label">Kategori Tiket</div><div class="val"><?= esc($t['ticket_name']) ?></div></td><td><div class="label">Status</div><span class="status"><?= strtoupper(esc($t['status'])) ?></span></td></tr>
                    <tr><td colspan="2"><div class="label">Lokasi</div><div class="val"><?= esc($t['venue']) ?></div><div><?= esc($t['address'] ?? '') ?><?= ! empty($t['city']) ? ', ' . esc($t['city']) : '' ?></div></td></tr>
                </table>
            </td>
            <td class="qr">
                <?php if (! empty($t['qr'])): ?><img src="<?= $t['qr'] ?>" alt="QR"><?php else: ?><div style="padding:40px;border:1px dashed #94a3b8">QR: <?= esc($t['qr_token']) ?></div><?php endif ?>
                <div class="label" style="margin-top:6px">Pindai saat check-in</div>
            </td>
        </tr>
    </table>
    <div class="foot">Satu tiket berlaku untuk satu peserta dan satu kali check-in. Tiket yang sudah dipindai tidak dapat digunakan kembali. Diterbitkan: <?= date('d/m/Y H:i', strtotime($t['issued_at'])) ?></div>
</div>
<?php endforeach ?>
</body></html>
