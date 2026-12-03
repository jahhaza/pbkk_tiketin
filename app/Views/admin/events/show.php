<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card stat-card p-3 mb-3">
            <div class="d-flex gap-3">
                <img src="<?= poster_url($event['poster']) ?>" width="200" class="rounded" style="aspect-ratio:16/9;object-fit:cover" alt="">
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between"><h5 class="fw-bold mb-1"><?= esc($event['event_name']) ?></h5><?= status_badge($event['status']) ?></div>
                    <div class="small text-muted"><?= esc($event['category_name']) ?> · Organizer: <?= esc($event['organizer_name']) ?></div>
                    <div class="small"><i class="bi bi-calendar-event"></i> <?= tgl_indo($event['event_date'], true) ?>, <?= jam($event['start_time']) ?>–<?= jam($event['end_time']) ?></div>
                    <div class="small"><i class="bi bi-geo-alt"></i> <?= esc($event['venue']) ?>, <?= esc($event['address']) ?> <?= esc($event['city']) ?></div>
                    <div class="mt-2 d-flex flex-wrap gap-1">
                        <a href="<?= site_url('admin/events/' . $event['id'] . '/edit') ?>" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i> Edit</a>
                        <?php if ($event['status'] === 'published'): ?><a href="<?= site_url('events/' . $event['slug']) ?>" target="_blank" class="btn btn-sm btn-light"><i class="bi bi-box-arrow-up-right"></i> Lihat publik</a><?php endif ?>
                        <?php if (auth_role() === 'admin' && $event['status'] === 'pending'): ?>
                            <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/status') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="published"><button class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Setujui & Publikasikan</button></form>
                            <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/status') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="draft"><button class="btn btn-sm btn-outline-danger">Kembalikan ke Draft</button></form>
                        <?php elseif ($event['status'] === 'draft'): ?>
                            <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/status') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="published"><button class="btn btn-sm btn-success"><?= auth_role() === 'admin' ? 'Publikasikan' : 'Ajukan Publikasi' ?></button></form>
                        <?php endif ?>
                        <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/delete') ?>" data-confirm="Hapus/arsipkan acara ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus/Arsip</button></form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card stat-card p-3 mb-3" id="schedules">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-semibold mb-0">Jadwal <span class="badge text-bg-light border"><?= count($schedules) ?></span></h6>
                <div class="d-flex gap-1">
                    <a href="?<?= service('request')->getGet('past') ? '' : 'past=1' ?>#schedules" class="btn btn-sm btn-light"><?= service('request')->getGet('past') ? 'Sembunyikan yang lewat' : 'Tampilkan yang lewat' ?></a>
                    <a href="<?= site_url('admin/events/' . $event['id'] . '/schedules/new') ?>" class="btn btn-sm btn-primary-tk"><i class="bi bi-calendar-plus"></i> Tambah Jadwal</a>
                </div>
            </div>
            <?php if (! $schedules): ?>
                <div class="text-muted small">Belum ada jadwal mendatang. Tambahkan jadwal (venue, hall, tanggal, jam) agar pembeli bisa memilih sesi &amp; kursi seperti di aplikasi bioskop.</div>
            <?php else: ?>
            <div class="table-responsive" style="max-height:420px">
                <table class="table table-sm align-middle">
                    <thead class="sticky-top bg-white"><tr><th>Tanggal</th><th>Jam</th><th>Venue / Hall</th><th>Kursi</th><th>Harga</th><th>Terjual</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($schedules as $s): ?>
                        <tr class="<?= (int) $s['id'] === $scheduleId ? 'table-primary' : '' ?>">
                            <td class="text-nowrap"><?= tgl_indo($s['show_date']) ?></td>
                            <td><?= jam($s['start_time']) ?><?= $s['end_time'] ? '–' . jam($s['end_time']) : '' ?></td>
                            <td class="small"><b><?= esc($s['venue_name']) ?></b>, <?= esc($s['city_name']) ?><br><span class="text-muted"><?= esc(trim(($s['hall_type'] ?? '') . ' ' . ($s['hall_name'] ?? ''))) ?: '-' ?></span></td>
                            <td class="small"><?= $s['seating'] === 'reserved' ? 'Bernomor' : 'Bebas' ?></td>
                            <td class="small text-nowrap"><?= $s['min_price'] !== null ? rupiah($s['min_price']) . ((float) $s['max_price'] > (float) $s['min_price'] ? '–' . rupiah($s['max_price']) : '') : '-' ?></td>
                            <td class="small"><?= (int) $s['sold'] ?>/<?= (int) $s['quota'] ?></td>
                            <td><?= $s['status'] === 'active' ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-danger">Batal</span>' ?></td>
                            <td class="text-nowrap">
                                <a href="?schedule=<?= $s['id'] ?>#tickets" class="btn btn-sm btn-light" title="Harga & kuota"><i class="bi bi-tags"></i></a>
                                <form class="d-inline" method="post" action="<?= site_url('admin/schedules/' . $s['id'] . '/status') ?>" data-confirm="<?= $s['status'] === 'active' ? 'Batalkan jadwal ini? Penjualan dihentikan.' : 'Aktifkan kembali jadwal?' ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= $s['status'] === 'active' ? 'cancelled' : 'active' ?>"><button class="btn btn-sm btn-light" title="<?= $s['status'] === 'active' ? 'Batalkan' : 'Aktifkan' ?>"><i class="bi bi-<?= $s['status'] === 'active' ? 'x-circle' : 'arrow-counterclockwise' ?>"></i></button></form>
                                <form class="d-inline" method="post" action="<?= site_url('admin/schedules/' . $s['id'] . '/delete') ?>" data-confirm="Hapus jadwal ini?"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger" title="Hapus"><i class="bi bi-trash"></i></button></form>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php endif ?>
        </div>

        <div class="card stat-card p-3" id="tickets">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-semibold mb-0">Kategori Tiket <span class="small text-muted fw-normal"><?= $scheduleId ? '· jadwal terpilih' : '· tanpa jadwal (pemesanan langsung)' ?></span></h6>
                <a href="<?= site_url('admin/events/' . $event['id'] . '/tickets/new' . ($scheduleId ? '?schedule=' . $scheduleId : '')) ?>" class="btn btn-sm btn-primary-tk"><i class="bi bi-plus-lg"></i> Tambah Kategori</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Kategori</th><th>Harga</th><th>Kuota</th><th>Reservasi</th><th>Terjual</th><th>Tersedia</th><th>Periode Jual</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($t['ticket_name']) ?><?= $t['zone'] ? ' <span class="badge text-bg-light border">zona ' . esc($t['zone']) . '</span>' : '' ?><div class="small text-muted">maks <?= $t['max_per_order'] ?>/pesanan</div></td>
                            <td><?= rupiah($t['price']) ?></td>
                            <td><?= number_format($t['quota']) ?></td>
                            <td><?= number_format($t['reserved_qty']) ?></td>
                            <td><?= number_format($t['sold_qty']) ?></td>
                            <td class="fw-semibold"><?= number_format(max(0, $t['available'])) ?></td>
                            <td class="small"><?= date('d/m/y H:i', strtotime($t['sale_start'])) ?><br><?= date('d/m/y H:i', strtotime($t['sale_end'])) ?></td>
                            <td><?= status_badge($t['status']) ?></td>
                            <td class="text-nowrap">
                                <a href="<?= site_url('admin/tickets/' . $t['id'] . '/edit') ?>" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                                <form class="d-inline" method="post" action="<?= site_url('admin/tickets/' . $t['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light" title="Aktif/Nonaktif"><i class="bi bi-toggle-<?= $t['status'] === 'active' ? 'on' : 'off' ?>"></i></button></form>
                                <form class="d-inline" method="post" action="<?= site_url('admin/tickets/' . $t['id'] . '/delete') ?>" data-confirm="Hapus kategori tiket?"><?= csrf_field() ?><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (! $tickets): ?><tr><td colspan="9" class="text-center text-muted"><?= $scheduleId ? 'Jadwal ini belum punya kategori tiket.' : ($schedules ? 'Harga dikelola per jadwal — klik ikon <i class="bi bi-tags"></i> pada jadwal.' : 'Belum ada kategori tiket.') ?></td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card stat-card p-3 mb-3">
            <h6 class="fw-semibold">Ringkasan</h6>
            <div class="d-flex justify-content-between small"><span>Tiket terjual</span><b><?= number_format((int) $event['sold_qty']) ?></b></div>
            <div class="d-flex justify-content-between small"><span>Tiket tersedia</span><b><?= number_format((int) $event['available_qty']) ?></b></div>
            <a href="<?= site_url('admin/reports?type=participants&event_id=' . $event['id']) ?>" class="btn btn-sm btn-light w-100 mt-2"><i class="bi bi-people"></i> Daftar Peserta</a>
            <a href="<?= site_url('officer/scan?event_id=' . $event['id']) ?>" class="btn btn-sm btn-light w-100 mt-1"><i class="bi bi-qr-code-scan"></i> Scan QR Acara Ini</a>
        </div>
        <div class="card stat-card p-3">
            <h6 class="fw-semibold">Ticket Officer</h6>
            <?php foreach ($officers as $o): ?>
                <div class="d-flex justify-content-between align-items-center border-bottom py-1 small">
                    <span><i class="bi bi-person-badge"></i> <?= esc($o['name']) ?></span>
                    <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/officers/' . $o['officer_id'] . '/remove') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-link text-danger p-0">hapus</button></form>
                </div>
            <?php endforeach ?>
            <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/officers') ?>" class="d-flex gap-1 mt-2">
                <?= csrf_field() ?>
                <select name="officer_id" class="form-select form-select-sm" required>
                    <option value="">Pilih petugas…</option>
                    <?php foreach ($allOfficers as $o): ?><option value="<?= $o['id'] ?>"><?= esc($o['name']) ?></option><?php endforeach ?>
                </select>
                <button class="btn btn-sm btn-primary-tk">Tugaskan</button>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
