<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto">
    <div style="background:#123B72;color:#fff;padding:18px;border-radius:10px 10px 0 0"><h2 style="margin:0">TIKETIN</h2><div>E-Ticket Anda sudah terbit</div></div>
    <div style="border:1px solid #e2e8f0;border-top:0;padding:18px;border-radius:0 0 10px 10px">
        <p>Halo <?= esc($booking['customer_name']) ?>, pembayaran untuk booking <b><?= esc($booking['booking_code']) ?></b> telah terverifikasi.</p>
        <p><b><?= esc($booking['event_name']) ?></b><br><?= tgl_indo($booking['event_date'], true) ?>, <?= jam($booking['start_time']) ?> WIB<br><?= esc($booking['venue']) ?></p>
        <table cellpadding="6" style="border-collapse:collapse;width:100%;font-size:14px">
            <tr style="background:#F1F5F9"><th align="left">Kode Tiket</th><th align="left">Peserta</th><th align="left">Kategori</th></tr>
            <?php foreach ($tickets as $t): ?><tr><td><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?></td><td><?= esc($t['ticket_name']) ?></td></tr><?php endforeach ?>
        </table>
        <p>E-ticket (PDF) terlampir. Anda juga dapat melihatnya di menu <a href="<?= site_url('customer/tickets') ?>">Tiket Saya</a>.</p>
        <p style="color:#64748b;font-size:12px">Satu tiket berlaku untuk satu peserta dan satu kali check-in. Jangan bagikan QR Code kepada orang lain.</p>
    </div>
</div>
