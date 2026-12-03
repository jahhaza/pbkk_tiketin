<?php $seg = service('uri')->setSilent()->getSegment(2); ?>
<ul class="nav nav-pills account-nav mb-4 flex-nowrap overflow-auto">
    <li class="nav-item"><a class="nav-link <?= $seg === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('customer/dashboard') ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
    <li class="nav-item"><a class="nav-link <?= $seg === 'bookings' ? 'active' : '' ?>" href="<?= site_url('customer/bookings') ?>"><i class="bi bi-receipt"></i> Pesanan</a></li>
    <li class="nav-item"><a class="nav-link <?= $seg === 'tickets' ? 'active' : '' ?>" href="<?= site_url('customer/tickets') ?>"><i class="bi bi-ticket-perforated"></i> Tiket Saya</a></li>
    <li class="nav-item"><a class="nav-link <?= service('uri')->setSilent()->getSegment(1) === 'profile' ? 'active' : '' ?>" href="<?= site_url('profile') ?>"><i class="bi bi-person"></i> Profil</a></li>
</ul>
